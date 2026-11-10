<?php

declare(strict_types=1);

/*
 * Scotland Tours platform configuration. Business rules that staff change live in
 * Settings (database); this file holds deployment-level values and secrets.
 */
return [
    'website_url' => env('WEBSITE_URL', env('APP_URL')),

    // Where review requests send customers, e.g. your Google review link. Defaults to the website.
    'review_url' => env('REVIEW_URL'),

    'booking_prefix' => env('BOOKING_REFERENCE_PREFIX', 'ST'),

    'maps' => [
        'google_api_key' => env('GOOGLE_MAPS_API_KEY'),
    ],

    // Operations centre: drivers' last known position and status, kept in Redis (the cache
    // store below) rather than the database, and pushed live to the map over Reverb.
    // Chats and support tickets (app/Domain/Helpdesk).
    'helpdesk' => [
        // Customer and driver can message each other from when the driver accepts the job
        // until this many hours after drop-off. The office can read and reply at any time.
        'trip_chat_hours_after_completion' => (int) env('TRIP_CHAT_HOURS_AFTER', 6),
        // An unread chat message is followed by a text after this many minutes (0 = never).
        'unread_sms_after_minutes' => (int) env('CHAT_UNREAD_SMS_AFTER', 10),
        'message_max_length' => 2000,
    ],

    'operations' => [
        'presence_store' => env('PRESENCE_CACHE_STORE'), // null = the default cache store
        'stale_after_seconds' => (int) env('PRESENCE_STALE_AFTER', 180),
        // What the admin browser connects to (through nginx). Empty host = the admin site's own host.
        'ws_host' => env('REVERB_CLIENT_HOST'),
        'ws_port' => env('REVERB_CLIENT_PORT'),
    ],

    'payments' => [
        // stripe | fake (fake is refused in production)
        'gateway' => env('PAYMENT_GATEWAY', 'fake'),
        'stripe_key' => env('STRIPE_KEY'), // publishable key, used by Stripe.js on the website
        'stripe_secret' => env('STRIPE_SECRET'),
        'stripe_webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
        'success_url' => env('PAYMENT_SUCCESS_URL', env('WEBSITE_URL', env('APP_URL')).'/booking-confirmed'),
    ],

    'api' => [
        // Origins allowed to call the public API from a browser (the website).
        'allowed_origins' => array_filter(explode(',', (string) env('API_ALLOWED_ORIGINS', ''))),
        'quote_rate_limit_per_minute' => (int) env('API_QUOTE_RATE_LIMIT', 30),
    ],
];
