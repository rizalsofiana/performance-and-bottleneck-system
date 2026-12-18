<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Resend, Postmark, AWS, and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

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

    'n8n' => [
        // URL webhook n8n untuk fitur Voice Command. Gunakan Test Webhook URL
        // (/webhook-test/...) hanya saat workflow dibuka & "Listen for test
        // event" ditekan di editor n8n. Untuk pemakaian normal, Activate
        // workflow-nya lalu pindah ke Production URL (/webhook/...).
        'voice_webhook_url' => env('N8N_VOICE_WEBHOOK_URL'),

        // URL webhook opsional n8n untuk mengirim notifikasi Telegram saat
        // HR/HoD atau Direktur melakukan Reassign PIC di Pusat Mitigasi.
        'reassign_webhook_url' => env('N8N_REASSIGN_WEBHOOK_URL'),
    ],

];
