<?php

return [
    'leads_notify_email' => env('LEADS_NOTIFY_EMAIL', 'contact@indiachalk.com'),
    'legacy_wp_url' => env('LEGACY_WP_URL', 'https://indiachalk.com'),

    // Automatic internal linking inside blog posts (first mention of a destination,
    // experience or journey becomes a link). Keeps linking helpful, not spammy.
    'auto_links' => [
        'enabled' => true,
        'max_per_post' => 6,
    ],

    // Paths a blog post slug can never take, because real routes live there.
    'reserved_slugs' => [
        'admin', 'journeys', 'experiences', 'destinations', 'journal', 'plan-your-trip',
        'enquire', 'leads', 'pay', 'webhooks', 'sitemap.xml', 'robots.txt', 'llms.txt', 'feed', 'storage', 'up',
    ],
    // Send a Content-Security-Policy header (see App\Http\Middleware\SecurityHeaders).
    // Set CSP_ENABLED=false only to debug a third-party script that is being blocked.
    'csp' => env('CSP_ENABLED', true),
];
