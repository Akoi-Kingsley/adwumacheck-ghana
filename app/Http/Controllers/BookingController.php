<?php

namespace App\Http\Controllers;

use App\Exceptions\EscrowException;
use App\Jobs\SendBookingNotificationJob;
use App\Mail\WelcomeCustomerMail;
use App\Models\ArtisanProfile;
use App\Models\CustomerAddress;
use App\Models\ServiceJob;
use App\Models\User;
use App\Services\EscrowService;
use App\Services\PaystackService;
use App\Support\GhanaPhone;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class BookingController extends Controller
{
    public function create(Request $request, ArtisanProfile $artisan): View
    {
        abort_unless($artisan->isVerified(), 404, 'This artisan profile is not available for booking.');

        $artisan->load('user');
        $corridors = config('adwuma.corridors', []);
        $corridorMeta = config('adwuma.corridor_meta', []);
        $areaCoordinates = config('adwuma.area_coordinates', []);

        $user = $request->user();
        $savedAddresses = $user ? $user->addresses()->latest()->get() : collect();
        $isFirstBookingEligible = ! $user || $user->customerJobs()->count() === 0;

        $rebookJob = null;
        if ($user && $request->filled('rebook')) {
            $rebookJob = ServiceJob::query()
                ->whereKey($request->query('rebook'))
                ->where('customer_id', $user->id)
                ->first();
        }

        $defaultCoords = $artisan->defaultCoordinates();
        if ($rebookJob && $rebookJob->latitude !== null && $rebookJob->longitude !== null) {
            $defaultCoords = [
                'lat' => (float) $rebookJob->latitude,
                'lng' => (float) $rebookJob->longitude,
            ];
        }

        return view('bookings.create', [
            'artisan' => $artisan,
            'commonFaults' => $artisan->commonFaults(),
            'corridors' => $corridors,
            'areaCoordinates' => $areaCoordinates,
            'defaultCoords' => $defaultCoords,
            'gpsExample' => $corridorMeta[$artisan->corridor]['gps_example'] ?? 'CC-045-1234',
            'platformFeeRate' => (float) config('adwuma.platform_fee_rate', 0.10),
            'savedAddresses' => $savedAddresses,
            'rebookJob' => $rebookJob,
            'isFirstBookingEligible' => $isFirstBookingEligible,
            'preferredWindows' => ServiceJob::PREFERRED_WINDOWS,
        ]);
    }

    public function store(
        Request $request,
        ArtisanProfile $artisan,
        EscrowService $escrowService,
        PaystackService $paystackService
    ): RedirectResponse {
        abort_unless($artisan->isVerified(), 404, 'This artisan profile is not available for booking.');

        $allAreas = collect(config('adwuma.corridors', []))->flatten()->all();
        $isGuest = Auth::guest();
        $bookingMode = (string) $request->input('booking_mode', 'standard');
        $isCustomQuote = $bookingMode === 'custom_quote';

        $rules = [
            'booking_mode' => ['nullable', 'string', Rule::in(['standard', 'custom_quote'])],
            'area' => ['required', 'string', Rule::in($allAreas)],
            'ghanapost_gps' => ['required', 'string', 'max:32', 'regex:/^[A-Z]{2}-\d{3,4}-\d{4}$/i'],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'problem_description' => ['required', 'string', 'min:10', 'max:2000'],
            'quoted_amount_ghs' => [$isCustomQuote ? 'nullable' : 'required', 'nullable', 'numeric', 'min:20', 'max:50000'],
            'scheduled_for' => ['nullable', 'date'],
            'preferred_window' => ['nullable', 'string', Rule::in(ServiceJob::PREFERRED_WINDOWS)],
            'promo_code' => ['nullable', 'string', 'max:40'],
            'is_third_party_booking' => ['nullable', 'boolean'],
            'onsite_contact_name' => ['required_if:is_third_party_booking,1', 'nullable', 'string', 'max:120'],
            'onsite_contact_phone' => ['required_if:is_third_party_booking,1', 'nullable', 'string', 'max:25'],
            'voice_note' => ['nullable', 'file', 'mimes:mp3,wav,ogg,m4a,webm,aac,mpeg', 'max:5120'],
            'save_address' => ['nullable', 'boolean'],
            'address_label' => ['required_if:save_address,1', 'nullable', 'string', 'max:60'],
        ];

        if ($isGuest) {
            $rules['guest_name'] = ['required', 'string', 'max:120'];
            $rules['guest_phone'] = ['required', 'string', 'max:25'];
            $rules['guest_email'] = ['nullable', 'email', 'max:255'];
        }

        $validated = $request->validate($rules, [
            'ghanapost_gps.regex' => 'Enter a valid GhanaPostGPS address (e.g. CC-045-1234 or GA-183-8164).',
            'onsite_contact_name.required_if' => 'Enter the on-site contact name when booking for someone else.',
            'onsite_contact_phone.required_if' => 'Enter a valid Ghana phone number for the on-site contact.',
        ]);

        if ($isGuest && ! GhanaPhone::isValid((string) $validated['guest_phone'])) {
            throw ValidationException::withMessages([
                'guest_phone' => 'Please enter a valid Ghanaian phone number (e.g. 024 123 4567).',
            ]);
        }

        if ($request->boolean('is_third_party_booking') && ! GhanaPhone::isValid((string) ($validated['onsite_contact_phone'] ?? ''))) {
            throw ValidationException::withMessages([
                'onsite_contact_phone' => 'Please enter a valid Ghanaian phone number for the on-site contact.',
            ]);
        }

        $useLivePaystack = ! $isCustomQuote && $paystackService->isConfigured();
        if (! $isCustomQuote && ! $useLivePaystack && app()->environment('production')) {
            return back()
                ->withInput()
                ->with('error', 'Live Paystack payment is not configured yet. Please contact support.');
        }

        $privateDisk = (string) config('adwuma.private_files_disk', 'private');
        $voiceNotePath = null;
        if ($request->hasFile('voice_note')) {
            $voiceNotePath = Storage::disk($privateDisk)->putFile('job-voice-notes', $request->file('voice_note'));
        }

        $bookingPayload = array_merge($validated, [
            'is_third_party_booking' => $request->boolean('is_third_party_booking'),
            'voice_note_path' => $voiceNotePath,
            'preferred_window' => $validated['preferred_window'] ?? ServiceJob::PREFERRED_WINDOWS[0],
        ]);

        $autoCreatedCustomer = false;
        $temporaryPassword = null;

        try {
            [$customer, $serviceJob] = DB::transaction(function () use (
                $isGuest,
                $isCustomQuote,
                $request,
                $validated,
                $artisan,
                $bookingPayload,
                $escrowService,
                $useLivePaystack,
                &$autoCreatedCustomer,
                &$temporaryPassword
            ): array {
                if ($isGuest) {
                    $normalizedPhone = GhanaPhone::normalize((string) $validated['guest_phone']);
                    $rawEmail = trim((string) ($validated['guest_email'] ?? ''));
                    $email = $rawEmail !== ''
                        ? strtolower($rawEmail)
                        : 'guest.'.preg_replace('/\D+/', '', $normalizedPhone).'@guest.adwumacheck.local';

                    $temporaryPassword = 'ADC-'.strtoupper(Str::random(6));

                    $existingByEmail = $rawEmail !== ''
                        ? User::query()->where('email', $email)->first()
                        : null;

                    if ($existingByEmail) {
                        $customer = $existingByEmail;
                    } else {
                        $customer = User::query()->firstOrCreate(
                            ['phone' => $normalizedPhone],
                            [
                                'name' => trim((string) $validated['guest_name']),
                                'email' => $email,
                                'password' => Hash::make($temporaryPassword),
                                'role' => User::ROLE_CUSTOMER,
                                'reliability_score' => 100.00,
                            ]
                        );
                        $autoCreatedCustomer = $customer->wasRecentlyCreated;
                    }
                } else {
                    /** @var User $customer */
                    $customer = $request->user();
                }

                $serviceJob = $isCustomQuote
                    ? $escrowService->requestCustomQuote($customer, $artisan->user, $bookingPayload)
                    : $escrowService->fundAndLockEscrow(
                        $customer,
                        $artisan->user,
                        $bookingPayload,
                        $useLivePaystack
                    );

                return [$customer, $serviceJob];
            });
        } catch (EscrowException $exception) {
            if ($voiceNotePath) {
                Storage::disk($privateDisk)->delete($voiceNotePath);
            }

            return back()
                ->withInput()
                ->withErrors(['promo_code' => $exception->getMessage()])
                ->with('error', $exception->getMessage());
        }

        if ($isGuest) {
            Auth::login($customer);
            $request->session()->regenerate();
        }

        if ($request->boolean('save_address') && ! empty($validated['address_label'])) {
            CustomerAddress::query()->updateOrCreate(
                [
                    'user_id' => $customer->id,
                    'label' => trim((string) $validated['address_label']),
                ],
                [
                    'area' => $validated['area'],
                    'ghanapost_gps' => strtoupper(trim((string) $validated['ghanapost_gps'])),
                    'latitude' => isset($validated['latitude']) && $validated['latitude'] !== '' ? (float) $validated['latitude'] : null,
                    'longitude' => isset($validated['longitude']) && $validated['longitude'] !== '' ? (float) $validated['longitude'] : null,
                ]
            );
        }

        if ($autoCreatedCustomer && $temporaryPassword !== null) {
            $firstName = explode(' ', trim($customer->name))[0] ?: 'Friend';
            $welcomeSms = "Akwaaba {$firstName}! AdwumaCheck account created. Phone: {$customer->phone} Temp Pass: {$temporaryPassword}. Job {$serviceJob->job_reference}.";
            $this->dispatchSms($customer->phone, $welcomeSms, 'guest_welcome');

            if (! $customer->hasPlaceholderGuestEmail()) {
                Mail::to($customer->email)->send(new WelcomeCustomerMail($customer));
            }

            session()->flash(
                'guest_welcome_banner',
                "Welcome to AdwumaCheck Ghana, {$customer->name}! We created your account ({$customer->phone}) and sent your temporary password by SMS."
            );
        }

        if ($isCustomQuote) {
            if (! empty($artisan->user->phone)) {
                $quoteReqSms = "AdwumaCheck {$serviceJob->job_reference}: {$customer->name} asked for a custom price in {$serviceJob->area} ({$serviceJob->preferred_window}). Open My Jobs to enter your GHS quote.";
                $this->dispatchSms($artisan->user->phone, $quoteReqSms, 'quote_request');
            }

            return redirect()
                ->route('jobs.show', $serviceJob)
                ->with('success', "Custom price request {$serviceJob->job_reference} sent to {$artisan->user->name}. No money is locked yet.");
        }

        // Live Paystack Mobile Money / Card Checkout initialization when PAYSTACK_SECRET_KEY is configured
        if ($useLivePaystack) {
            try {
                $checkout = $paystackService->initializeTransaction(
                    $serviceJob,
                    $customer,
                    route('payments.paystack.callback')
                );

                return redirect()->away($checkout['authorization_url']);
            } catch (EscrowException $exception) {
                return redirect()
                    ->route('jobs.show', $serviceJob)
                    ->with('error', $exception->getMessage());
            }
        }

        // Local dev / simulated funding notifications
        $this->sendFundedBookingSms($serviceJob, $customer);

        return redirect()
            ->route('jobs.show', $serviceJob)
            ->with('success', "Booking {$serviceJob->job_reference} confirmed — your money is held safely until the work is done.");
    }

    /**
     * Handle Paystack redirect callback and idempotently verify & lock payment hold.
     */
    public function paystackCallback(
        Request $request,
        PaystackService $paystackService,
        EscrowService $escrowService
    ): RedirectResponse {
        $reference = trim((string) ($request->query('reference') ?: $request->query('trxref', '')));

        if ($reference === '') {
            return redirect()
                ->route('jobs.index')
                ->with('error', 'Missing Paystack payment reference.');
        }

        try {
            $verified = $paystackService->verifyTransaction($reference);
            $result = $escrowService->creditFromPaystackWebhook(
                $verified['reference'],
                $verified['job_reference'],
                $verified['amount_ghs']
            );
        } catch (EscrowException $exception) {
            return redirect()
                ->route('jobs.index')
                ->with('error', $exception->getMessage());
        }

        $job = ServiceJob::query()
            ->with(['customer', 'artisan'])
            ->where('job_reference', $verified['job_reference'])
            ->firstOrFail();

        if ($result['status'] === 'credited') {
            $this->sendFundedBookingSms($job, $job->customer);
        }

        return redirect()
            ->route('jobs.show', $job)
            ->with('success', "Payment confirmed for {$job->job_reference} — your money is held safely until the work is done.");
    }

    protected function sendFundedBookingSms(ServiceJob $serviceJob, User $customer): void
    {
        if ($serviceJob->is_third_party_booking && ! empty($serviceJob->onsite_contact_phone)) {
            $caretakerSms = "AdwumaCheck {$serviceJob->job_reference}: {$serviceJob->artisan->name} booked by {$customer->name} for {$serviceJob->area}. 4-Digit Gate Code: {$serviceJob->arrival_pin}.";
            $this->dispatchSms($serviceJob->onsite_contact_phone, $caretakerSms, 'third_party_arrival_pin');

            if (! empty($customer->phone)) {
                $payerSms = "AdwumaCheck {$serviceJob->job_reference}: GHS {$serviceJob->customerBaseDepositGhs()} held safely. Gate code sent to {$serviceJob->onsite_contact_name}. Keep your 4-Digit Finish Code private.";
                $this->dispatchSms($customer->phone, $payerSms, 'booking');
            }
        } elseif (! empty($customer->phone)) {
            $sms = "AdwumaCheck {$serviceJob->job_reference}: GHS {$serviceJob->customerBaseDepositGhs()} held safely. 4-Digit Gate Code: {$serviceJob->arrival_pin}. Keep your Finish Code private.";
            $this->dispatchSms($customer->phone, $sms, 'booking');
        }
    }

    protected function dispatchSms(string $phone, string $message, string $context): void
    {
        if (mb_strlen($message) >= 160) {
            $message = mb_substr($message, 0, 156).'...';
        }

        if (app()->environment('local')) {
            SendBookingNotificationJob::dispatchSync($phone, $message, $context);
        } else {
            SendBookingNotificationJob::dispatch($phone, $message, $context);
        }
    }
}
