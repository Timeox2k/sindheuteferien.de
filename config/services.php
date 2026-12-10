<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Third Party Services
    |--------------------------------------------------------------------------
    |
    | This file is for storing the credentials for third party services such
    | as Mailgun, Postmark, AWS and more. This file provides the de facto
    | location for this type of information, allowing packages to have
    | a conventional file to locate the various service credentials.
    |
    */

    'postmark' => [
        'token' => env('POSTMARK_TOKEN'),
    ],

    'ses' => [
        'key' => env('AWS_ACCESS_KEY_ID'),
        'secret' => env('AWS_SECRET_ACCESS_KEY'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
    ],

    'resend' => [
        'key' => env('RESEND_KEY'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    // Purged at every container start, see app:purge-edge-cache
    'cloudflare' => [
        'zone_id' => env('CLOUDFLARE_ZONE_ID'),
        // Secret – set only via environment (Coolify), never commit it.
        'api_token' => env('CLOUDFLARE_API_TOKEN'),
    ],

    'adsense' => [
        'client_id' => env('ADSENSE_CLIENT_ID'),
    ],

    'whatsapp' => [
        'channel_url' => env('WHATSAPP_CHANNEL_URL', 'https://whatsapp.com/channel/0029VbE38w83wtb0LaMc3G0S'),
        // Secret – set only via environment (Coolify), never commit it.
        'discord_webhook_url' => env('WHATSAPP_DISCORD_WEBHOOK_URL'),
    ],

];
