<?php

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
