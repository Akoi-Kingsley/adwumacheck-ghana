<?php

namespace App\Services;

use App\Exceptions\EscrowException;
use App\Models\ServiceJob;
use App\Models\User;
use App\Models\WorkerPayout;
use App\Support\GhanaPhone;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use InvalidArgumentException;

class PaystackService
{
    /**
     * Paystack Ghana Mobile Money bank codes.
     */
    public const MOMO_BANK_CODES = [
        'mtn_momo' => 'MTN',
        'telecel_cash' => 'VOD',
        'at_money' => 'ATL',
    ];

    public function isConfigured(): bool
    {
        return trim((string) config('services.paystack.secret_key', '')) !== '';
    }

    /**
     * Initialize a Paystack Mobile Money / Card transaction for a booking.
     *
     * @return array{authorization_url: string, reference: string, access_code: string|null}
     */
    public function initializeTransaction(ServiceJob $job, User $customer, string $callbackUrl): array
    {
        $secretKey = trim((string) config('services.paystack.secret_key', ''));
        $baseUrl = rtrim((string) config('services.paystack.base_url', 'https://api.paystack.co'), '/');

        if ($secretKey === '') {
            throw new EscrowException('Paystack secret key is not configured.');
        }

        $reference = 'PSK-'.$job->job_reference.'-'.strtoupper(Str::random(6));
        $amountPesewas = (int) round(((float) $job->customerBaseDepositGhs()) * 100);
        $email = $customer->hasPlaceholderGuestEmail() || empty($customer->email)
            ? 'payments+'.strtolower($job->job_reference).'@adwumacheck.gh'
            : $customer->email;

        $response = Http::timeout(15)
            ->withToken($secretKey)
            ->acceptJson()
            ->post($baseUrl.'/transaction/initialize', [
                'email' => $email,
                'amount' => $amountPesewas,
                'currency' => 'GHS',
                'reference' => $reference,
                'callback_url' => $callbackUrl,
                'channels' => ['mobile_money', 'card'],
                'metadata' => [
                    'job_reference' => $job->job_reference,
                    'service_job_id' => $job->id,
                    'customer_phone' => $customer->phone,
                    'trade' => $job->trade,
                ],
            ]);

        if (! $response->successful() || ! $response->json('status')) {
            $message = (string) ($response->json('message') ?? 'Unable to initialize Paystack checkout.');
            throw new EscrowException('Paystack checkout error: '.$message);
        }

        $authUrl = (string) $response->json('data.authorization_url', '');
        if ($authUrl === '') {
            throw new EscrowException('Paystack did not return a checkout URL.');
        }

        return [
            'authorization_url' => $authUrl,
            'reference' => (string) ($response->json('data.reference') ?: $reference),
            'access_code' => $response->json('data.access_code'),
        ];
    }

    /**
     * Verify a completed Paystack transaction reference with Paystack API.
     *
     * @return array{reference: string, amount_ghs: float, job_reference: string}
     */
    public function verifyTransaction(string $reference): array
    {
        $secretKey = trim((string) config('services.paystack.secret_key', ''));
        $baseUrl = rtrim((string) config('services.paystack.base_url', 'https://api.paystack.co'), '/');

        if ($secretKey === '') {
            throw new EscrowException('Paystack secret key is not configured.');
        }

        $cleanRef = trim($reference);
        $response = Http::timeout(15)
            ->withToken($secretKey)
            ->acceptJson()
            ->get($baseUrl.'/transaction/verify/'.urlencode($cleanRef));

        if (! $response->successful() || ! $response->json('status')) {
            throw new EscrowException('Could not verify Paystack payment reference.');
        }

        $txStatus = (string) $response->json('data.status', '');
        if ($txStatus !== 'success') {
            throw new EscrowException("Payment is not successful yet (status: {$txStatus}).");
        }

        $amountPesewas = (float) $response->json('data.amount', 0);
        $jobReference = trim((string) $response->json('data.metadata.job_reference', ''));

        if ($jobReference === '' || $amountPesewas <= 0) {
            throw new EscrowException('Paystack verification response is missing job reference or amount.');
        }

        return [
            'reference' => (string) ($response->json('data.reference') ?: $cleanRef),
            'amount_ghs' => round($amountPesewas / 100, 2),
            'job_reference' => $jobReference,
        ];
    }

    /**
     * Disburse an artisan's net workmanship payout to their Ghanaian MoMo wallet
     * (MTN, VOD / Telecel Cash, ATL / ATMoney) via Paystack Transfers API, or
     * simulate cleanly in local/testing environments when PAYSTACK_SECRET_KEY is unset.
     *
     * @return array{mode: string, reference: string, recipient_code: string|null, bank_code: string|null}
     */
    public function disburseToArtisanMomo(WorkerPayout $payout, ?string $manualReference = null): array
    {
        $payout->loadMissing(['artisan.artisanProfile', 'serviceJob']);

        $provider = $payout->momo_provider ?: $payout->artisan?->artisanProfile?->momo_provider;
        $momoNumber = $payout->momo_number ?: $payout->artisan?->artisanProfile?->momo_number;
        $accountName = $payout->momo_account_name ?: $payout->artisan?->artisanProfile?->momo_account_name ?: $payout->artisan?->name;
        $bankCode = $provider ? (self::MOMO_BANK_CODES[$provider] ?? null) : null;

        $cleanManualRef = trim((string) $manualReference);
        $transferReference = $cleanManualRef !== ''
            ? strtoupper($cleanManualRef)
            : 'MOMO-'.($payout->serviceJob?->job_reference ?? 'JOB'.$payout->service_job_id).'-'.strtoupper(Str::random(4));

        // Clean local / testing simulation when PAYSTACK_SECRET_KEY is not configured
        if (! $this->isConfigured()) {
            if (app()->environment('production')) {
                throw new EscrowException('PAYSTACK_SECRET_KEY must be configured to disburse live MoMo payouts in production.');
            }

            Log::info('[AdwumaCheck MoMo Payout] Simulated local disbursement.', [
                'worker_payout_id' => $payout->id,
                'job_reference' => $payout->serviceJob?->job_reference,
                'bank_code' => $bankCode,
                'momo_number' => $momoNumber,
                'amount_ghs' => (float) $payout->amount_ghs,
                'reference' => $transferReference,
            ]);

            return [
                'mode' => 'simulated',
                'reference' => $transferReference,
                'recipient_code' => null,
                'bank_code' => $bankCode,
            ];
        }

        if ($bankCode === null || empty($momoNumber) || empty($accountName)) {
            throw new EscrowException('Artisan must configure a valid MTN MoMo, Telecel Cash, or ATMoney wallet before live payout disbursement.');
        }

        $localTenDigitNumber = $this->toLocalGhanaNumber($momoNumber);
        $secretKey = trim((string) config('services.paystack.secret_key', ''));
        $baseUrl = rtrim((string) config('services.paystack.base_url', 'https://api.paystack.co'), '/');

        // 1. Create Paystack Mobile Money Transfer Recipient
        $recipientResponse = Http::timeout(15)
            ->withToken($secretKey)
            ->acceptJson()
            ->post($baseUrl.'/transferrecipient', [
                'type' => 'mobile_money',
                'name' => $accountName,
                'account_number' => $localTenDigitNumber,
                'bank_code' => $bankCode,
                'currency' => 'GHS',
            ]);

        if (! $recipientResponse->successful() || ! $recipientResponse->json('status')) {
            $message = (string) ($recipientResponse->json('message') ?? 'Unable to create Paystack MoMo recipient.');
            throw new EscrowException('Paystack recipient error: '.$message);
        }

        $recipientCode = (string) $recipientResponse->json('data.recipient_code', '');
        if ($recipientCode === '') {
            throw new EscrowException('Paystack did not return a transfer recipient code.');
        }

        // 2. Initiate Paystack MoMo Transfer
        $amountPesewas = (int) round(((float) $payout->amount_ghs) * 100);
        $transferResponse = Http::timeout(15)
            ->withToken($secretKey)
            ->acceptJson()
            ->post($baseUrl.'/transfer', [
                'source' => 'balance',
                'amount' => $amountPesewas,
                'recipient' => $recipientCode,
                'currency' => 'GHS',
                'reference' => strtolower($transferReference),
                'reason' => 'AdwumaCheck Ghana Payout ('.($payout->serviceJob?->job_reference ?? $payout->id).')',
            ]);

        if (! $transferResponse->successful() || ! $transferResponse->json('status')) {
            $message = (string) ($transferResponse->json('message') ?? 'Unable to initiate Paystack MoMo transfer.');
            throw new EscrowException('Paystack transfer error: '.$message);
        }

        $finalRef = (string) ($transferResponse->json('data.transfer_code')
            ?: $transferResponse->json('data.reference')
            ?: $transferReference);

        Log::info('[AdwumaCheck MoMo Payout] Live Paystack MoMo transfer initiated.', [
            'worker_payout_id' => $payout->id,
            'bank_code' => $bankCode,
            'recipient_code' => $recipientCode,
            'reference' => $finalRef,
            'amount_ghs' => (float) $payout->amount_ghs,
        ]);

        return [
            'mode' => 'paystack',
            'reference' => $finalRef,
            'recipient_code' => $recipientCode,
            'bank_code' => $bankCode,
        ];
    }

    protected function toLocalGhanaNumber(string $phone): string
    {
        try {
            $normalized = GhanaPhone::normalize($phone); // +233XXXXXXXXX

            return '0'.substr($normalized, 4);
        } catch (InvalidArgumentException) {
            return preg_replace('/\D+/', '', $phone) ?? $phone;
        }
    }
}
