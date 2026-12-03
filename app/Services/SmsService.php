<?php

namespace App\Services;

use App\Support\GhanaPhone;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
use RuntimeException;

class SmsService
{
    /**
     * Deliver an SMS to a normalized 233... Ghanaian phone number via Arkesel or Hubtel,
     * falling back cleanly to laravel.log when SMS_DRIVER=log or testing locally without keys.
     */
    public function send(string $phone, string $message, string $context = 'booking'): void
    {
        $recipient233 = $this->formatForGateway($phone);
        $driver = strtolower((string) config('services.sms.driver', 'log'));

        if ($driver === 'arkesel') {
            $this->sendViaArkesel($recipient233, $message, $context);

            return;
        }

        if ($driver === 'hubtel') {
            $this->sendViaHubtel($recipient233, $message, $context);

            return;
        }

        Log::info('[AdwumaCheck SMS]', [
            'driver' => 'log',
            'context' => $context,
            'to' => $recipient233,
            'length' => mb_strlen($message),
            'message' => $message,
        ]);
    }

    /**
     * Normalize Ghanaian phone number to 233XXXXXXXXX format expected by Arkesel / Hubtel.
     */
    public function formatForGateway(string $phone): string
    {
        try {
            return ltrim(GhanaPhone::normalize($phone), '+');
        } catch (InvalidArgumentException) {
            return preg_replace('/\D+/', '', $phone) ?? $phone;
        }
    }

    protected function sendViaArkesel(string $recipient233, string $message, string $context): void
    {
        $apiKey = trim((string) config('services.sms.arkesel.api_key', ''));
        $senderId = (string) config('services.sms.arkesel.sender_id', 'AdwumaCheck');
        $endpoint = (string) config('services.sms.arkesel.endpoint', 'https://sms.arkesel.com/api/v2/sms/send');

        if ($apiKey === '') {
            Log::info('[AdwumaCheck SMS] Arkesel API key not set; logged locally.', [
                'context' => $context,
                'to' => $recipient233,
                'message' => $message,
            ]);

            return;
        }

        $response = Http::timeout(10)
            ->acceptJson()
            ->withHeaders(['api-key' => $apiKey])
            ->post($endpoint, [
                'sender' => $senderId,
                'message' => $message,
                'recipients' => [$recipient233],
            ]);

        if (! $response->successful()) {
            throw new RuntimeException('Arkesel SMS delivery failed with HTTP '.$response->status());
        }
    }

    protected function sendViaHubtel(string $recipient233, string $message, string $context): void
    {
        $clientId = trim((string) config('services.sms.hubtel.client_id', ''));
        $clientSecret = trim((string) config('services.sms.hubtel.client_secret', ''));
        $senderId = (string) config('services.sms.hubtel.sender_id', 'AdwumaCheck');
        $endpoint = (string) config('services.sms.hubtel.endpoint', 'https://smsc.hubtel.com/v1/messages/send');

        if ($clientId === '' || $clientSecret === '') {
            Log::info('[AdwumaCheck SMS] Hubtel credentials not set; logged locally.', [
                'context' => $context,
                'to' => $recipient233,
                'message' => $message,
            ]);

            return;
        }

        $response = Http::timeout(10)
            ->acceptJson()
            ->withBasicAuth($clientId, $clientSecret)
            ->post($endpoint, [
                'From' => $senderId,
                'To' => $recipient233,
                'Content' => $message,
            ]);

        if (! $response->successful()) {
            throw new RuntimeException('Hubtel SMS delivery failed with HTTP '.$response->status());
        }
    }
}
