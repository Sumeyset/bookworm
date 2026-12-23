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

    // Bookworm Pro payments (see App\Support\Pro). Keys only in .env.
    // Paddle: a "merchant of record" that also handles VAT/sales tax, and pays out to Azerbaijan and most countries.
    // "Continue with Google" (console.cloud.google.com → APIs & Services → Credentials → OAuth client ID).
    'google' => [
        'client_id' => env('GOOGLE_CLIENT_ID'),
        'client_secret' => env('GOOGLE_CLIENT_SECRET'),
        'redirect' => rtrim(env('APP_URL', 'http://localhost'), '/') . '/auth/google/callback',
    ],

    'paddle' => [
        'environment' => env('PADDLE_ENV', 'sandbox'), // "sandbox" for testing, "production" when live
        'api_key' => env('PADDLE_API_KEY'),
        'client_token' => env('PADDLE_CLIENT_TOKEN'),
        'webhook_secret' => env('PADDLE_WEBHOOK_SECRET'),
        'price_monthly' => env('PADDLE_PRICE_MONTHLY'),
        'price_yearly' => env('PADDLE_PRICE_YEARLY'),

        // One-time prices (optional). Each one only shows up once its Paddle price ID is set.
        // key => [Paddle price ID, acorns, label]
        'acorn_packs' => [
            'handful' => [env('PADDLE_PRICE_ACORNS_SMALL'), 500, env('ACORNS_SMALL_LABEL', '$0.99')],
            'basket' => [env('PADDLE_PRICE_ACORNS_MEDIUM'), 1500, env('ACORNS_MEDIUM_LABEL', '$2.49')],
            'sack' => [env('PADDLE_PRICE_ACORNS_LARGE'), 4000, env('ACORNS_LARGE_LABEL', '$4.99')],
        ],
        // Pro as a gift: key => [Paddle price ID, months, label]
        'gifts' => [
            'month' => [env('PADDLE_PRICE_GIFT_MONTH'), 1, env('GIFT_MONTH_LABEL', '$2.99')],
            'year' => [env('PADDLE_PRICE_GIFT_YEAR'), 12, env('GIFT_YEAR_LABEL', '$19.99')],
        ],
    ],

    // What the Pro page shows for each plan (set these to match your Paddle/Stripe prices).
    'pro_prices' => [
        'monthly' => env('PRO_PRICE_MONTHLY_LABEL', '$2.99 a month'),
        'yearly' => env('PRO_PRICE_YEARLY_LABEL', '$19.99 a year'),
        'trial_days' => (int) env('PRO_TRIAL_DAYS', 7),
    ],

    'stripe' => [
        'secret' => env('STRIPE_SECRET'),
        'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
        'price_monthly' => env('STRIPE_PRICE_MONTHLY'),
        'price_yearly' => env('STRIPE_PRICE_YEARLY'),
    ],

    'slack' => [
        'notifications' => [
            'bot_user_oauth_token' => env('SLACK_BOT_USER_OAUTH_TOKEN'),
            'channel' => env('SLACK_BOT_USER_DEFAULT_CHANNEL'),
        ],
    ],

    // Error and health alerts (App\Support\Alerts). Empty email = every admin gets them.
    'alerts' => [
        'email' => env('ALERT_EMAIL'),
        'webhook' => env('ALERT_WEBHOOK_URL'),
        'always' => env('ALERTS_OUTSIDE_PRODUCTION', false),
    ],

    // Running on GitHub Codespaces (development only): the public address of the app.
    'codespaces' => [
        'name' => env('CODESPACE_NAME'),
        'domain' => env('GITHUB_CODESPACES_PORT_FORWARDING_DOMAIN'),
    ],

];
