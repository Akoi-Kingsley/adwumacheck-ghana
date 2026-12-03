<?php

namespace Tests\Feature;

use App\Models\ArtisanProfile;
use App\Models\EscrowTransaction;
use App\Models\JobChangeOrder;
use App\Models\ServiceJob;
use App\Models\User;
use App\Services\EscrowService;
use Database\Seeders\AdwumaCheckDemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Sprint2EscrowSafeguardsTest extends TestCase
{
    use RefreshDatabase;

    public function test_auto_refund_command_expires_unstarted_no_show_jobs_and_penalizes_reliability(): void
    {
        $this->seed(AdwumaCheckDemoSeeder::class);

        $customer = User::query()->where('email', 'customer@adwumacheck.gh')->firstOrFail();
        $profile = ArtisanProfile::query()->verified()->firstOrFail();
        $artisan = $profile->user;
        $initialScore = (float) $artisan->reliability_score;

        $escrowService = app(EscrowService::class);

        // Create a funded job whose scheduled_for was 3 hours ago (exceeds 2-hour grace window)
        $expiredJob = $escrowService->fundAndLockEscrow($customer, $artisan, [
            'area' => 'Ayensu',
            'ghanapost_gps' => 'CC-045-1234',
            'problem_description' => 'Polytank booster pump not pumping water.',
            'quoted_amount_ghs' => 250.00,
            'scheduled_for' => now()->subHours(3),
        ]);

        // Lock artisan as unavailable to confirm the command unlocks them
        $profile->update(['is_available' => false]);

        // Create a second funded job scheduled 1 hour in the future (must NOT be expired)
        $otherProfile = ArtisanProfile::query()->verified()->where('id', '!=', $profile->id)->firstOrFail();
        $futureJob = $escrowService->fundAndLockEscrow($customer, $otherProfile->user, [
            'area' => 'East Legon',
            'ghanapost_gps' => 'GA-183-8164',
            'problem_description' => 'Split AC blowing warm air.',
            'quoted_amount_ghs' => 220.00,
            'scheduled_for' => now()->addHour(),
        ]);

        $this->artisan('jobs:expire-unstarted')->assertSuccessful();

        $expiredJob->refresh();
        $profile->refresh();
        $artisan->refresh();
        $futureJob->refresh();

        // Expired job cancelled & 100% refunded
        $this->assertSame(ServiceJob::STATUS_CANCELLED, $expiredJob->status);
        $this->assertNotNull($expiredJob->cancelled_at);
        $this->assertDatabaseHas('escrow_transactions', [
            'service_job_id' => $expiredJob->id,
            'type' => EscrowTransaction::TYPE_REFUND,
            'amount_ghs' => 250.00,
        ]);

        // Artisan unlocked and reliability_score decremented
        $this->assertTrue($profile->is_available);
        $this->assertLessThan($initialScore, (float) $artisan->reliability_score);
        $this->assertEqualsWithDelta($initialScore - 10.00, (float) $artisan->reliability_score, 0.01);

        // Future job remains untouched
        $this->assertSame(ServiceJob::STATUS_FUNDED, $futureJob->status);
    }

    public function test_cancellation_before_transit_refunds_full_escrow(): void
    {
        $this->seed(AdwumaCheckDemoSeeder::class);

        $customer = User::query()->where('email', 'customer@adwumacheck.gh')->firstOrFail();
        $profile = ArtisanProfile::query()->verified()->firstOrFail();

        $job = app(EscrowService::class)->fundAndLockEscrow($customer, $profile->user, [
            'area' => 'Pedu',
            'ghanapost_gps' => 'CC-045-2233',
            'problem_description' => 'Broken wooden door mortise lock.',
            'quoted_amount_ghs' => 200.00,
        ]);

        $this->actingAs($customer)
            ->post(route('jobs.cancel', $job), ['cancellation_reason' => 'Rescheduling to next week'])
            ->assertRedirect(route('jobs.show', $job));

        $job->refresh();
        $this->assertSame(ServiceJob::STATUS_CANCELLED, $job->status);
        $this->assertDatabaseHas('escrow_transactions', [
            'service_job_id' => $job->id,
            'type' => EscrowTransaction::TYPE_REFUND,
            'amount_ghs' => 200.00,
        ]);
        $this->assertDatabaseMissing('escrow_transactions', [
            'service_job_id' => $job->id,
            'type' => EscrowTransaction::TYPE_CALLOUT_FEE,
        ]);
    }

    public function test_cancellation_while_in_transit_deducts_flat_20_ghs_callout_fee_and_refunds_balance(): void
    {
        $this->seed(AdwumaCheckDemoSeeder::class);

        $customer = User::query()->where('email', 'customer@adwumacheck.gh')->firstOrFail();
        $profile = ArtisanProfile::query()->verified()->firstOrFail();
        $artisan = $profile->user;

        $escrowService = app(EscrowService::class);
        $job = $escrowService->fundAndLockEscrow($customer, $artisan, [
            'area' => 'Amamoma',
            'ghanapost_gps' => 'CC-045-8899',
            'problem_description' => 'Tripping ECG breaker in hostel room.',
            'quoted_amount_ghs' => 180.00,
        ]);

        // Artisan marks On The Way (in_transit)
        $this->actingAs($artisan)
            ->post(route('jobs.in-transit', $job))
            ->assertRedirect(route('jobs.show', $job));

        $job->refresh();
        $this->assertSame(ServiceJob::STATUS_IN_TRANSIT, $job->status);

        // Customer cancels while artisan is in transit -> 20.00 GHS call-out fee + 160.00 GHS refund
        $this->actingAs($customer)
            ->post(route('jobs.cancel', $job), ['cancellation_reason' => 'Power came back on'])
            ->assertRedirect(route('jobs.show', $job));

        $job->refresh();
        $this->assertSame(ServiceJob::STATUS_CANCELLED, $job->status);

        $this->assertDatabaseHas('escrow_transactions', [
            'service_job_id' => $job->id,
            'type' => EscrowTransaction::TYPE_CALLOUT_FEE,
            'amount_ghs' => 20.00,
        ]);
        $this->assertDatabaseHas('escrow_transactions', [
            'service_job_id' => $job->id,
            'type' => EscrowTransaction::TYPE_REFUND,
            'amount_ghs' => 160.00,
        ]);
    }

    public function test_change_order_escrow_locks_only_after_explicit_customer_approval_and_pays_out_on_completion(): void
    {
        Storage::fake('private');
        $this->seed(AdwumaCheckDemoSeeder::class);

        $customer = User::query()->where('email', 'customer@adwumacheck.gh')->firstOrFail();
        $profile = ArtisanProfile::query()->verified()->firstOrFail();
        $artisan = $profile->user;

        $escrowService = app(EscrowService::class);
        $job = $escrowService->fundAndLockEscrow($customer, $artisan, [
            'area' => 'Ayensu',
            'ghanapost_gps' => 'CC-045-1234',
            'problem_description' => 'WC toilet cistern running non-stop.',
            'quoted_amount_ghs' => 200.00, // 10% platform fee = 20.00, base net = 180.00
        ]);

        $escrowService->verifyArrival($job, $job->arrival_pin, $artisan);
        $job->refresh();

        // Artisan submits a spare-parts change order for 75.00 GHS
        $this->actingAs($artisan)
            ->post(route('jobs.change-orders.store', $job), [
                'description' => '1x Heavy-duty Dual Flush Cistern Valve Kit',
                'amount_ghs' => 75.00,
            ])
            ->assertRedirect(route('jobs.show', $job));

        $changeOrder = JobChangeOrder::query()->where('service_job_id', $job->id)->firstOrFail();
        $this->assertSame(JobChangeOrder::STATUS_PENDING, $changeOrder->status);

        // Before approval, only the original 200.00 GHS hold exists
        $this->assertSame(1, EscrowTransaction::query()->where('service_job_id', $job->id)->where('type', EscrowTransaction::TYPE_HOLD)->count());

        // Customer explicitly approves the change order -> extra 75.00 GHS locks into escrow
        $this->actingAs($customer)
            ->post(route('jobs.change-orders.approve', [$job, $changeOrder]))
            ->assertRedirect(route('jobs.show', $job));

        $changeOrder->refresh();
        $this->assertSame(JobChangeOrder::STATUS_APPROVED, $changeOrder->status);
        $this->assertNotNull($changeOrder->approved_at);

        $this->assertDatabaseHas('escrow_transactions', [
            'service_job_id' => $job->id,
            'type' => EscrowTransaction::TYPE_HOLD,
            'amount_ghs' => 75.00,
        ]);

        // Upload Before & After photos and complete job -> payout = 180.00 base net + 75.00 parts = 255.00
        $this->actingAs($artisan)->post(route('jobs.proof.store', $job), [
            'before_photo' => UploadedFile::fake()->image('before.jpg'),
            'after_photo' => UploadedFile::fake()->image('after.jpg'),
        ]);

        $this->actingAs($artisan)
            ->post(route('jobs.complete', $job), ['handover_otp' => $job->handover_otp])
            ->assertRedirect(route('jobs.show', $job));

        $this->assertDatabaseHas('escrow_transactions', [
            'service_job_id' => $job->id,
            'type' => EscrowTransaction::TYPE_RELEASE,
            'amount_ghs' => 255.00,
        ]);
    }
}
