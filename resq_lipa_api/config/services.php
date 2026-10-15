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

    'gemini' => [
        'enabled' => env('GEMINI_FALLBACK_ENABLED', false),
        'api_key' => env('GEMINI_API_KEY'),
        'model' => env('GEMINI_MODEL', 'gemini-3.6-flash'),
        // Tried in order when the main model is busy or fails (comma-separated).
        'backup_models' => array_filter(array_map('trim', explode(',', (string) env('GEMINI_BACKUP_MODELS', 'gemini-3.5-flash,gemini-3.1-flash-lite,gemini-2.5-flash')))),
        // Wait before retrying a busy (503/429) model once.
        'retry_delay_ms' => (int) env('GEMINI_RETRY_DELAY_MS', 1000),
        'timeout' => env('GEMINI_TIMEOUT', 30),
    ],

    // Read through config() rather than env() so these keep working after
    // `php artisan config:cache` on the server (env() returns null then).
    'nlp' => [
        'python_path' => env('NLP_PYTHON_PATH'),
        'home' => env('NLP_HOME'),
        // Below this model confidence, Gemini re-checks the report (75%: the usual passing mark).
        'gemini_fallback_threshold' => (float) env('NLP_GEMINI_FALLBACK_THRESHOLD', 0.75),
    ],

    // Transition switch: while true, app requests without a sign-in token are
    // still accepted using the `user_id` they send (app 1.3.0+4 and older).
    // Turn off once every phone runs a build that signs in with tokens.
    'api' => [
        'allow_legacy_user_id' => (bool) env('API_ALLOW_LEGACY_USER_ID', true),
    ],

    'firebase' => [
        'credentials' => env('FIREBASE_CREDENTIALS'),
        'project_id' => env('FIREBASE_PROJECT_ID'),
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

];
