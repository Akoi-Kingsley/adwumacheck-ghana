<?php

namespace Tests\Feature;

use App\Jobs\SendBookingNotificationJob;
use App\Models\ArtisanProfile;
use App\Models\CustomerAddress;
use App\Models\EscrowTransaction;
use App\Models\ServiceJob;
use App\Models\User;
use App\Models\WorkerPayout;
use App\Services\EscrowService;
use Database\Seeders\AdwumaCheckDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Sprint3FeaturesTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_quick_book_auto_creates_customer_logs_in_and_sends_sms_without_placeholder_email(): void
    {
        Queue::fake();
        Mail::fake();
        $this->seed(AdwumaCheckDemoSeeder::class);

        $plumber = ArtisanProfile::query()->verified()->where('trade', 'Plumbing & Water Systems')->firstOrFail();

        // Unauthenticated visitor opens /book/{artisan} directly
        $this->get(route('book.create', $plumber))
            ->assertOk()
            ->assertSee('Your Contact Details');

        // Submits Quick-Book without email (auto-generates @guest.adwumacheck.local)
        $response = $this->post(route('book.store', $plumber), [
            'guest_name' => 'Yaa Asantewaa',
            'guest_phone' => '055 111 2233',
            'area' => 'Ayensu',
            'ghanapost_gps' => 'CC-045-3311',
            'problem_description' => 'Broken kitchen tap leaking nonstop since morning.',
            'quoted_amount_ghs' => 200.00,
        ]);

        $job = ServiceJob::query()->firstOrFail();
        $response->assertRedirect(route('jobs.show', $job));
        $response->assertSessionHas('guest_welcome_banner');

        $this->assertAuthenticated();
        $user = User::query()->where('phone', '+233551112233')->firstOrFail();
        $this->assertSame(User::ROLE_CUSTOMER, $user->role);
        $this->assertTrue($user->hasPlaceholderGuestEmail());
        $this->assertSame($user->id, $job->customer_id);

        // Single-segment Welcome SMS containing temporary password dispatched; placeholder email skipped
        Queue::assertPushed(SendBookingNotificationJob::class, function (SendBookingNotificationJob $sms): bool {
            return $sms->phone === '+233551112233'
                && $sms->context === 'guest_welcome'
                && str_contains($sms->message, 'Temp Pass: ADC-')
                && mb_strlen($sms->message) < 160;
        });

        Mail::assertNothingSent();
    }

    public function test_adwumafree_waives_100_percent_platform_fee_on_first_job_only_and_rejects_reuse(): void
    {
        $this->seed(AdwumaCheckDemoSeeder::class);

        $customer = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        $plumber = ArtisanProfile::query()->verified()->where('trade', 'Plumbing & Water Systems')->firstOrFail();

        // 1. First booking with ADWUMAFREE -> waives GHS 30.00 platform fee; artisan net base stays GHS 270.00
        $this->actingAs($customer)->post(route('book.store', $plumber), [
            'area' => 'Ayensu',
            'ghanapost_gps' => 'CC-045-1234',
            'problem_description' => 'Polytank booster pump pressure valve leak.',
            'quoted_amount_ghs' => 300.00,
            'promo_code' => 'ADWUMAFREE',
        ])->assertRedirect();

        $firstJob = ServiceJob::query()->where('customer_id', $customer->id)->firstOrFail();
        $this->assertSame('ADWUMAFREE', $firstJob->promo_code);
        $this->assertSame('30.00', (string) $firstJob->platform_fee_ghs);
        $this->assertSame('30.00', (string) $firstJob->fee_discount_ghs);
        $this->assertSame('270.00', $firstJob->netWorkmanshipGhs());

        $this->assertDatabaseHas('escrow_transactions', [
            'service_job_id' => $firstJob->id,
            'type' => EscrowTransaction::TYPE_HOLD,
            'amount_ghs' => 270.00,
            'promo_code' => 'ADWUMAFREE',
            'fee_discount_ghs' => 30.00,
        ]);

        // 2. Second booking attempting ADWUMAFREE is rejected cleanly
        $this->actingAs($customer)->post(route('book.store', $plumber), [
            'area' => 'Ayensu',
            'ghanapost_gps' => 'CC-045-1234',
            'problem_description' => 'Second booking trying to reuse first-job waiver.',
            'quoted_amount_ghs' => 250.00,
            'promo_code' => 'ADWUMAFREE',
        ])->assertSessionHasErrors('promo_code');

        $this->assertSame(1, ServiceJob::query()->where('customer_id', $customer->id)->count());
    }

    public function test_third_party_caretaker_booking_routes_arrival_pin_only_to_onsite_contact(): void
    {
        Queue::fake();
        $this->seed(AdwumaCheckDemoSeeder::class);

        $landlord = User::query()->where('email', 'customer@adwumacheck.gh')->firstOrFail();
        $electrician = ArtisanProfile::query()->verified()->where('trade', 'Electrical & Solar Works')->firstOrFail();

        $this->actingAs($landlord)->post(route('book.store', $electrician), [
            'area' => 'Amamoma',
            'ghanapost_gps' => 'CC-045-5500',
            'problem_description' => 'Hostel main DB board breaker keeps tripping.',
            'quoted_amount_ghs' => 250.00,
            'is_third_party_booking' => '1',
            'onsite_contact_name' => 'Uncle Kwabena',
            'onsite_contact_phone' => '024 777 8899',
        ])->assertRedirect();

        $job = ServiceJob::query()->firstOrFail();
        $this->assertTrue($job->is_third_party_booking);
        $this->assertSame('Uncle Kwabena', $job->onsite_contact_name);
        $this->assertSame('+233247778899', $job->onsite_contact_phone);

        // Caretaker receives ONLY the 4-digit Arrival PIN, NEVER the secret Finish Code
        Queue::assertPushed(SendBookingNotificationJob::class, function (SendBookingNotificationJob $sms) use ($job): bool {
            return $sms->phone === '+233247778899'
                && $sms->context === 'third_party_arrival_pin'
                && str_contains($sms->message, $job->arrival_pin)
                && ! str_contains($sms->message, $job->handover_otp);
        });
    }

    public function test_favorite_artisans_warranty_claim_whatsapp_share_and_momo_payout_reconciliation(): void
    {
        Storage::fake('private');
        Queue::fake();
        $this->seed(AdwumaCheckDemoSeeder::class);

        $customer = User::query()->where('email', 'customer@adwumacheck.gh')->firstOrFail();
        $admin = User::query()->where('role', User::ROLE_ADMIN)->firstOrFail();
        $plumberProfile = ArtisanProfile::query()->verified()->where('trade', 'Plumbing & Water Systems')->firstOrFail();
        $artisan = $plumberProfile->user;

        // 1. Toggle favorite artisan and verify shortlist on customer dashboard
        $this->actingAs($customer)
            ->post(route('favorites.toggle', $plumberProfile))
            ->assertRedirect();
        $this->assertDatabaseHas('favorite_artisans', [
            'user_id' => $customer->id,
            'artisan_profile_id' => $plumberProfile->id,
        ]);

        // 2. Artisan configures Telecel Cash MoMo Wallet
        $this->actingAs($artisan)->post(route('wallet.update'), [
            'momo_provider' => 'telecel_cash',
            'momo_number' => '020 555 6677',
            'momo_account_name' => 'Kwesi Boateng',
        ])->assertRedirect(route('wallet.show'));

        // 3. Complete job lifecycle -> activates 7-day warranty & creates pending WorkerPayout
        $escrow = app(EscrowService::class);
        $job = $escrow->fundAndLockEscrow($customer, $artisan, [
            'area' => 'Ayensu',
            'ghanapost_gps' => 'CC-045-1234',
            'problem_description' => 'WC toilet cistern repair and flush test.',
            'quoted_amount_ghs' => 200.00,
        ]);

        // Active job shows WhatsApp family safety share & 4-step progress tracker
        $this->actingAs($customer)
            ->get(route('jobs.show', $job))
            ->assertOk()
            ->assertSee('Share Artisan Details on WhatsApp')
            ->assertSee('https://wa.me/?text=')
            ->assertSee('1. Safe Payment Hold');

        $escrow->verifyArrival($job, $job->arrival_pin, $artisan);
        $this->actingAs($artisan)->post(route('jobs.proof.store', $job), [
            'before_photo' => UploadedFile::fake()->image('before.jpg'),
            'after_photo' => UploadedFile::fake()->image('after.jpg'),
        ]);
        $escrow->releaseEscrowOnCompletion($job->fresh(), $job->handover_otp, $artisan);
        $job->refresh();

        $this->assertNotNull($job->warranty_expires_at);
        $this->assertTrue($job->isWarrantyActive());

        // Customer sees active 7-day warranty badge & submits free re-visit claim
        $this->actingAs($customer)
            ->get(route('jobs.show', $job))
            ->assertOk()
            ->assertSee('7-Day Workmanship Warranty Active')
            ->assertSee('Report Follow-Up Issue (Free Re-Visit)');

        $this->actingAs($customer)
            ->post(route('jobs.warranty.claim', $job), [
                'warranty_claim_reason' => 'Cistern started leaking slowly again after 2 days.',
            ])
            ->assertRedirect(route('jobs.show', $job));

        $job->refresh();
        $this->assertNotNull($job->warranty_claimed_at);

        // 4. WorkerPayout created as pending_payout and reconciled by Admin to paid_out
        $payout = WorkerPayout::query()->where('service_job_id', $job->id)->firstOrFail();
        $this->assertSame(WorkerPayout::STATUS_PENDING, $payout->status);
        $this->assertSame('180.00', (string) $payout->amount_ghs);

        $this->actingAs($admin)
            ->post(route('admin.payouts.reconcile', $payout), [
                'payout_reference' => 'MOMO-SETTLE-9988',
            ])
            ->assertRedirect(route('admin.index'));

        $payout->refresh();
        $this->assertSame(WorkerPayout::STATUS_PAID_OUT, $payout->status);
        $this->assertSame('MOMO-SETTLE-9988', $payout->payout_reference);
    }

    public function test_live_directory_partial_and_nearby_hub_corridor_fallback(): void
    {
        $this->seed(AdwumaCheckDemoSeeder::class);

        // Ola has no direct Plumber, but Cape Coast & Central Region has Kwesi Boateng (Ayensu)
        $response = $this->get('/?partial=1&location=Ola&trade='.urlencode('Plumbing & Water Systems'));

        $response->assertOk();
        $response->assertSee('artisan-directory-grid');
        $response->assertSee('Showing Nearby Artisans');
        $response->assertSee('Cape Coast &amp; Central Region', false);
        $response->assertSee('Kwesi Boateng');
    }

    public function test_idor_403_protection_security_headers_private_voice_note_pdf_receipt_and_preflight_check(): void
    {
        Storage::fake('private');
        $this->seed(AdwumaCheckDemoSeeder::class);

        $customer = User::query()->where('email', 'customer@adwumacheck.gh')->firstOrFail();
        $intruder = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        $plumber = ArtisanProfile::query()->verified()->where('trade', 'Plumbing & Water Systems')->firstOrFail();

        // Book with private voice note
        $this->actingAs($customer)->post(route('book.store', $plumber), [
            'area' => 'Ayensu',
            'ghanapost_gps' => 'CC-045-1234',
            'problem_description' => 'Need pipe repair behind washroom sink.',
            'quoted_amount_ghs' => 180.00,
            'voice_note' => UploadedFile::fake()->create('fault-note.mp3', 120, 'audio/mpeg'),
        ])->assertRedirect();

        $job = ServiceJob::query()->firstOrFail();
        $this->assertNotNull($job->voice_note_path);
        Storage::disk('private')->assertExists($job->voice_note_path);

        // Customer saved address
        $address = CustomerAddress::query()->create([
            'user_id' => $customer->id,
            'label' => 'Home',
            'area' => 'Ayensu',
            'ghanapost_gps' => 'CC-045-1234',
        ]);

        // Security headers present on public response
        $homeResponse = $this->get('/');
        $homeResponse->assertHeader('X-Frame-Options', 'SAMEORIGIN');
        $homeResponse->assertHeader('X-Content-Type-Options', 'nosniff');
        $homeResponse->assertHeader('Referrer-Policy', 'strict-origin-when-cross-origin');

        // Intruder blocked with HTTP 403 across Job, Private Voice Note, Receipt & Saved Address (IDOR protection)
        $this->actingAs($intruder)->get(route('jobs.show', $job))->assertForbidden();
        $this->actingAs($intruder)->get(route('jobs.voice-note.show', $job))->assertForbidden();
        $this->actingAs($intruder)->get(route('jobs.receipt', $job))->assertForbidden();
        $this->actingAs($intruder)->delete(route('addresses.destroy', $address))->assertForbidden();

        // Authorized customer downloads valid A4 PDF receipt & accesses private voice note
        $this->actingAs($customer)->get(route('jobs.voice-note.show', $job))->assertOk();
        $pdfResponse = $this->actingAs($customer)->get(route('jobs.receipt', [$job, 'format' => 'pdf']));
        $pdfResponse->assertOk();
        $pdfResponse->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-1.4', $pdfResponse->getContent());

        // Pre-flight command passes cleanly
        $this->artisan('adwuma:check')
            ->expectsOutputToContain('pre-flight checks PASSED')
            ->assertSuccessful();
    }
}
