<?php

namespace Tests\Feature;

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

class TrustAndUsabilityImprovementsTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_can_rate_artisan_after_completion_and_directory_shows_average_rating(): void
    {
        Storage::fake('private');
        $this->seed(AdwumaCheckDemoSeeder::class);

        $customer = User::query()->where('email', 'customer@adwumacheck.gh')->firstOrFail();
        $intruder = User::factory()->create(['role' => User::ROLE_CUSTOMER]);
        $plumberProfile = ArtisanProfile::query()->verified()->where('trade', 'Plumbing & Water Systems')->firstOrFail();
        $artisan = $plumberProfile->user;

        // Before any reviews, directory shows "New" badge
        $this->get('/?partial=1&location='.urlencode($plumberProfile->primary_area).'&trade='.urlencode($plumberProfile->trade))
            ->assertOk()
            ->assertSee($artisan->name)
            ->assertSee('New');

        $escrow = app(EscrowService::class);

        // Create and complete 2 jobs for this artisan (ratings 5 and 4 -> 4.5 ★ (2))
        $job1 = $escrow->fundAndLockEscrow($customer, $artisan, [
            'area' => 'Ayensu',
            'ghanapost_gps' => 'CC-045-1234',
            'problem_description' => 'Repair leaking kitchen sink pipe.',
            'quoted_amount_ghs' => 150.00,
        ]);

        // Cannot rate before job is completed
        $this->actingAs($customer)
            ->post(route('jobs.review.store', $job1), [
                'rating' => 5,
                'review_comment' => 'Too early.',
            ])
            ->assertRedirect()
            ->assertSessionHas('error');

        $escrow->verifyArrival($job1, $job1->arrival_pin, $artisan);
        $this->actingAs($artisan)->post(route('jobs.proof.store', $job1), [
            'before_photo' => UploadedFile::fake()->image('b1.jpg'),
            'after_photo' => UploadedFile::fake()->image('a1.jpg'),
        ]);
        $escrow->releaseEscrowOnCompletion($job1->fresh(), $job1->handover_otp, $artisan);
        $job1->refresh();

        // Intruder cannot rate someone else's job (IDOR protection)
        $this->actingAs($intruder)
            ->post(route('jobs.review.store', $job1), ['rating' => 1])
            ->assertForbidden();

        // Paying customer sees rating form and submits 5-star review
        $this->actingAs($customer)
            ->get(route('jobs.show', $job1))
            ->assertOk()
            ->assertSee('Rate '.$artisan->name)
            ->assertSee('Submit Rating');

        $this->actingAs($customer)
            ->post(route('jobs.review.store', $job1), [
                'rating' => 5,
                'review_comment' => 'Arrived right on time and fixed the leak cleanly.',
            ])
            ->assertRedirect(route('jobs.show', $job1));

        $job1->refresh();
        $this->assertSame(5, $job1->rating);
        $this->assertSame('Arrived right on time and fixed the leak cleanly.', $job1->review_comment);
        $this->assertNotNull($job1->reviewed_at);

        // Complete second job and submit 4-star review
        $job2 = $escrow->fundAndLockEscrow($customer, $artisan, [
            'area' => 'Ayensu',
            'ghanapost_gps' => 'CC-045-1234',
            'problem_description' => 'Fix bathroom shower mixer valve.',
            'quoted_amount_ghs' => 180.00,
        ]);
        $escrow->verifyArrival($job2, $job2->arrival_pin, $artisan);
        $this->actingAs($artisan)->post(route('jobs.proof.store', $job2), [
            'before_photo' => UploadedFile::fake()->image('b2.jpg'),
            'after_photo' => UploadedFile::fake()->image('a2.jpg'),
        ]);
        $escrow->releaseEscrowOnCompletion($job2->fresh(), $job2->handover_otp, $artisan);

        $this->actingAs($customer)
            ->post(route('jobs.review.store', $job2->fresh()), [
                'rating' => 4,
                'review_comment' => 'Good job overall.',
            ])
            ->assertRedirect(route('jobs.show', $job2));

        // Directory card now displays compact "4.5 ★ (2)" badge
        $this->get('/?partial=1&location='.urlencode($plumberProfile->primary_area).'&trade='.urlencode($plumberProfile->trade))
            ->assertOk()
            ->assertSee($artisan->name)
            ->assertSee('4.5 ★ (2)');
    }

    public function test_artisan_availability_switch_updates_homepage_live_available_today_filter(): void
    {
        $this->seed(AdwumaCheckDemoSeeder::class);

        $customer = User::query()->where('email', 'customer@adwumacheck.gh')->firstOrFail();
        $plumberProfile = ArtisanProfile::query()->verified()->where('trade', 'Plumbing & Water Systems')->firstOrFail();
        $artisan = $plumberProfile->user;

        // Customer cannot access artisan availability toggle
        $this->actingAs($customer)
            ->post(route('artisan.availability.toggle'))
            ->assertForbidden();

        // Artisan dashboard shows Available for Jobs Today switch
        $this->actingAs($artisan)
            ->get(route('jobs.index'))
            ->assertOk()
            ->assertSee('Available for Jobs Today');

        // Artisan switches OFF
        $this->actingAs($artisan)
            ->post(route('artisan.availability.toggle'), ['is_available' => '0'])
            ->assertRedirect();

        $plumberProfile->refresh();
        $this->assertFalse($plumberProfile->is_available);

        // Live AJAX Available Today filter excludes the artisan
        $this->get('/?partial=1&available_now=1&location='.urlencode($plumberProfile->primary_area))
            ->assertOk()
            ->assertDontSee($artisan->name);

        // Artisan switches back ON
        $this->actingAs($artisan)
            ->post(route('artisan.availability.toggle'), ['is_available' => '1'])
            ->assertRedirect();

        $plumberProfile->refresh();
        $this->assertTrue($plumberProfile->is_available);

        // Live AJAX Available Today filter includes the artisan again
        $this->get('/?partial=1&available_now=1&location='.urlencode($plumberProfile->primary_area))
            ->assertOk()
            ->assertSee($artisan->name);
    }

    public function test_booking_screen_displays_labor_vs_spare_parts_clarity_box(): void
    {
        $this->seed(AdwumaCheckDemoSeeder::class);

        $plumberProfile = ArtisanProfile::query()->verified()->firstOrFail();

        $this->get(route('book.create', $plumberProfile))
            ->assertOk()
            ->assertSee('As Soon As Possible')
            ->assertSee('Morning (8 AM – 12 PM)')
            ->assertSee('Afternoon (12 PM – 4 PM)')
            ->assertSee('Evening (4 PM – 7 PM)')
            ->assertSee('Standard Rate')
            ->assertSee('Ask for Custom Price')
            ->assertDontSee('type="datetime-local"', false)
            ->assertSee('This quote covers labor &amp; workmanship. If spare parts are needed on-site, your artisan will send an Extra Materials Request for your approval first.', false);
    }

    public function test_custom_price_quote_workflow_preferred_window_and_call_artisan_visibility(): void
    {
        $this->seed(AdwumaCheckDemoSeeder::class);

        $customer = User::query()->where('email', 'customer@adwumacheck.gh')->firstOrFail();
        $plumberProfile = ArtisanProfile::query()->verified()->where('trade', 'Plumbing & Water Systems')->firstOrFail();
        $artisan = $plumberProfile->user;

        // 1. Public homepage hides artisan phone number to prevent off-platform spam
        $this->get('/')
            ->assertOk()
            ->assertDontSee($artisan->phone);

        // 2. Customer submits free "Ask for Custom Price" request with a tap-friendly time window
        $this->actingAs($customer)
            ->post(route('book.store', $plumberProfile), [
                'booking_mode' => 'custom_quote',
                'area' => 'Ayensu',
                'ghanapost_gps' => 'CC-045-1234',
                'preferred_window' => 'Morning (8 AM – 12 PM)',
                'problem_description' => 'Full 4-bedroom house plumbing re-piping and overhead polytank stand connection.',
            ])
            ->assertRedirect();

        $job = ServiceJob::query()->where('customer_id', $customer->id)->latest('id')->firstOrFail();
        $this->assertSame(ServiceJob::STATUS_QUOTE_REQUESTED, $job->status);
        $this->assertSame('Morning (8 AM – 12 PM)', $job->preferred_window);
        $this->assertSame(0, EscrowTransaction::query()->where('service_job_id', $job->id)->count());

        // Phone number remains hidden while awaiting custom quote
        $this->actingAs($customer)
            ->get(route('jobs.show', $job))
            ->assertOk()
            ->assertSee('Morning (8 AM – 12 PM)')
            ->assertDontSee('tel:'.$artisan->phone)
            ->assertDontSee($artisan->phone);

        // Customer cannot submit quote on artisan's behalf
        $this->actingAs($customer)
            ->post(route('jobs.quote.store', $job), ['quoted_amount_ghs' => 650])
            ->assertForbidden();

        // 3. Artisan sees time window and submits exact GHS 650 custom quote from dashboard
        $this->actingAs($artisan)
            ->get(route('jobs.index'))
            ->assertOk()
            ->assertSee('Morning (8 AM – 12 PM)')
            ->assertSee('Enter Your Custom Price (GHS)');

        $this->actingAs($artisan)
            ->post(route('jobs.quote.store', $job), ['quoted_amount_ghs' => 650.00])
            ->assertRedirect(route('jobs.show', $job));

        $job->refresh();
        $this->assertSame(ServiceJob::STATUS_QUOTE_SENT, $job->status);
        $this->assertSame('650.00', (string) $job->quoted_amount_ghs);
        $this->assertSame('65.00', (string) $job->platform_fee_ghs);

        // 4. Customer reviews and locks custom quote into Safe Payment Hold in one click
        $this->actingAs($customer)
            ->get(route('jobs.index'))
            ->assertOk()
            ->assertSee('Custom Price Ready: GHS 650.00')
            ->assertSee('Lock GHS 650.00 in Safe Hold');

        $this->actingAs($customer)
            ->post(route('jobs.quote.accept', $job))
            ->assertRedirect(route('jobs.show', $job));

        $job->refresh();
        $this->assertSame(ServiceJob::STATUS_FUNDED, $job->status);
        $this->assertDatabaseHas('escrow_transactions', [
            'service_job_id' => $job->id,
            'type' => EscrowTransaction::TYPE_HOLD,
            'amount_ghs' => 650.00,
        ]);

        // 5. Funded active job reveals direct tel: "Call Artisan" alongside WhatsApp & Need Help?
        $this->actingAs($customer)
            ->get(route('jobs.index'))
            ->assertOk()
            ->assertSee('tel:'.$artisan->phone)
            ->assertSee('Call Artisan')
            ->assertSee('Share on WhatsApp')
            ->assertSee('Need Help?');

        $this->actingAs($customer)
            ->get(route('jobs.show', $job))
            ->assertOk()
            ->assertSee('tel:'.$artisan->phone)
            ->assertSee('Call Artisan')
            ->assertSee('Share Artisan Details on WhatsApp')
            ->assertSee('Need Help?');
    }
}
