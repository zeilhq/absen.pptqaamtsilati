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

    'whatsapp' => [
        'enabled' => (bool) env('WA_ENABLED', false),
        'base_url' => env('WA_API_URL', 'https://graph.facebook.com/v21.0'),
        'token' => env('WA_API_TOKEN'),
        'sender' => env('WA_PHONE_NUMBER_ID'),
        'timeout' => (int) env('WA_TIMEOUT', 10),
        'tries' => (int) env('WA_TRIES', 3),
        'unrecorded' => [
            'enabled' => (bool) env('WA_NOTIFY_UNRECORDED', false),
            'grace_minutes' => (int) env('WA_UNRECORDED_GRACE', 15),
        ],
    ],

    'telegram' => [
        'enabled' => (bool) env('TELEGRAM_ENABLED', false),
        'bot_token' => env('TELEGRAM_BOT_TOKEN'),
        'admin_chat_id' => env('TELEGRAM_ADMIN_CHAT_ID'),
        'base_url' => env('TELEGRAM_BASE_URL', 'https://api.telegram.org'),
        'timeout' => (int) env('TELEGRAM_TIMEOUT', 10),
        'tries' => (int) env('TELEGRAM_TRIES', 3),
    ],

    'ai' => [
        'enabled' => (bool) env('AI_ENABLED', false),
        'base_url' => env('AI_BASE_URL', 'https://api.openai.com/v1'),
        'api_key' => env('AI_API_KEY'),
        'model' => env('AI_MODEL', 'gpt-4o-mini'),
        'timeout' => (int) env('AI_TIMEOUT', 30),
        'max_tool_rounds' => (int) env('AI_MAX_TOOL_ROUNDS', 6),
        'max_history' => (int) env('AI_MAX_HISTORY', 20),
    ],

    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => env('GOOGLE_REDIRECT_URI'),
    ],

];
