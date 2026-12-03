<?php

namespace Tests\Feature;

use App\Exceptions\EscrowException;
use App\Models\ArtisanProfile;
use App\Models\EscrowTransaction;
use App\Models\ServiceJob;
use App\Models\User;
use App\Services\EscrowService;
use Database\Seeders\AdwumaCheckDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BookingAndEscrowLifecycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_booking_page_shows_common_faults_chips_and_leaflet_map(): void
    {
        $this->seed(AdwumaCheckDemoSeeder::class);

        $customer = User::query()->where('email', 'customer@adwumacheck.gh')->firstOrFail();
        $plumber = ArtisanProfile::query()->verified()->where('trade', 'Plumbing & Water Systems')->firstOrFail();

        $response = $this->actingAs($customer)->get(route('book.create', $plumber));

        $response->assertOk();
        $response->assertSee('Burst or leaking PVC/PPR pipe');
        $response->assertSee('WC toilet cistern running non-stop');
        $response->assertSee('Where do you live? (GhanaPostGPS)');
        $response->assertSee('booking-map');
        $response->assertSee('leaflet');
    }

    public function test_unverified_artisan_cannot_be_booked(): void
    {
        $this->seed(AdwumaCheckDemoSeeder::class);

        $customer = User::query()->where('email', 'customer@adwumacheck.gh')->firstOrFail();
        $pendingArtisan = ArtisanProfile::query()->pending()->firstOrFail();

        $this->actingAs($customer)
            ->get(route('book.create', $pendingArtisan))
            ->assertNotFound();
    }

    public function test_full_milestone_escrow_booking_arrival_pin_proof_photos_and_finish_code_release(): void
    {
        Storage::fake('private');
        $this->seed(AdwumaCheckDemoSeeder::class);

        $customer = User::query()->where('email', 'customer@adwumacheck.gh')->firstOrFail();
        $plumberProfile = ArtisanProfile::query()->verified()->where('trade', 'Plumbing & Water Systems')->firstOrFail();
        $artisanUser = $plumberProfile->user;

        // 1. Customer books and locks GHS 300.00 in escrow
        $bookResponse = $this->actingAs($customer)->post(route('book.store', $plumberProfile), [
            'area' => 'Ayensu',
            'ghanapost_gps' => 'CC-045-1234',
            'latitude' => 5.1255,
            'longitude' => -1.2980,
            'problem_description' => 'Burst or leaking PVC/PPR pipe behind kitchen sink.',
            'quoted_amount_ghs' => 300.00,
        ]);

        $job = ServiceJob::query()->firstOrFail();
        $bookResponse->assertRedirect(route('jobs.show', $job));

        $this->assertStringStartsWith('ADC-', $job->job_reference);
        $this->assertSame(ServiceJob::STATUS_FUNDED, $job->status);
        $this->assertSame('300.00', (string) $job->quoted_amount_ghs);
        $this->assertSame('30.00', (string) $job->platform_fee_ghs);
        $this->assertMatchesRegularExpression('/^\d{4}$/', $job->arrival_pin);
        $this->assertMatchesRegularExpression('/^\d{4}$/', $job->handover_otp);
        $this->assertNotSame($job->arrival_pin, $job->handover_otp);

        // Hold transaction recorded
        $this->assertDatabaseHas('escrow_transactions', [
            'service_job_id' => $job->id,
            'type' => EscrowTransaction::TYPE_HOLD,
            'amount_ghs' => 300.00,
        ]);

        // Customer sees both codes on job details page
        $this->actingAs($customer)
            ->get(route('jobs.show', $job))
            ->assertOk()
            ->assertSee($job->arrival_pin)
            ->assertSee($job->handover_otp);

        // Artisan does NOT see the customer's secret codes in HTML
        $this->actingAs($artisanUser)
            ->get(route('jobs.show', $job))
            ->assertOk()
            ->assertDontSee($job->handover_otp)
            ->assertSee('Check Code');

        // 2. Artisan tries wrong Arrival PIN -> rejected, stays funded
        $wrongPin = $job->arrival_pin === '0000' ? '9999' : '0000';
        $this->actingAs($artisanUser)
            ->post(route('jobs.verify-arrival', $job), ['arrival_pin' => $wrongPin])
            ->assertSessionHasErrors('arrival_pin');

        $job->refresh();
        $this->assertSame(ServiceJob::STATUS_FUNDED, $job->status);
        $this->assertNull($job->arrival_verified_at);

        // Artisan cannot release escrow before arrival is verified
        $this->actingAs($artisanUser)
            ->post(route('jobs.complete', $job), ['handover_otp' => $job->handover_otp])
            ->assertSessionHasErrors('handover_otp');
        $this->assertDatabaseMissing('escrow_transactions', [
            'service_job_id' => $job->id,
            'type' => EscrowTransaction::TYPE_RELEASE,
        ]);

        // 3. Artisan submits valid Arrival PIN -> transitions to in_progress
        $this->actingAs($artisanUser)
            ->post(route('jobs.verify-arrival', $job), ['arrival_pin' => $job->arrival_pin])
            ->assertRedirect(route('jobs.show', $job));

        $job->refresh();
        $this->assertSame(ServiceJob::STATUS_IN_PROGRESS, $job->status);
        $this->assertNotNull($job->arrival_verified_at);

        // 4. Completion blocked until Before & After Work Done photos are uploaded
        $this->actingAs($artisanUser)
            ->post(route('jobs.complete', $job), ['handover_otp' => $job->handover_otp])
            ->assertSessionHasErrors('handover_otp');

        $job->refresh();
        $this->assertSame(ServiceJob::STATUS_IN_PROGRESS, $job->status);

        // Upload Before and After proof photos to private local disk (job-proofs)
        $this->actingAs($artisanUser)
            ->post(route('jobs.proof.store', $job), [
                'before_photo' => UploadedFile::fake()->image('before-pipe.jpg', 640, 480),
                'after_photo' => UploadedFile::fake()->image('after-pipe.jpg', 640, 480),
            ])
            ->assertRedirect(route('jobs.show', $job));

        $job->refresh();
        $this->assertNotNull($job->before_photo_path);
        $this->assertNotNull($job->after_photo_path);
        $this->assertStringStartsWith('job-proofs/', $job->before_photo_path);
        $this->assertStringStartsWith('job-proofs/', $job->after_photo_path);
        Storage::disk('private')->assertExists($job->before_photo_path);
        Storage::disk('private')->assertExists($job->after_photo_path);

        // 5. Artisan tries wrong Finish Code -> rejected, stays in_progress
        $wrongOtp = $job->handover_otp === '1111' ? '2222' : '1111';
        $this->actingAs($artisanUser)
            ->post(route('jobs.complete', $job), ['handover_otp' => $wrongOtp])
            ->assertSessionHasErrors('handover_otp');

        $job->refresh();
        $this->assertSame(ServiceJob::STATUS_IN_PROGRESS, $job->status);

        // 6. Artisan submits customer's secret 4-digit Finish Code -> completed & net escrow released
        $this->actingAs($artisanUser)
            ->post(route('jobs.complete', $job), ['handover_otp' => $job->handover_otp])
            ->assertRedirect(route('jobs.show', $job));

        $job->refresh();
        $this->assertSame(ServiceJob::STATUS_COMPLETED, $job->status);
        $this->assertNotNull($job->completed_at);

        // Net workmanship release recorded (300.00 - 30.00 = 270.00)
        $this->assertDatabaseHas('escrow_transactions', [
            'service_job_id' => $job->id,
            'type' => EscrowTransaction::TYPE_RELEASE,
            'amount_ghs' => 270.00,
        ]);

        // 7. Double-release attempt throws EscrowException and never creates a second release row
        $escrowService = app(EscrowService::class);
        try {
            $escrowService->releaseEscrowOnCompletion($job, $job->handover_otp, $artisanUser);
            $this->fail('Expected EscrowException on duplicate escrow release attempt.');
        } catch (EscrowException $e) {
            $this->assertStringContainsString('in progress', strtolower($e->getMessage()));
        }

        $this->assertSame(
            1,
            EscrowTransaction::query()
                ->where('service_job_id', $job->id)
                ->where('type', EscrowTransaction::TYPE_RELEASE)
                ->count()
        );
    }
}
