<?php

namespace Tests\Feature;

use App\Jobs\SendBookingNotificationJob;
use App\Mail\WelcomeCustomerMail;
use App\Models\ArtisanProfile;
use App\Models\CustomerAddress;
use App\Models\EscrowTransaction;
use App\Models\ServiceJob;
use App\Models\User;
use App\Services\EscrowService;
use Database\Seeders\AdwumaCheckDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class PaystackWebhookAndNotificationsTest extends TestCase
{
    use RefreshDatabase;

    public function test_paystack_webhook_rejects_invalid_signature_and_prevents_duplicate_escrow_credit(): void
    {
        $this->seed(AdwumaCheckDemoSeeder::class);
        config()->set('services.paystack.secret_key', 'sk_test_webhook_secret_123');

        $customer = User::query()->where('email', 'customer@adwumacheck.gh')->firstOrFail();
        $profile = ArtisanProfile::query()->verified()->firstOrFail();

        $job = app(EscrowService::class)->fundAndLockEscrow($customer, $profile->user, [
            'area' => 'East Legon',
            'ghanapost_gps' => 'GA-183-8164',
            'problem_description' => 'Split AC servicing and coil wash.',
            'quoted_amount_ghs' => 250.00,
        ]);

        $payloadArray = [
            'event' => 'charge.success',
            'data' => [
                'reference' => 'PSK-REF-2026-UNIQUE-001',
                'amount' => 25000, // 250.00 GHS in pesewas
                'metadata' => [
                    'job_reference' => $job->job_reference,
                ],
            ],
        ];
        $rawPayload = json_encode($payloadArray, JSON_THROW_ON_ERROR);
        $validSignature = hash_hmac('sha512', $rawPayload, 'sk_test_webhook_secret_123');

        // 1. Invalid signature is rejected with 401
        $this->call('POST', '/webhooks/paystack', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_PAYSTACK_SIGNATURE' => 'tampered-signature',
        ], $rawPayload)->assertStatus(401);

        // 2. First valid callback credits escrow cleanly
        $firstResponse = $this->call('POST', '/webhooks/paystack', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_PAYSTACK_SIGNATURE' => $validSignature,
        ], $rawPayload);

        $firstResponse->assertOk()->assertJson([
            'status' => 'credited',
            'gateway_reference' => 'PSK-REF-2026-UNIQUE-001',
        ]);

        // 3. Duplicate callback with same gateway_reference is idempotent and never double-credits
        $duplicateResponse = $this->call('POST', '/webhooks/paystack', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_PAYSTACK_SIGNATURE' => $validSignature,
        ], $rawPayload);

        $duplicateResponse->assertOk()->assertJson([
            'status' => 'already_processed',
            'gateway_reference' => 'PSK-REF-2026-UNIQUE-001',
        ]);

        $this->assertSame(
            1,
            EscrowTransaction::query()
                ->where('gateway_reference', 'PSK-REF-2026-UNIQUE-001')
                ->count()
        );
    }

    public function test_account_registration_dispatches_single_segment_welcome_sms_and_branded_html_email(): void
    {
        Queue::fake();
        Mail::fake();

        $response = $this->post('/register', [
            'name' => 'Ama Korkor',
            'email' => 'ama.korkor@example.com',
            'phone' => '054 222 3344',
            'role' => User::ROLE_CUSTOMER,
            'password' => 'Password123!',
            'password_confirmation' => 'Password123!',
        ]);

        $response->assertRedirect(route('home'));

        // Verify normalized phone was persisted BEFORE Welcome SMS fired
        Queue::assertPushed(SendBookingNotificationJob::class, function (SendBookingNotificationJob $job): bool {
            return $job->phone === '+233542223344'
                && $job->context === 'welcome'
                && mb_strlen($job->message) < 160
                && $job->tries === 3
                && $job->backoff() === [15, 60, 180];
        });

        // Verify branded WelcomeCustomerMail was sent and renders the circular SVG logo without sub-badge
        Mail::assertSent(WelcomeCustomerMail::class, function (WelcomeCustomerMail $mail): bool {
            $html = $mail->render();

            return $mail->hasTo('ama.korkor@example.com')
                && str_contains($html, 'AdwumaCheck Ghana')
                && str_contains($html, 'ADWUMA')
                && str_contains($html, 'CHECK')
                && ! str_contains($html, 'SAFE PAY');
        });
    }

    public function test_saved_addresses_and_one_tap_rebooking_and_admin_audit_ledger_csv_export(): void
    {
        $this->seed(AdwumaCheckDemoSeeder::class);

        $customer = User::query()->where('email', 'customer@adwumacheck.gh')->firstOrFail();
        $admin = User::query()->where('role', User::ROLE_ADMIN)->firstOrFail();
        $profile = ArtisanProfile::query()->verified()->firstOrFail();

        // 1. Customer saves a labeled address via /addresses
        $this->actingAs($customer)
            ->post(route('addresses.store'), [
                'label' => 'Hostel',
                'area' => 'Ayensu',
                'ghanapost_gps' => 'CC-045-9090',
            ])
            ->assertRedirect(route('addresses.index'));

        $this->assertDatabaseHas('customer_addresses', [
            'user_id' => $customer->id,
            'label' => 'Hostel',
            'area' => 'Ayensu',
            'ghanapost_gps' => 'CC-045-9090',
        ]);

        // 2. Customer creates a job and saves a second address inline ("Home")
        $this->actingAs($customer)->post(route('book.store', $profile), [
            'area' => 'Amamoma',
            'ghanapost_gps' => 'CC-045-7777',
            'problem_description' => 'Leaking shower mixer valve in master bath.',
            'quoted_amount_ghs' => 240.00,
            'save_address' => '1',
            'address_label' => 'Home',
        ]);

        $this->assertDatabaseHas('customer_addresses', [
            'user_id' => $customer->id,
            'label' => 'Home',
            'ghanapost_gps' => 'CC-045-7777',
        ]);

        $job = ServiceJob::query()->firstOrFail();

        // 3. One-tap Book Again prefills booking form with past job's GPS & description
        $this->actingAs($customer)
            ->get(route('book.create', ['artisan' => $profile, 'rebook' => $job->id]))
            ->assertOk()
            ->assertSee('CC-045-7777')
            ->assertSee('Leaking shower mixer valve in master bath.')
            ->assertSee('Hostel (Ayensu');

        // 4. Flag a dispute older than 24h and verify Admin Console shows SLA alert, ledger totals & CSV export
        $job->update([
            'status' => ServiceJob::STATUS_DISPUTED,
            'disputed_at' => now()->subHours(26),
            'dispute_reason' => 'Pipe started dripping again after repair.',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.index'))
            ->assertOk()
            ->assertSee('Safe Payment Holds')
            ->assertSee('Overdue')
            ->assertSee('GHS 240.00');

        $csvResponse = $this->actingAs($admin)->get(route('admin.escrow.export'));
        $csvResponse->assertOk();
        $csvContent = $csvResponse->streamedContent();
        $this->assertStringContainsString('Job Reference', $csvContent);
        $this->assertStringContainsString($job->job_reference, $csvContent);
        $this->assertStringContainsString('240.00', $csvContent);

        // 5. Daily SQLite backup command creates snapshot & prunes snapshots older than 14 days
        $backupDir = storage_path('app/private/backups');
        File::ensureDirectoryExists($backupDir);
        $staleFile = $backupDir.DIRECTORY_SEPARATOR.'adwumacheck-stale-old.sqlite';
        File::put($staleFile, 'old-snapshot');
        touch($staleFile, now()->subDays(20)->timestamp);

        $this->artisan('backup:database')->assertSuccessful();
        $this->assertFileDoesNotExist($staleFile);

        // Clean up test snapshot files created during test run
        foreach (File::files($backupDir) as $file) {
            if (str_starts_with($file->getFilename(), 'adwumacheck-')) {
                File::delete($file->getPathname());
            }
        }
    }
}
