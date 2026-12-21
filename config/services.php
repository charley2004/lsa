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

    // Prime Axis Operator worker, reached through /api/ops-relay/* (see OpsRelayController).
    'ops_worker' => [
        'url' => env('OPS_WORKER_URL', 'https://prime-axis-operator.charlesorukpe42.workers.dev'),
    ],

    // Shared secret the Python algorithm's sync_to_website.py sends as the
    // X-Sync-Key header when pushing/updating predictions. See
    // app/Http/Middleware/VerifySyncKey.php.
    'sync_shared_secret' => env('SYNC_SHARED_SECRET'),

];
