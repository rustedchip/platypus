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

    'telegram' => [
        'bot_token' => env('TELEGRAM_BOT_TOKEN'),
        'webhook_secret' => env('TELEGRAM_WEBHOOK_SECRET'),
        'ticket_mode' => env('TELEGRAM_TICKET_MODE', 'per_message'),
        'auto_reply' => env('TELEGRAM_AUTO_REPLY', true),
        'auto_reply_message' => env('TELEGRAM_AUTO_REPLY_MESSAGE', "We got your message ✅ We'll get back to you soon. — Thinkervolt"),
        'auth_required' => env('TELEGRAM_AUTH_REQUIRED', false),
        'unauthorized_reply_message' => env('TELEGRAM_UNAUTHORIZED_REPLY_MESSAGE', "Your chat is not authorized yet. Please wait for approval. — Thinkervolt"),
        'fixed_reply_enabled' => env('TELEGRAM_FIXED_REPLY_ENABLED', true),
        'fixed_reply_message' => env('TELEGRAM_FIXED_REPLY_MESSAGE', "It has been fixed. ✅"),
    ],

];
