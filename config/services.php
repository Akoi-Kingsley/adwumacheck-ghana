<?php

return [

    'postmark' => [
        'key' => env('POSTMARK_API_KEY'),
    ],

    'resend' => [
        'key' => env('RESEND_API_KEY'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    'paystack' => [
        'public_key' => env('PAYSTACK_PUBLIC_KEY', ''),
        'secret_key' => env('PAYSTACK_SECRET_KEY', ''),
        'webhook_secret' => env('PAYSTACK_WEBHOOK_SECRET') ?: env('PAYSTACK_SECRET_KEY', ''),
        'base_url' => env('PAYSTACK_BASE_URL', 'https://api.paystack.co'),
    ],

    'sms' => [
        'driver' => env('SMS_DRIVER', 'log'),
        'arkesel' => [
            'api_key' => env('ARKESEL_API_KEY', ''),
            'sender_id' => env('ARKESEL_SENDER_ID', 'AdwumaCheck'),
            'endpoint' => 'https://sms.arkesel.com/api/v2/sms/send',
        ],
        'hubtel' => [
            'client_id' => env('HUBTEL_CLIENT_ID', ''),
            'client_secret' => env('HUBTEL_CLIENT_SECRET', ''),
            'sender_id' => env('HUBTEL_SENDER_ID', 'AdwumaCheck'),
            'endpoint' => 'https://smsc.hubtel.com/v1/messages/send',
        ],
    ],

];
