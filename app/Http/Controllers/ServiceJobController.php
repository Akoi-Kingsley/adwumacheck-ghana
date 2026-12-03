<?php

namespace App\Http\Controllers;

use App\Exceptions\EscrowException;
use App\Jobs\SendBookingNotificationJob;
use App\Models\JobChangeOrder;
use App\Models\ServiceJob;
use App\Models\User;
use App\Services\EscrowService;
use App\Services\PaystackService;
use App\Support\SimplePdfReceipt;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ServiceJobController extends Controller
{
    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();

        $query = ServiceJob::query()
            ->with(['customer', 'artisan.artisanProfile', 'escrowTransactions', 'changeOrders', 'workerPayout'])
            ->latest();

        if ($user->isArtisan()) {
            $query->where('artisan_id', $user->id);
        } elseif ($user->isCustomer()) {
            $query->where('customer_id', $user->id);
        }

        $favoriteArtisans = $user->isCustomer()
            ? $user->favoriteArtisans()->with('user')->verified()->get()
            : collect();

        return view('jobs.index', [
            'jobs' => $query->get(),
            'user' => $user,
            'favoriteArtisans' => $favoriteArtisans,
        ]);
    }

    public function show(Request $request, ServiceJob $serviceJob): View
    {
        Gate::authorize('view', $serviceJob);

        /** @var User $user */
        $user = $request->user();

        $serviceJob->load(['customer', 'artisan.artisanProfile', 'escrowTransactions', 'changeOrders', 'workerPayout']);

        return view('jobs.show', [
            'job' => $serviceJob,
            'isCustomer' => $serviceJob->customer_id === $user->id,
            'isArtisan' => $serviceJob->artisan_id === $user->id,
            'isAdmin' => $user->isAdmin(),
            'calloutFeeGhs' => (float) config('adwuma.callout_fee_ghs', 20.00),
        ]);
    }

    public function receipt(Request $request, ServiceJob $serviceJob): View|Response
    {
        Gate::authorize('downloadReceipt', $serviceJob);

        $serviceJob->load(['customer', 'artisan.artisanProfile', 'escrowTransactions', 'changeOrders']);

        if ($request->query('format') === 'pdf') {
            $pdfBytes = SimplePdfReceipt::render($serviceJob);

            return response($pdfBytes, 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'attachment; filename="AdwumaCheck-Receipt-'.$serviceJob->job_reference.'.pdf"',
            ]);
        }

        return view('jobs.receipt', [
            'job' => $serviceJob,
        ]);
    }

    public function submitQuote(Request $request, ServiceJob $serviceJob, EscrowService $escrowService): RedirectResponse
    {
        Gate::authorize('submitQuote', $serviceJob);

        $validated = $request->validate([
            'quoted_amount_ghs' => ['required', 'numeric', 'min:20', 'max:50000'],
        ], [
            'quoted_amount_ghs.required' => 'Enter your price in GHS.',
            'quoted_amount_ghs.min' => 'Custom price must be at least GHS 20.',
        ]);

        try {
            $updated = $escrowService->submitCustomQuote($serviceJob, $request->user(), (float) $validated['quoted_amount_ghs']);
        } catch (EscrowException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        if (! empty($updated->customer->phone)) {
            $sms = "AdwumaCheck {$updated->job_reference}: {$updated->artisan->name} quoted GHS ".number_format((float) $updated->quoted_amount_ghs, 2).'. Open My Bookings to review & lock Safe Payment Hold.';
            if (mb_strlen($sms) >= 160) {
                $sms = mb_substr($sms, 0, 156).'...';
            }
            if (app()->environment('local')) {
                SendBookingNotificationJob::dispatchSync($updated->customer->phone, $sms, 'quote_sent');
            } else {
                SendBookingNotificationJob::dispatch($updated->customer->phone, $sms, 'quote_sent');
            }
        }

        return redirect()
            ->route('jobs.show', $updated)
            ->with('success', 'Custom price of GHS '.number_format((float) $updated->quoted_amount_ghs, 2).' sent to '.$updated->customer->name.' for approval.');
    }

    public function acceptQuote(
        Request $request,
        ServiceJob $serviceJob,
        EscrowService $escrowService,
        PaystackService $paystackService
    ): RedirectResponse {
        Gate::authorize('acceptQuote', $serviceJob);

        $useLivePaystack = $paystackService->isConfigured();
        if (! $useLivePaystack && app()->environment('production')) {
            return back()->with('error', 'Live Paystack payment is not configured yet. Please contact support.');
        }

        try {
            $locked = $escrowService->acceptCustomQuoteAndLockEscrow($serviceJob, $request->user(), $useLivePaystack);
        } catch (EscrowException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        if ($useLivePaystack) {
            try {
                $checkout = $paystackService->initializeTransaction(
                    $locked,
                    $request->user(),
                    route('payments.paystack.callback')
                );

                return redirect()->away($checkout['authorization_url']);
            } catch (EscrowException $exception) {
                return redirect()
                    ->route('jobs.show', $locked)
                    ->with('error', $exception->getMessage());
            }
        }

        if (! empty($locked->customer->phone)) {
            $sms = "AdwumaCheck {$locked->job_reference}: GHS {$locked->customerBaseDepositGhs()} held safely. 4-Digit Gate Code: {$locked->arrival_pin}. Keep your Finish Code private.";
            if (app()->environment('local')) {
                SendBookingNotificationJob::dispatchSync($locked->customer->phone, $sms, 'booking');
            } else {
                SendBookingNotificationJob::dispatch($locked->customer->phone, $sms, 'booking');
            }
        }

        return redirect()
            ->route('jobs.show', $locked)
            ->with('success', "Price locked! GHS {$locked->customerBaseDepositGhs()} is now in Safe Payment Hold until the work is done.");
    }

    public function markInTransit(Request $request, ServiceJob $serviceJob, EscrowService $escrowService): RedirectResponse
    {
        Gate::authorize('markInTransit', $serviceJob);

        try {
            $escrowService->markInTransit($serviceJob, $request->user());
        } catch (EscrowException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('jobs.show', $serviceJob)
            ->with('success', 'Status updated to On The Way. Ask for the 4-digit Arrival PIN when you reach the gate.');
    }

    public function verifyArrival(Request $request, ServiceJob $serviceJob, EscrowService $escrowService): RedirectResponse
    {
        Gate::authorize('verifyArrival', $serviceJob);

        $validated = $request->validate([
            'arrival_pin' => ['required', 'digits:4'],
        ], [
            'arrival_pin.digits' => 'The Arrival PIN must be exactly 4 digits.',
        ]);

        try {
            $escrowService->verifyArrival($serviceJob, $validated['arrival_pin'], $request->user());
        } catch (EscrowException $exception) {
            return back()
                ->withErrors(['arrival_pin' => $exception->getMessage()])
                ->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('jobs.show', $serviceJob)
            ->with('success', 'Arrival PIN verified! Job is now marked In Progress. Upload Before & After Work Done photos before finishing.');
    }

    public function uploadProof(Request $request, ServiceJob $serviceJob): RedirectResponse
    {
        Gate::authorize('uploadProof', $serviceJob);

        if ($serviceJob->status !== ServiceJob::STATUS_IN_PROGRESS) {
            return back()->with('error', 'Before & After proof photos can only be uploaded while work is in progress.');
        }

        $request->validate([
            'before_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'required_without:after_photo'],
            'after_photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'required_without:before_photo'],
        ], [
            'before_photo.required_without' => 'Select a Before or After proof photo to upload.',
        ]);

        $privateDisk = (string) config('adwuma.private_files_disk', 'private');
        $updates = [];

        if ($request->hasFile('before_photo')) {
            $updates['before_photo_path'] = Storage::disk($privateDisk)->putFile('job-proofs', $request->file('before_photo'));
        }

        if ($request->hasFile('after_photo')) {
            $updates['after_photo_path'] = Storage::disk($privateDisk)->putFile('job-proofs', $request->file('after_photo'));
        }

        $serviceJob->update($updates);

        return redirect()
            ->route('jobs.show', $serviceJob)
            ->with('success', 'Work Done proof photo(s) uploaded securely to private storage.');
    }

    public function storeChangeOrder(Request $request, ServiceJob $serviceJob, EscrowService $escrowService): RedirectResponse
    {
        Gate::authorize('createChangeOrder', $serviceJob);

        $validated = $request->validate([
            'description' => ['required', 'string', 'min:5', 'max:500'],
            'amount_ghs' => ['required', 'numeric', 'min:5', 'max:20000'],
        ]);

        try {
            $escrowService->createChangeOrder(
                $serviceJob,
                $request->user(),
                $validated['description'],
                (float) $validated['amount_ghs']
            );
        } catch (EscrowException $exception) {
            return back()->withInput()->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('jobs.show', $serviceJob)
            ->with('success', 'Spare-parts Change Order sent to customer for explicit escrow approval.');
    }

    public function approveChangeOrder(
        Request $request,
        ServiceJob $serviceJob,
        JobChangeOrder $changeOrder,
        EscrowService $escrowService
    ): RedirectResponse {
        abort_unless($changeOrder->service_job_id === $serviceJob->id, 404);
        Gate::authorize('respondChangeOrder', $serviceJob);

        try {
            $escrowService->approveChangeOrder($changeOrder, $request->user());
        } catch (EscrowException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('jobs.show', $serviceJob)
            ->with('success', "Change Order approved! Extra GHS {$changeOrder->amount_ghs} has been locked in escrow.");
    }

    public function rejectChangeOrder(
        Request $request,
        ServiceJob $serviceJob,
        JobChangeOrder $changeOrder,
        EscrowService $escrowService
    ): RedirectResponse {
        abort_unless($changeOrder->service_job_id === $serviceJob->id, 404);
        Gate::authorize('respondChangeOrder', $serviceJob);

        try {
            $escrowService->rejectChangeOrder($changeOrder, $request->user());
        } catch (EscrowException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('jobs.show', $serviceJob)
            ->with('success', 'Change Order declined. No extra funds were added to escrow.');
    }

    public function complete(Request $request, ServiceJob $serviceJob, EscrowService $escrowService): RedirectResponse
    {
        Gate::authorize('complete', $serviceJob);

        $validated = $request->validate([
            'handover_otp' => ['required', 'digits:4'],
        ], [
            'handover_otp.digits' => 'The Finish Code must be exactly 4 digits.',
        ]);

        try {
            $escrowService->releaseEscrowOnCompletion($serviceJob, $validated['handover_otp'], $request->user());
        } catch (EscrowException $exception) {
            return back()
                ->withErrors(['handover_otp' => $exception->getMessage()])
                ->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('jobs.show', $serviceJob)
            ->with('success', 'Finish Code verified! Job completed, 7-day workmanship warranty activated, and MoMo payout queued.');
    }

    public function storeReview(Request $request, ServiceJob $serviceJob): RedirectResponse
    {
        Gate::authorize('review', $serviceJob);

        if ($serviceJob->status !== ServiceJob::STATUS_COMPLETED) {
            return back()->with('error', 'You can rate your artisan only after the job is completed.');
        }

        $validated = $request->validate([
            'rating' => ['required', 'integer', 'between:1,5'],
            'review_comment' => ['nullable', 'string', 'max:250'],
        ], [
            'rating.required' => 'Please choose a star rating from 1 to 5.',
            'rating.between' => 'Star rating must be between 1 and 5.',
            'review_comment.max' => 'Keep your review short (250 characters or less).',
        ]);

        $comment = isset($validated['review_comment']) ? trim((string) $validated['review_comment']) : '';

        $serviceJob->update([
            'rating' => (int) $validated['rating'],
            'review_comment' => $comment !== '' ? $comment : null,
            'reviewed_at' => now(),
        ]);

        return redirect()
            ->route('jobs.show', $serviceJob)
            ->with('success', 'Thank you! Your rating has been saved.');
    }

    public function toggleAvailability(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        $profile = $user->artisanProfile;

        abort_unless($user->isArtisan() && $profile !== null, 403);

        $nextState = $request->has('is_available')
            ? $request->boolean('is_available')
            : ! $profile->is_available;

        $profile->update([
            'is_available' => $nextState,
        ]);

        return back()->with(
            'success',
            $nextState
                ? 'You are now marked Available for Jobs Today.'
                : 'You are now marked Unavailable for today.'
        );
    }

    public function claimWarranty(Request $request, ServiceJob $serviceJob, EscrowService $escrowService): RedirectResponse
    {
        Gate::authorize('claimWarranty', $serviceJob);

        $validated = $request->validate([
            'warranty_claim_reason' => ['required', 'string', 'min:10', 'max:1000'],
        ]);

        try {
            $updatedJob = $escrowService->claimWarranty($serviceJob, $request->user(), $validated['warranty_claim_reason']);
        } catch (EscrowException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        if (! empty($updatedJob->artisan->phone)) {
            $sms = "AdwumaCheck Warranty Re-Visit ({$updatedJob->job_reference}): {$updatedJob->customer->name} reported a 7-day follow-up issue. Please arrange a free re-visit.";
            if (app()->environment('local')) {
                SendBookingNotificationJob::dispatchSync($updatedJob->artisan->phone, $sms, 'warranty_claim');
            } else {
                SendBookingNotificationJob::dispatch($updatedJob->artisan->phone, $sms, 'warranty_claim');
            }
        }

        return redirect()
            ->route('jobs.show', $serviceJob)
            ->with('success', '7-Day Workmanship Warranty claim logged! The artisan has been notified to schedule a free follow-up re-visit.');
    }

    public function cancel(Request $request, ServiceJob $serviceJob, EscrowService $escrowService): RedirectResponse
    {
        Gate::authorize('cancel', $serviceJob);

        $validated = $request->validate([
            'cancellation_reason' => ['nullable', 'string', 'max:500'],
        ]);

        try {
            $escrowService->cancelJob(
                $serviceJob,
                $request->user(),
                (string) ($validated['cancellation_reason'] ?? '')
            );
        } catch (EscrowException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('jobs.show', $serviceJob)
            ->with('success', 'Booking cancelled and escrow settlement processed according to our call-out policy.');
    }

    public function dispute(Request $request, ServiceJob $serviceJob, EscrowService $escrowService): RedirectResponse
    {
        Gate::authorize('dispute', $serviceJob);

        $validated = $request->validate([
            'dispute_reason' => ['required', 'string', 'min:10', 'max:1000'],
        ]);

        try {
            $escrowService->openDispute($serviceJob, $request->user(), $validated['dispute_reason']);
        } catch (EscrowException $exception) {
            return back()->with('error', $exception->getMessage());
        }

        return redirect()
            ->route('jobs.show', $serviceJob)
            ->with('success', 'Dispute logged. Our operations team has a 24-hour SLA to review your Before/After proofs and escrow ledger.');
    }
}
