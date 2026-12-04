<?php declare(strict_types=1);

// Copy the settings into the application's simple-site configuration.
// Paths and origins are trusted deployment configuration, never request Host values.
return [
    'sites' => [
        'publication' => [
            'name' => 'Example Publication',
            'prefix' => '/journal',
            'canonical_url' => 'https://example.com',
            'pages' => base_path('app/resources/views/pages'),
            'view_namespace' => 'publication',
            'view_prefix' => 'pages',
            'page_providers' => [], // Registered PageProvider class names for finite public URLs.
            'locales' => ['en', 'fr', 'ar'],
            'locale' => 'en',
            'fallback_locale' => 'en',
            'fragment_cache' => [
                'enabled' => true, // Explicit opt-in; persistent reuse requires an active release.
                'max_ttl_seconds' => 86400,
                'storage_budget_bytes' => 67108864,
                'lock_wait_ms' => 50,
                'disabled_fragments' => ['publication.preview'],
                // Explicit, anonymous GET routes safe to request after activation.
                'warm_paths' => ['/journal', '/journal/about'],
            ],
            // Set WEBKERNEL_DISABLE_FRAGMENTS=1 to bypass every public fragment.
            // Without a deployment receipt rendering is dynamic by default.
        ],
    ],
];
