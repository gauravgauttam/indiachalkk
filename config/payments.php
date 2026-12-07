<?php

/*
| Online payments. Keys live in .env only — never in the database or the admin.
| Leave a gateway's keys empty and it simply isn't offered on payment pages.
*/
return [
    'currencies' => ['USD', 'EUR', 'GBP', 'AUD', 'CAD', 'SGD', 'INR'],

    'default_currency' => env('PAYMENTS_DEFAULT_CURRENCY', 'USD'),

    // Days a payment link stays open before it needs re-issuing.
    'link_days' => (int) env('PAYMENTS_LINK_DAYS', 14),

    // Where payment notifications go (falls back to the leads inbox).
    'notify_email' => env('PAYMENTS_NOTIFY_EMAIL', env('LEADS_NOTIFY_EMAIL', 'contact@indiachalk.com')),

    'razorpay' => [
        'key_id' => env('RAZORPAY_KEY_ID'),
        'key_secret' => env('RAZORPAY_KEY_SECRET'),
        'webhook_secret' => env('RAZORPAY_WEBHOOK_SECRET'),
        'api' => env('RAZORPAY_API', 'https://api.razorpay.com/v1'),
        // Foreign-currency cards need "International payments" switched on in the Razorpay dashboard.
        'currencies' => ['INR', 'USD', 'EUR', 'GBP', 'AUD', 'CAD', 'SGD'],
    ],

    'paypal' => [
        'client_id' => env('PAYPAL_CLIENT_ID'),
        'client_secret' => env('PAYPAL_CLIENT_SECRET'),
        'webhook_id' => env('PAYPAL_WEBHOOK_ID'),
        'mode' => env('PAYPAL_MODE', 'sandbox'), // sandbox | live
        'api' => env('PAYPAL_API') ?: (env('PAYPAL_MODE', 'sandbox') === 'live' ? 'https://api-m.paypal.com' : 'https://api-m.sandbox.paypal.com'),
        // PayPal cannot take INR from cards abroad, so INR links are Razorpay-only.
        'currencies' => ['USD', 'EUR', 'GBP', 'AUD', 'CAD', 'SGD'],
    ],
];
