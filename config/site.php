<?php declare(strict_types=1);

use App\Studio\Presentation\DependableUiTheme;
use DependableUI\Webkernel\Commands\CompileThemesCommand;

$studioComponentDirectories = array_merge(
    glob(base_path('app/resources/components-site/*'), GLOB_ONLYDIR) ?: [],
    glob(base_path('app/resources/components/*'), GLOB_ONLYDIR) ?: [],
    [base_path('app/resources/components-site'), base_path('app/resources/components')],
);

return [
    'boot' => [
        'dependable-ui-platform-colors' => [DependableUiTheme::class, 'registerPlatformColors'],
    ],
    'routes' => [
        'app/routes.php',
    ],
    'views' => [
        'studio' => ['app/resources/views'],
    ],
    'components' => [
        'studio' => $studioComponentDirectories,
    ],
    'public_assets' => [
        'numerimondes/website' => [
            'app/resources/css',
            'app/resources/js',
            'app/resources/assets',
            'app/resources/components',
            'app/resources/components-site',
        ],
    ],
    'asset_builds' => [
        'webkernel/platform' => [
            'source' => '../webkernel/packages/platform',
            'outputs' => [
                'dist/theme.css' => 'app/resources/assets/webkernel/platform/theme.css',
            ],
        ],
    ],
    'asset_builders' => [
        [CompileThemesCommand::class, 'compile'],
    ],
];
