<?php

namespace App\Http\Controllers;

use App\Exceptions\EscrowException;
use App\Services\EscrowService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class PaystackWebhookController extends Controller
{
    public const REPLAY_TOLERANCE_SECONDS = 300;

    public function handle(Request $request, EscrowService $escrowService): JsonResponse
    {
        $rawBody = $request->getContent();

        if (! $this->hasValidSignature($request, $rawBody)) {
            Log::warning('[Paystack Webhook] Rejected request due to invalid or expired signature.');

            return response()->json(['message' => 'Invalid or expired Paystack signature.'], 401);
        }

        /** @var array<string, mixed>|null $payload */
        $payload = json_decode($rawBody, true);

        if (! is_array($payload)) {
            return response()->json(['message' => 'Invalid JSON payload.'], 400);
        }

        $event = (string) ($payload['event'] ?? '');

        if ($event !== 'charge.success') {
            return response()->json(['status' => 'ignored', 'event' => $event], 200);
        }

        $data = is_array($payload['data'] ?? null) ? $payload['data'] : [];
        $gatewayReference = trim((string) ($data['reference'] ?? ''));
        $metadata = is_array($data['metadata'] ?? null) ? $data['metadata'] : [];
        $jobReference = trim((string) ($metadata['job_reference'] ?? ''));
        $amountPesewas = (float) ($data['amount'] ?? 0);
        $amountGhs = round($amountPesewas / 100, 2);

        if ($gatewayReference === '' || $jobReference === '' || $amountGhs <= 0) {
            return response()->json(['message' => 'Incomplete charge.success payload.'], 422);
        }

        try {
            $result = $escrowService->creditFromPaystackWebhook($gatewayReference, $jobReference, $amountGhs);
        } catch (EscrowException $exception) {
            return response()->json(['message' => $exception->getMessage()], 404);
        }

        Log::info('[Paystack Webhook] Processed charge.success', [
            'status' => $result['status'],
            'gateway_reference' => $gatewayReference,
            'job_reference' => $jobReference,
            'amount_ghs' => $amountGhs,
        ]);

        return response()->json([
            'status' => $result['status'],
            'gateway_reference' => $gatewayReference,
            'transaction_id' => $result['transaction']->id,
        ], 200);
    }

    /**
     * Verify modern Paystack-Signature (t=<unix>,v1=<hex_hmac_sha512>) with 300s replay
     * protection using PAYSTACK_WEBHOOK_SECRET, or fall back to legacy X-Paystack-Signature
     * using PAYSTACK_SECRET_KEY.
     */
    protected function hasValidSignature(Request $request, string $rawBody): bool
    {
        $modernHeader = trim((string) $request->header('Paystack-Signature', ''));

        if ($modernHeader !== '') {
            return $this->verifyModernSignature($modernHeader, $rawBody);
        }

        $legacyHeader = trim((string) $request->header('X-Paystack-Signature', ''));

        if ($legacyHeader !== '') {
            $legacySecret = trim((string) (config('services.paystack.secret_key') ?: config('services.paystack.webhook_secret', '')));
            if ($legacySecret === '') {
                return false;
            }

            $expectedLegacy = hash_hmac('sha512', $rawBody, $legacySecret);

            return hash_equals($expectedLegacy, $legacyHeader);
        }

        return false;
    }

    protected function verifyModernSignature(string $header, string $rawBody): bool
    {
        $webhookSecret = trim((string) (config('services.paystack.webhook_secret') ?: config('services.paystack.secret_key', '')));
        if ($webhookSecret === '') {
            return false;
        }

        $parts = [];
        foreach (explode(',', $header) as $segment) {
            $pair = explode('=', trim($segment), 2);
            if (count($pair) === 2) {
                $parts[trim($pair[0])] = trim($pair[1]);
            }
        }

        $timestamp = $parts['t'] ?? '';
        $signatureV1 = $parts['v1'] ?? '';

        if (! ctype_digit($timestamp) || $signatureV1 === '') {
            return false;
        }

        $unixTimestamp = (int) $timestamp;
        if (abs(time() - $unixTimestamp) > self::REPLAY_TOLERANCE_SECONDS) {
            return false;
        }

        $signedPayload = "{$unixTimestamp}.{$rawBody}";
        $expectedSignature = hash_hmac('sha512', $signedPayload, $webhookSecret);

        return hash_equals($expectedSignature, strtolower($signatureV1));
    }
}
