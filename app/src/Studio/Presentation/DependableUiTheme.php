<?php declare(strict_types=1);

namespace App\Studio\Presentation;

use Webkernel\Platform\Support\Colors\Color;
use Webkernel\Platform\Support\Facades\PlatformColor;

final class DependableUiTheme
{
    /**
     * Keep Webkernel's Filament-compatible contrast calculation aligned with
     * the primary palette declared by the Dependable UI nm-studio theme.
     */
    public static function registerPlatformColors(): void
    {
        PlatformColor::register([
            'primary' => Color::Blue,
        ]);
    }
}
