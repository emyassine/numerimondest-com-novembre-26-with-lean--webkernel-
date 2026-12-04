<?php declare(strict_types=1);

return [
    /* Set false to allow pinch zoom on mobile. */
    'prevent_mobile_zoom' => false,
    /* Set false to let WebKernel/Filament and the browser follow system dark mode. */
    'force_light_mode' => true,

    /* Platform view components (tabs, badges, buttons, etc.) need the compiled Webkernel theme outside panel routes. */
    'webkernel_platform_theme' => true,

    /* Explicit deterministic list avoids rediscovering site assets for each request. */
    'stylesheets' => [
        'app/resources/css/studio/base.css',
        'app/resources/css/studio/pages.css',
        'app/resources/css/studio/text-styles.css',
    ],
    'themes' => [
        'sources' => [
            'app/resources/css/nm-studio.css',
        ],
        'css_output' => 'app/resources/css/dependable-ui.themes.css',
        'javascript_output' => 'app/resources/js/dependable-ui.themes.js',
    ],
];
