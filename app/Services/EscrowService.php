<?php

namespace App\Services;

use App\Exceptions\EscrowException;
use App\Models\ArtisanProfile;
use App\Models\EscrowTransaction;
use App\Models\JobChangeOrder;
use App\Models\ServiceJob;
use App\Models\User;
use App\Models\WorkerPayout;
use App\Support\GhanaPhone;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class EscrowService
{
    public const PROMO_FIRST_JOB_FREE = 'ADWUMAFREE';

    /**
     * Fund and lock customer escrow for a verified artisan booking.
     *
     * Supports ADWUMAFREE first-job platform fee waiver, third-party caretaker
     * booking fields, and optional voice-note attachment.
     *
     * @param  array{
     *     area: string,
     *     ghanapost_gps: string,
     *     latitude?: float|int|string|null,
     *     longitude?: float|int|string|null,
     *     problem_description: string,
     *     quoted_amount_ghs: float|int|string,
     *     scheduled_for?: string|\DateTimeInterface|null,
     *     gateway_reference?: string|null,
     *     promo_code?: string|null,
     *     is_third_party_booking?: bool,
     *     onsite_contact_name?: string|null,
     *     onsite_contact_phone?: string|null,
     *     voice_note_path?: string|null
     * }  $bookingData
     */
    public function fundAndLockEscrow(User $customer, User $artisan, array $bookingData, bool $deferHoldForGateway = false): ServiceJob
    {
        return DB::transaction(function () use ($customer, $artisan, $bookingData, $deferHoldForGateway): ServiceJob {
            if ($customer->id === $artisan->id) {
                throw new EscrowException('You cannot book your own artisan profile.');
            }

            /** @var ArtisanProfile|null $profile */
            $profile = ArtisanProfile::query()
                ->where('user_id', $artisan->id)
                ->lockForUpdate()
                ->first();

            if (! $profile || ! $profile->isVerified()) {
                throw new EscrowException('Only verified AdwumaCheck artisans can receive escrow bookings.');
            }

            if (! $profile->is_available) {
                throw new EscrowException('This artisan is currently unavailable for new bookings.');
            }

            $quotedAmount = round((float) $bookingData['quoted_amount_ghs'], 2);

            if ($quotedAmount <= 0) {
                throw new EscrowException('Quoted escrow amount must be greater than GHS 0.00.');
            }

            $feeRate = (float) config('adwuma.platform_fee_rate', 0.10);
            $platformFee = round($quotedAmount * $feeRate, 2);

            // Validate ADWUMAFREE first-job escrow fee waiver
            $rawPromo = strtoupper(trim((string) ($bookingData['promo_code'] ?? '')));
            $appliedPromo = null;
            $feeDiscount = 0.00;

            if ($rawPromo !== '') {
                if ($rawPromo !== self::PROMO_FIRST_JOB_FREE) {
                    throw new EscrowException('Invalid promo code. Use ADWUMAFREE on your first AdwumaCheck booking.');
                }

                $priorBookingsCount = ServiceJob::query()
                    ->where('customer_id', $customer->id)
                    ->lockForUpdate()
                    ->count();

                if ($priorBookingsCount > 0) {
                    throw new EscrowException('Promo code ADWUMAFREE is valid only on your first booking and cannot be reused.');
                }

                $appliedPromo = self::PROMO_FIRST_JOB_FREE;
                $feeDiscount = $platformFee;
            }

            $customerDepositAmount = round(max(0, $quotedAmount - $feeDiscount), 2);

            // Third-party caretaker / landlord booking validation
            $isThirdParty = (bool) ($bookingData['is_third_party_booking'] ?? false);
            $onsiteName = null;
            $onsitePhone = null;

            if ($isThirdParty) {
                $onsiteName = trim((string) ($bookingData['onsite_contact_name'] ?? ''));
                $rawOnsitePhone = trim((string) ($bookingData['onsite_contact_phone'] ?? ''));

                if ($onsiteName === '' || ! GhanaPhone::isValid($rawOnsitePhone)) {
                    throw new EscrowException('Please provide a valid on-site caretaker/tenant name and Ghanaian phone number.');
                }

                $onsitePhone = GhanaPhone::normalize($rawOnsitePhone);
            }

            [$arrivalPin, $handoverOtp] = $this->generateDistinctSecurityCodes();

            $jobReference = $this->generateUniqueJobReference();
            $scheduledFor = isset($bookingData['scheduled_for']) && $bookingData['scheduled_for'] !== ''
                ? Carbon::parse($bookingData['scheduled_for'])
                : null;

            $serviceJob = ServiceJob::query()->create([
                'job_reference' => $jobReference,
                'customer_id' => $customer->id,
                'artisan_id' => $artisan->id,
                'trade' => $profile->trade,
                'area' => $bookingData['area'],
                'is_third_party_booking' => $isThirdParty,
                'onsite_contact_name' => $onsiteName,
                'onsite_contact_phone' => $onsitePhone,
                'ghanapost_gps' => strtoupper(trim($bookingData['ghanapost_gps'])),
                'latitude' => isset($bookingData['latitude']) && $bookingData['latitude'] !== '' ? (float) $bookingData['latitude'] : null,
                'longitude' => isset($bookingData['longitude']) && $bookingData['longitude'] !== '' ? (float) $bookingData['longitude'] : null,
                'problem_description' => trim($bookingData['problem_description']),
                'quoted_amount_ghs' => $quotedAmount,
                'platform_fee_ghs' => $platformFee,
                'promo_code' => $appliedPromo,
                'fee_discount_ghs' => $feeDiscount,
                'status' => $deferHoldForGateway ? 'pending_payment' : ServiceJob::STATUS_FUNDED,
                'arrival_pin' => $arrivalPin,
                'arrival_verified_at' => null,
                'handover_otp' => $handoverOtp,
                'voice_note_path' => $bookingData['voice_note_path'] ?? null,
                'scheduled_for' => $scheduledFor,
                'preferred_window' => ! empty($bookingData['preferred_window']) ? trim((string) $bookingData['preferred_window']) : ServiceJob::PREFERRED_WINDOWS[0],
                'completed_at' => null,
            ]);

            if (! $deferHoldForGateway) {
                $gatewayRef = $bookingData['gateway_reference']
                    ?? 'ESC-HOLD-'.$jobReference.'-'.strtoupper(Str::random(4));

                $promoNote = $appliedPromo !== null
                    ? sprintf(' Promo %s applied: 100%% platform fee waived (GHS %.2f discount; artisan net base payout untouched).', $appliedPromo, $feeDiscount)
                    : '';

                EscrowTransaction::query()->create([
                    'service_job_id' => $serviceJob->id,
                    'type' => EscrowTransaction::TYPE_HOLD,
                    'amount_ghs' => $customerDepositAmount,
                    'promo_code' => $appliedPromo,
                    'fee_discount_ghs' => $feeDiscount,
                    'gateway_reference' => $gatewayRef,
                    'notes' => sprintf(
                        'Escrow funded and locked for %s (%s). Quoted: GHS %.2f, Platform fee: GHS %.2f.%s Spare parts remain excluded unless approved via Change Order.',
                        $serviceJob->trade,
                        $serviceJob->area,
                        $quotedAmount,
                        $platformFee,
                        $promoNote
                    ),
                ]);
            }

            return $serviceJob->load(['customer', 'artisan.artisanProfile', 'escrowTransactions', 'changeOrders', 'workerPayout']);
        });
    }

    /**
     * Submit a free custom price request for larger projects without locking payment upfront.
     */
    public function requestCustomQuote(User $customer, User $artisan, array $bookingData): ServiceJob
    {
        return DB::transaction(function () use ($customer, $artisan, $bookingData): ServiceJob {
            if ($customer->id === $artisan->id) {
                throw new EscrowException('You cannot request a quote from your own artisan profile.');
            }

            /** @var ArtisanProfile|null $profile */
            $profile = ArtisanProfile::query()
                ->where('user_id', $artisan->id)
                ->lockForUpdate()
                ->first();

            if (! $profile || ! $profile->isVerified()) {
                throw new EscrowException('Only ID-checked AdwumaCheck artisans can receive custom price requests.');
            }

            if (! $profile->is_available) {
                throw new EscrowException('This artisan is currently unavailable for new requests.');
            }

            $rawPromo = strtoupper(trim((string) ($bookingData['promo_code'] ?? '')));
            $appliedPromo = null;

            if ($rawPromo !== '') {
                if ($rawPromo !== self::PROMO_FIRST_JOB_FREE) {
                    throw new EscrowException('Invalid promo code. Use ADWUMAFREE on your first AdwumaCheck booking.');
                }

                $priorBookingsCount = ServiceJob::query()
                    ->where('customer_id', $customer->id)
                    ->lockForUpdate()
                    ->count();

                if ($priorBookingsCount > 0) {
                    throw new EscrowException('Promo code ADWUMAFREE is valid only on your first booking and cannot be reused.');
                }

                $appliedPromo = self::PROMO_FIRST_JOB_FREE;
            }

            $isThirdParty = (bool) ($bookingData['is_third_party_booking'] ?? false);
            $onsiteName = null;
            $onsitePhone = null;

            if ($isThirdParty) {
                $onsiteName = trim((string) ($bookingData['onsite_contact_name'] ?? ''));
                $rawOnsitePhone = trim((string) ($bookingData['onsite_contact_phone'] ?? ''));

                if ($onsiteName === '' || ! GhanaPhone::isValid($rawOnsitePhone)) {
                    throw new EscrowException('Please provide a valid on-site caretaker/tenant name and Ghanaian phone number.');
                }

                $onsitePhone = GhanaPhone::normalize($rawOnsitePhone);
            }

            [$arrivalPin, $handoverOtp] = $this->generateDistinctSecurityCodes();
            $jobReference = $this->generateUniqueJobReference();
            $preferredWindow = ! empty($bookingData['preferred_window'])
                ? trim((string) $bookingData['preferred_window'])
                : ServiceJob::PREFERRED_WINDOWS[0];

            $serviceJob = ServiceJob::query()->create([
                'job_reference' => $jobReference,
                'customer_id' => $customer->id,
                'artisan_id' => $artisan->id,
                'trade' => $profile->trade,
                'area' => $bookingData['area'],
                'is_third_party_booking' => $isThirdParty,
                'onsite_contact_name' => $onsiteName,
                'onsite_contact_phone' => $onsitePhone,
                'ghanapost_gps' => strtoupper(trim($bookingData['ghanapost_gps'])),
                'latitude' => isset($bookingData['latitude']) && $bookingData['latitude'] !== '' ? (float) $bookingData['latitude'] : null,
                'longitude' => isset($bookingData['longitude']) && $bookingData['longitude'] !== '' ? (float) $bookingData['longitude'] : null,
                'problem_description' => trim($bookingData['problem_description']),
                'quoted_amount_ghs' => 0.00,
                'platform_fee_ghs' => 0.00,
                'promo_code' => $appliedPromo,
                'fee_discount_ghs' => 0.00,
                'status' => ServiceJob::STATUS_QUOTE_REQUESTED,
                'arrival_pin' => $arrivalPin,
                'arrival_verified_at' => null,
                'handover_otp' => $handoverOtp,
                'voice_note_path' => $bookingData['voice_note_path'] ?? null,
                'scheduled_for' => null,
                'preferred_window' => $preferredWindow,
                'completed_at' => null,
            ]);

            return $serviceJob->load(['customer', 'artisan.artisanProfile', 'escrowTransactions', 'changeOrders', 'workerPayout']);
        });
    }

    /**
     * Artisan enters an exact GHS quote for a custom price request.
     */
    public function submitCustomQuote(ServiceJob $serviceJob, User $artisan, float $quotedAmountGhs): ServiceJob
    {
        return DB::transaction(function () use ($serviceJob, $artisan, $quotedAmountGhs): ServiceJob {
            /** @var ServiceJob $lockedJob */
            $lockedJob = ServiceJob::query()
                ->whereKey($serviceJob->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedJob->artisan_id !== $artisan->id) {
                throw new EscrowException('Only the assigned artisan can send a custom price quote.');
            }

            if (! in_array($lockedJob->status, [ServiceJob::STATUS_QUOTE_REQUESTED, ServiceJob::STATUS_QUOTE_SENT], true)) {
                throw new EscrowException('A custom price can only be entered while the job is awaiting a quote.');
            }

            $quotedAmount = round($quotedAmountGhs, 2);
            if ($quotedAmount < 20.00) {
                throw new EscrowException('Custom price must be at least GHS 20.00.');
            }

            $feeRate = (float) config('adwuma.platform_fee_rate', 0.10);
            $platformFee = round($quotedAmount * $feeRate, 2);
            $feeDiscount = $lockedJob->promo_code === self::PROMO_FIRST_JOB_FREE ? $platformFee : 0.00;

            $lockedJob->update([
                'quoted_amount_ghs' => $quotedAmount,
                'platform_fee_ghs' => $platformFee,
                'fee_discount_ghs' => $feeDiscount,
                'status' => ServiceJob::STATUS_QUOTE_SENT,
            ]);

            return $lockedJob->fresh(['customer', 'artisan.artisanProfile', 'escrowTransactions', 'changeOrders', 'workerPayout']);
        });
    }

    /**
     * Customer reviews and locks the artisan's custom price into Safe Payment Hold in one click.
     */
    public function acceptCustomQuoteAndLockEscrow(ServiceJob $serviceJob, User $customer, bool $deferHoldForGateway = false): ServiceJob
    {
        return DB::transaction(function () use ($serviceJob, $customer, $deferHoldForGateway): ServiceJob {
            /** @var ServiceJob $lockedJob */
            $lockedJob = ServiceJob::query()
                ->whereKey($serviceJob->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedJob->customer_id !== $customer->id) {
                throw new EscrowException('Only the requesting customer can lock this custom price.');
            }

            if ($lockedJob->status !== ServiceJob::STATUS_QUOTE_SENT) {
                throw new EscrowException('This job does not have a pending custom price ready to lock.');
            }

            $quotedAmount = round((float) $lockedJob->quoted_amount_ghs, 2);
            if ($quotedAmount <= 0) {
                throw new EscrowException('Quoted amount must be greater than GHS 0.00.');
            }

            $feeRate = (float) config('adwuma.platform_fee_rate', 0.10);
            $platformFee = round($quotedAmount * $feeRate, 2);
            $feeDiscount = 0.00;
            $appliedPromo = null;

            if ($lockedJob->promo_code === self::PROMO_FIRST_JOB_FREE) {
                $otherBookings = ServiceJob::query()
                    ->where('customer_id', $customer->id)
                    ->where('id', '!=', $lockedJob->id)
                    ->lockForUpdate()
                    ->count();

                if ($otherBookings === 0) {
                    $appliedPromo = self::PROMO_FIRST_JOB_FREE;
                    $feeDiscount = $platformFee;
                }
            }

            $customerDepositAmount = round(max(0, $quotedAmount - $feeDiscount), 2);

            $lockedJob->update([
                'platform_fee_ghs' => $platformFee,
                'promo_code' => $appliedPromo,
                'fee_discount_ghs' => $feeDiscount,
                'status' => $deferHoldForGateway ? 'pending_payment' : ServiceJob::STATUS_FUNDED,
            ]);

            if (! $deferHoldForGateway) {
                $gatewayRef = 'ESC-HOLD-'.$lockedJob->job_reference.'-'.strtoupper(Str::random(4));

                EscrowTransaction::query()->create([
                    'service_job_id' => $lockedJob->id,
                    'type' => EscrowTransaction::TYPE_HOLD,
                    'amount_ghs' => $customerDepositAmount,
                    'promo_code' => $appliedPromo,
                    'fee_discount_ghs' => $feeDiscount,
                    'gateway_reference' => $gatewayRef,
                    'notes' => sprintf(
                        'Custom price approved and locked in Safe Payment Hold for %s (%s). Quoted: GHS %.2f, Service fee: GHS %.2f.',
                        $lockedJob->trade,
                        $lockedJob->area,
                        $quotedAmount,
                        $platformFee
                    ),
                ]);
            }

            return $lockedJob->fresh(['customer', 'artisan.artisanProfile', 'escrowTransactions', 'changeOrders', 'workerPayout']);
        });
    }

    /**
     * Mark a funded job as in_transit when the artisan sets off to the customer's location.
     */
    public function markInTransit(ServiceJob $serviceJob, User $artisan): ServiceJob
    {
        return DB::transaction(function () use ($serviceJob, $artisan): ServiceJob {
            /** @var ServiceJob $lockedJob */
            $lockedJob = ServiceJob::query()
                ->whereKey($serviceJob->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedJob->artisan_id !== $artisan->id) {
                throw new EscrowException('Only the assigned artisan can update transit status.');
            }

            if ($lockedJob->status !== ServiceJob::STATUS_FUNDED) {
                throw new EscrowException('Only newly funded jobs can be marked as on the way.');
            }

            $lockedJob->update([
                'status' => ServiceJob::STATUS_IN_TRANSIT,
            ]);

            return $lockedJob->fresh(['customer', 'artisan.artisanProfile', 'escrowTransactions', 'changeOrders', 'workerPayout']);
        });
    }

    /**
     * Verify artisan arrival at the customer's gate/door using the 4-digit arrival PIN.
     */
    public function verifyArrival(ServiceJob $serviceJob, string $submittedPin, ?User $actingArtisan = null): ServiceJob
    {
        return DB::transaction(function () use ($serviceJob, $submittedPin, $actingArtisan): ServiceJob {
            /** @var ServiceJob $lockedJob */
            $lockedJob = ServiceJob::query()
                ->whereKey($serviceJob->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($actingArtisan !== null && $lockedJob->artisan_id !== $actingArtisan->id) {
                throw new EscrowException('Only the assigned artisan can verify arrival for this job.');
            }

            if (! in_array($lockedJob->status, [ServiceJob::STATUS_FUNDED, ServiceJob::STATUS_IN_TRANSIT], true)) {
                throw new EscrowException('Arrival can only be verified while the job is funded or in transit.');
            }

            if ($lockedJob->arrival_verified_at !== null) {
                throw new EscrowException('Artisan arrival has already been verified for this job.');
            }

            $cleanPin = trim($submittedPin);

            if (! preg_match('/^\d{4}$/', $cleanPin) || ! hash_equals((string) $lockedJob->arrival_pin, $cleanPin)) {
                throw new EscrowException('Invalid 4-digit Arrival PIN. Please confirm the gate/door code with the customer or on-site contact.');
            }

            $lockedJob->update([
                'status' => ServiceJob::STATUS_IN_PROGRESS,
                'arrival_verified_at' => now(),
            ]);

            return $lockedJob->fresh(['customer', 'artisan.artisanProfile', 'escrowTransactions', 'changeOrders', 'workerPayout']);
        });
    }

    /**
     * Release locked escrow workmanship (+ approved change-order parts) funds when the
     * artisan uploads Before & After proof photos and submits the customer's secret
     * 4-digit handover finish code (handover_otp).
     *
     * Sets 7-day workmanship warranty expiry and records a pending WorkerPayout.
     */
    public function releaseEscrowOnCompletion(ServiceJob $serviceJob, string $submittedOtp, ?User $actingArtisan = null): ServiceJob
    {
        return DB::transaction(function () use ($serviceJob, $submittedOtp, $actingArtisan): ServiceJob {
            /** @var ServiceJob $lockedJob */
            $lockedJob = ServiceJob::query()
                ->whereKey($serviceJob->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($actingArtisan !== null && $lockedJob->artisan_id !== $actingArtisan->id) {
                throw new EscrowException('Only the assigned artisan can submit the completion finish code.');
            }

            if ($lockedJob->status !== ServiceJob::STATUS_IN_PROGRESS) {
                throw new EscrowException('Escrow can only be released after arrival is verified and work is in progress.');
            }

            if (! $lockedJob->hasRequiredProofPhotos()) {
                throw new EscrowException('Upload both Before and After "Work Done" proof photos before entering the customer Finish Code.');
            }

            $alreadyReleased = EscrowTransaction::query()
                ->where('service_job_id', $lockedJob->id)
                ->where('type', EscrowTransaction::TYPE_RELEASE)
                ->lockForUpdate()
                ->exists();

            if ($alreadyReleased) {
                throw new EscrowException('Escrow funds have already been released for this job.');
            }

            $cleanOtp = trim($submittedOtp);

            if (! preg_match('/^\d{4}$/', $cleanOtp) || ! hash_equals((string) $lockedJob->handover_otp, $cleanOtp)) {
                throw new EscrowException('Invalid 4-digit Finish Code. Ask the paying customer for their private handover code only after work is done.');
            }

            $approvedPartsTotal = (float) JobChangeOrder::query()
                ->where('service_job_id', $lockedJob->id)
                ->where('status', JobChangeOrder::STATUS_APPROVED)
                ->lockForUpdate()
                ->sum('amount_ghs');

            $baseNetWorkmanship = round(((float) $lockedJob->quoted_amount_ghs) - ((float) $lockedJob->platform_fee_ghs), 2);
            $totalPayout = max(0, round($baseNetWorkmanship + $approvedPartsTotal, 2));

            $completedAt = now();
            $warrantyExpiresAt = $completedAt->copy()->addDays(7);

            $lockedJob->update([
                'status' => ServiceJob::STATUS_COMPLETED,
                'completed_at' => $completedAt,
                'warranty_expires_at' => $warrantyExpiresAt,
            ]);

            /** @var ArtisanProfile|null $artisanProfile */
            $artisanProfile = ArtisanProfile::query()
                ->where('user_id', $lockedJob->artisan_id)
                ->lockForUpdate()
                ->first();

            if ($artisanProfile) {
                $artisanProfile->update(['is_available' => true]);
            }

            EscrowTransaction::query()->create([
                'service_job_id' => $lockedJob->id,
                'type' => EscrowTransaction::TYPE_RELEASE,
                'amount_ghs' => $totalPayout,
                'promo_code' => $lockedJob->promo_code,
                'fee_discount_ghs' => (float) $lockedJob->fee_discount_ghs,
                'gateway_reference' => 'ESC-REL-'.$lockedJob->job_reference.'-'.strtoupper(Str::random(4)),
                'notes' => sprintf(
                    'Escrow released after Before/After proof & customer Finish Code verification. Base Gross: GHS %.2f, Platform Fee: GHS %.2f (Waiver: GHS %.2f), Approved Parts: GHS %.2f, Net Released: GHS %.2f. 7-Day Warranty until %s.',
                    (float) $lockedJob->quoted_amount_ghs,
                    (float) $lockedJob->platform_fee_ghs,
                    (float) $lockedJob->fee_discount_ghs,
                    $approvedPartsTotal,
                    $totalPayout,
                    $warrantyExpiresAt->format('Y-m-d')
                ),
            ]);

            WorkerPayout::query()->firstOrCreate(
                ['service_job_id' => $lockedJob->id],
                [
                    'artisan_id' => $lockedJob->artisan_id,
                    'momo_provider' => $artisanProfile?->momo_provider,
                    'momo_number' => $artisanProfile?->momo_number,
                    'momo_account_name' => $artisanProfile?->momo_account_name,
                    'amount_ghs' => $totalPayout,
                    'status' => WorkerPayout::STATUS_PENDING,
                ]
            );

            return $lockedJob->fresh(['customer', 'artisan.artisanProfile', 'escrowTransactions', 'changeOrders', 'workerPayout']);
        });
    }

    /**
     * Claim the 7-day workmanship warranty for a free re-visit on a completed job.
     */
    public function claimWarranty(ServiceJob $serviceJob, User $customer, string $reason): ServiceJob
    {
        return DB::transaction(function () use ($serviceJob, $customer, $reason): ServiceJob {
            /** @var ServiceJob $lockedJob */
            $lockedJob = ServiceJob::query()
                ->whereKey($serviceJob->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedJob->customer_id !== $customer->id) {
                throw new EscrowException('Only the booking customer can file a workmanship warranty claim.');
            }

            if ($lockedJob->status !== ServiceJob::STATUS_COMPLETED) {
                throw new EscrowException('Workmanship warranty claims apply only to completed jobs.');
            }

            if (! $lockedJob->isWarrantyActive()) {
                throw new EscrowException('The 7-day workmanship warranty period for this job has expired.');
            }

            if ($lockedJob->warranty_claimed_at !== null) {
                throw new EscrowException('A warranty follow-up re-visit claim has already been submitted for this job.');
            }

            $lockedJob->update([
                'warranty_claimed_at' => now(),
                'warranty_claim_reason' => trim($reason),
            ]);

            return $lockedJob->fresh(['customer', 'artisan.artisanProfile', 'escrowTransactions', 'changeOrders', 'workerPayout']);
        });
    }

    /**
     * Admin reconciles an artisan's pending MoMo payout as paid_out.
     */
    public function reconcileWorkerPayout(WorkerPayout $payout, User $admin, ?string $reference = null): WorkerPayout
    {
        return DB::transaction(function () use ($payout, $admin, $reference): WorkerPayout {
            if (! $admin->isAdmin()) {
                throw new EscrowException('Only administrators can reconcile artisan MoMo payouts.');
            }

            /** @var WorkerPayout $lockedPayout */
            $lockedPayout = WorkerPayout::query()
                ->whereKey($payout->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedPayout->status === WorkerPayout::STATUS_PAID_OUT) {
                throw new EscrowException('This MoMo payout has already been marked as paid out.');
            }

            $profile = ArtisanProfile::query()->where('user_id', $lockedPayout->artisan_id)->first();
            $cleanRef = trim((string) $reference) !== ''
                ? strtoupper(trim((string) $reference))
                : 'MOMO-OUT-'.now()->format('ymd').'-'.strtoupper(Str::random(5));

            $lockedPayout->update([
                'momo_provider' => $lockedPayout->momo_provider ?: $profile?->momo_provider,
                'momo_number' => $lockedPayout->momo_number ?: $profile?->momo_number,
                'momo_account_name' => $lockedPayout->momo_account_name ?: $profile?->momo_account_name,
                'status' => WorkerPayout::STATUS_PAID_OUT,
                'payout_reference' => $cleanRef,
                'paid_out_at' => now(),
            ]);

            return $lockedPayout->fresh(['artisan', 'serviceJob']);
        });
    }

    /**
     * Cancel a service job with Call-Out Fee protection.
     */
    public function cancelJob(ServiceJob $serviceJob, User $actingUser, string $reason = ''): ServiceJob
    {
        return DB::transaction(function () use ($serviceJob, $actingUser, $reason): ServiceJob {
            /** @var ServiceJob $lockedJob */
            $lockedJob = ServiceJob::query()
                ->whereKey($serviceJob->id)
                ->lockForUpdate()
                ->firstOrFail();

            $canCancel = $actingUser->isAdmin()
                || $lockedJob->customer_id === $actingUser->id
                || $lockedJob->artisan_id === $actingUser->id;

            if (! $canCancel) {
                throw new EscrowException('You are not authorized to cancel this service job.');
            }

            if (in_array($lockedJob->status, [ServiceJob::STATUS_COMPLETED, ServiceJob::STATUS_CANCELLED], true)) {
                throw new EscrowException('Completed or already cancelled jobs cannot be cancelled again.');
            }

            $totalHeld = round((float) EscrowTransaction::query()
                ->where('service_job_id', $lockedJob->id)
                ->where('type', EscrowTransaction::TYPE_HOLD)
                ->lockForUpdate()
                ->sum('amount_ghs'), 2);

            $inTransitOrArrived = $lockedJob->status === ServiceJob::STATUS_IN_TRANSIT
                || $lockedJob->status === ServiceJob::STATUS_IN_PROGRESS
                || $lockedJob->arrival_verified_at !== null;

            $cleanReason = trim($reason) !== '' ? trim($reason) : 'Cancelled by '.$actingUser->name;

            if ($inTransitOrArrived && $totalHeld > 0) {
                $flatCalloutFee = (float) config('adwuma.callout_fee_ghs', 20.00);
                $calloutFee = round(min($flatCalloutFee, $totalHeld), 2);
                $customerRefund = round(max(0, $totalHeld - $calloutFee), 2);

                EscrowTransaction::query()->create([
                    'service_job_id' => $lockedJob->id,
                    'type' => EscrowTransaction::TYPE_CALLOUT_FEE,
                    'amount_ghs' => $calloutFee,
                    'gateway_reference' => 'ESC-CALLOUT-'.$lockedJob->job_reference.'-'.strtoupper(Str::random(4)),
                    'notes' => sprintf(
                        'Flat GHS %.2f call-out transport compensation paid to artisan (job cancelled while %s). Reason: %s',
                        $calloutFee,
                        $lockedJob->status,
                        $cleanReason
                    ),
                ]);

                if ($customerRefund > 0) {
                    EscrowTransaction::query()->create([
                        'service_job_id' => $lockedJob->id,
                        'type' => EscrowTransaction::TYPE_REFUND,
                        'amount_ghs' => $customerRefund,
                        'gateway_reference' => 'ESC-REF-'.$lockedJob->job_reference.'-'.strtoupper(Str::random(4)),
                        'notes' => sprintf(
                            'Remaining escrow balance refunded to customer after GHS %.2f artisan call-out fee. Total held: GHS %.2f.',
                            $calloutFee,
                            $totalHeld
                        ),
                    ]);
                }
            } elseif ($totalHeld > 0) {
                EscrowTransaction::query()->create([
                    'service_job_id' => $lockedJob->id,
                    'type' => EscrowTransaction::TYPE_REFUND,
                    'amount_ghs' => $totalHeld,
                    'gateway_reference' => 'ESC-REF-'.$lockedJob->job_reference.'-'.strtoupper(Str::random(4)),
                    'notes' => sprintf(
                        'Full 100%% escrow refund issued (cancelled prior to artisan transit/arrival). Reason: %s',
                        $cleanReason
                    ),
                ]);
            }

            JobChangeOrder::query()
                ->where('service_job_id', $lockedJob->id)
                ->where('status', JobChangeOrder::STATUS_PENDING)
                ->update(['status' => JobChangeOrder::STATUS_REJECTED]);

            $lockedJob->update([
                'status' => ServiceJob::STATUS_CANCELLED,
                'cancelled_at' => now(),
                'cancellation_reason' => $cleanReason,
            ]);

            ArtisanProfile::query()
                ->where('user_id', $lockedJob->artisan_id)
                ->update(['is_available' => true]);

            return $lockedJob->fresh(['customer', 'artisan.artisanProfile', 'escrowTransactions', 'changeOrders', 'workerPayout']);
        });
    }

    /**
     * Auto-refund a funded no-show job where the artisan failed to verify the 4-digit
     * Arrival PIN within 2 hours past scheduled_for.
     */
    public function expireUnstartedNoShowJob(ServiceJob $serviceJob): bool
    {
        return DB::transaction(function () use ($serviceJob): bool {
            /** @var ServiceJob|null $lockedJob */
            $lockedJob = ServiceJob::query()
                ->whereKey($serviceJob->id)
                ->lockForUpdate()
                ->first();

            if (! $lockedJob) {
                return false;
            }

            $graceHours = (int) config('adwuma.no_show_grace_hours', 2);

            if (
                $lockedJob->status !== ServiceJob::STATUS_FUNDED
                || $lockedJob->arrival_verified_at !== null
                || $lockedJob->scheduled_for === null
                || $lockedJob->scheduled_for->gt(now()->subHours($graceHours))
            ) {
                return false;
            }

            $totalHeld = round((float) EscrowTransaction::query()
                ->where('service_job_id', $lockedJob->id)
                ->where('type', EscrowTransaction::TYPE_HOLD)
                ->lockForUpdate()
                ->sum('amount_ghs'), 2);

            if ($totalHeld > 0) {
                EscrowTransaction::query()->create([
                    'service_job_id' => $lockedJob->id,
                    'type' => EscrowTransaction::TYPE_REFUND,
                    'amount_ghs' => $totalHeld,
                    'gateway_reference' => 'ESC-NOSHOW-'.$lockedJob->job_reference.'-'.strtoupper(Str::random(4)),
                    'notes' => sprintf(
                        'Automatic 100%% escrow refund: artisan did not verify Arrival PIN within %d hours of scheduled visit (%s).',
                        $graceHours,
                        $lockedJob->scheduled_for->toDateTimeString()
                    ),
                ]);
            }

            $lockedJob->update([
                'status' => ServiceJob::STATUS_CANCELLED,
                'cancelled_at' => now(),
                'cancellation_reason' => sprintf(
                    'Auto-refunded: artisan failed to verify Arrival PIN within %d hours past scheduled time.',
                    $graceHours
                ),
            ]);

            ArtisanProfile::query()
                ->where('user_id', $lockedJob->artisan_id)
                ->lockForUpdate()
                ->update(['is_available' => true]);

            /** @var User|null $artisan */
            $artisan = User::query()
                ->whereKey($lockedJob->artisan_id)
                ->lockForUpdate()
                ->first();

            if ($artisan) {
                $penalty = (float) config('adwuma.no_show_reliability_penalty', 10.00);
                $newScore = max(0.00, round(((float) $artisan->reliability_score) - $penalty, 2));
                $artisan->update(['reliability_score' => $newScore]);
            }

            return true;
        });
    }

    /**
     * Allow an on-site artisan to submit an itemized spare parts / materials Change Order.
     */
    public function createChangeOrder(ServiceJob $serviceJob, User $artisan, string $description, float $amountGhs): JobChangeOrder
    {
        return DB::transaction(function () use ($serviceJob, $artisan, $description, $amountGhs): JobChangeOrder {
            /** @var ServiceJob $lockedJob */
            $lockedJob = ServiceJob::query()
                ->whereKey($serviceJob->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedJob->artisan_id !== $artisan->id) {
                throw new EscrowException('Only the assigned artisan can submit a spare-parts change order.');
            }

            if ($lockedJob->status !== ServiceJob::STATUS_IN_PROGRESS) {
                throw new EscrowException('Change orders can only be requested while on-site work is in progress.');
            }

            $cleanAmount = round($amountGhs, 2);
            if ($cleanAmount <= 0) {
                throw new EscrowException('Change order amount must be greater than GHS 0.00.');
            }

            return JobChangeOrder::query()->create([
                'service_job_id' => $lockedJob->id,
                'description' => trim($description),
                'amount_ghs' => $cleanAmount,
                'status' => JobChangeOrder::STATUS_PENDING,
                'approved_at' => null,
            ]);
        });
    }

    /**
     * Customer approves a pending Change Order, atomically locking the extra spare-parts amount into escrow.
     */
    public function approveChangeOrder(JobChangeOrder $changeOrder, User $customer): JobChangeOrder
    {
        return DB::transaction(function () use ($changeOrder, $customer): JobChangeOrder {
            /** @var JobChangeOrder $lockedOrder */
            $lockedOrder = JobChangeOrder::query()
                ->whereKey($changeOrder->id)
                ->lockForUpdate()
                ->firstOrFail();

            /** @var ServiceJob $lockedJob */
            $lockedJob = ServiceJob::query()
                ->whereKey($lockedOrder->service_job_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedJob->customer_id !== $customer->id) {
                throw new EscrowException('Only the booking customer can approve a spare-parts change order.');
            }

            if ($lockedJob->status !== ServiceJob::STATUS_IN_PROGRESS) {
                throw new EscrowException('Change orders can only be approved while the job is in progress.');
            }

            if (! $lockedOrder->isPending()) {
                throw new EscrowException('This change order has already been processed.');
            }

            $lockedOrder->update([
                'status' => JobChangeOrder::STATUS_APPROVED,
                'approved_at' => now(),
            ]);

            EscrowTransaction::query()->create([
                'service_job_id' => $lockedJob->id,
                'type' => EscrowTransaction::TYPE_HOLD,
                'amount_ghs' => (float) $lockedOrder->amount_ghs,
                'gateway_reference' => 'ESC-CO-'.$lockedJob->job_reference.'-'.$lockedOrder->id,
                'notes' => sprintf(
                    'Customer-approved Change Order #%d locked in escrow: %s',
                    $lockedOrder->id,
                    $lockedOrder->description
                ),
            ]);

            return $lockedOrder->fresh('serviceJob');
        });
    }

    /**
     * Customer rejects a pending Change Order (no extra escrow funds locked).
     */
    public function rejectChangeOrder(JobChangeOrder $changeOrder, User $customer): JobChangeOrder
    {
        return DB::transaction(function () use ($changeOrder, $customer): JobChangeOrder {
            /** @var JobChangeOrder $lockedOrder */
            $lockedOrder = JobChangeOrder::query()
                ->whereKey($changeOrder->id)
                ->lockForUpdate()
                ->firstOrFail();

            /** @var ServiceJob $lockedJob */
            $lockedJob = ServiceJob::query()
                ->whereKey($lockedOrder->service_job_id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedJob->customer_id !== $customer->id) {
                throw new EscrowException('Only the booking customer can reject a change order.');
            }

            if (! $lockedOrder->isPending()) {
                throw new EscrowException('This change order has already been processed.');
            }

            $lockedOrder->update([
                'status' => JobChangeOrder::STATUS_REJECTED,
            ]);

            return $lockedOrder->fresh('serviceJob');
        });
    }

    /**
     * Flag an active job as disputed for Admin 24-hour SLA resolution.
     */
    public function openDispute(ServiceJob $serviceJob, User $actingUser, string $reason): ServiceJob
    {
        return DB::transaction(function () use ($serviceJob, $actingUser, $reason): ServiceJob {
            /** @var ServiceJob $lockedJob */
            $lockedJob = ServiceJob::query()
                ->whereKey($serviceJob->id)
                ->lockForUpdate()
                ->firstOrFail();

            if ($lockedJob->customer_id !== $actingUser->id && $lockedJob->artisan_id !== $actingUser->id) {
                throw new EscrowException('Only the customer or assigned artisan can raise a dispute.');
            }

            if (in_array($lockedJob->status, [ServiceJob::STATUS_COMPLETED, ServiceJob::STATUS_CANCELLED, ServiceJob::STATUS_DISPUTED], true)) {
                throw new EscrowException('A dispute cannot be opened for this job in its current status.');
            }

            $lockedJob->update([
                'status' => ServiceJob::STATUS_DISPUTED,
                'disputed_at' => now(),
                'dispute_reason' => trim($reason),
            ]);

            return $lockedJob->fresh(['customer', 'artisan.artisanProfile', 'escrowTransactions', 'changeOrders', 'workerPayout']);
        });
    }

    /**
     * Idempotently credit a verified Paystack webhook charge.success callback into escrow.
     *
     * @return array{status: string, transaction: EscrowTransaction}
     */
    public function creditFromPaystackWebhook(string $gatewayReference, string $jobReference, float $amountGhs): array
    {
        return DB::transaction(function () use ($gatewayReference, $jobReference, $amountGhs): array {
            $cleanGatewayRef = trim($gatewayReference);

            /** @var EscrowTransaction|null $existing */
            $existing = EscrowTransaction::query()
                ->where('gateway_reference', $cleanGatewayRef)
                ->lockForUpdate()
                ->first();

            if ($existing) {
                return [
                    'status' => 'already_processed',
                    'transaction' => $existing,
                ];
            }

            /** @var ServiceJob|null $lockedJob */
            $lockedJob = ServiceJob::query()
                ->where('job_reference', trim($jobReference))
                ->lockForUpdate()
                ->first();

            if (! $lockedJob) {
                throw new EscrowException("Service job {$jobReference} not found for Paystack webhook credit.");
            }

            $cleanAmount = round($amountGhs, 2);
            if ($cleanAmount <= 0) {
                throw new EscrowException('Paystack webhook amount must be greater than GHS 0.00.');
            }

            if ($lockedJob->status === 'pending_payment') {
                $lockedJob->update(['status' => ServiceJob::STATUS_FUNDED]);
            }

            $transaction = EscrowTransaction::query()->create([
                'service_job_id' => $lockedJob->id,
                'type' => EscrowTransaction::TYPE_HOLD,
                'amount_ghs' => $cleanAmount,
                'promo_code' => $lockedJob->promo_code,
                'fee_discount_ghs' => (float) $lockedJob->fee_discount_ghs,
                'gateway_reference' => $cleanGatewayRef,
                'notes' => sprintf(
                    'Verified Paystack payment hold credited for job %s (Ref: %s).',
                    $lockedJob->job_reference,
                    $cleanGatewayRef
                ),
            ]);

            return [
                'status' => 'credited',
                'transaction' => $transaction,
            ];
        });
    }

    /**
     * @return array{0: string, 1: string}
     */
    protected function generateDistinctSecurityCodes(): array
    {
        $arrivalPin = str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);

        do {
            $handoverOtp = str_pad((string) random_int(0, 9999), 4, '0', STR_PAD_LEFT);
        } while ($handoverOtp === $arrivalPin);

        return [$arrivalPin, $handoverOtp];
    }

    protected function generateUniqueJobReference(): string
    {
        do {
            $reference = 'ADC-'.now()->format('ymd').'-'.strtoupper(Str::random(5));
        } while (ServiceJob::query()->where('job_reference', $reference)->exists());

        return $reference;
    }
}
