<?php declare(strict_types=1);

namespace App\Studio\Presentation;

use Webkernel\Platform\Support\Colors\Color;
use Webkernel\Platform\Support\Facades\PlatformColor;
use RuntimeException;

final class DependableUiTheme
{
    /**
     * Keep Webkernel's Filament-compatible contrast calculation aligned with
     * the primary palette declared by the Dependable UI nm-studio theme.
     */
    public static function registerPlatformColors(): void
    {
        PlatformColor::register(static fn (): array => [
            'primary' => self::primaryPalette(),
        ]);
    }

    /** @return array<int, string> */
    private static function primaryPalette(): array
    {
        $sources = config('dependable-ui.themes.sources', []);
        foreach (is_array($sources) ? $sources : [] as $source) {
            if (! is_string($source)) {
                continue;
            }

            $path = base_path(ltrim($source, '/'));
            $stylesheet = is_file($path) ? file_get_contents($path) : false;
            if (! is_string($stylesheet)
                || preg_match('/@srs-theme\s+nm-studio\s*\{([^{}]*)\}/is', $stylesheet, $theme) !== 1) {
                continue;
            }

            $body = $theme[1];
            preg_match('/^\s*primary\s*:\s*([^;]+)\s*;/im', $body, $primary);
            $name = strtolower(trim($primary[1] ?? ''));
            $palettes = Color::all();

            if (isset($palettes[$name])) {
                $palette = $palettes[$name];
            } elseif (in_array($name, ['white', 'black'], true) || str_starts_with($name, '#') || str_starts_with($name, 'oklch(') || str_starts_with($name, 'rgb(')) {
                $palette = Color::fromCssColor($name);
            } else {
                throw new RuntimeException('Dependable UI nm-studio theme must declare a supported primary palette.');
            }

            preg_match_all('/^\s*--primary-(50|100|200|300|400|500|600|700|800|900|950)\s*:\s*([^;]+)\s*;/im', $body, $overrides, PREG_SET_ORDER);
            foreach ($overrides as $override) {
                $shade = (int) $override[1];
                $value = trim($override[2]);

                if (preg_match('/^var\(--([a-z][a-z0-9-]*)-(50|100|200|300|400|500|600|700|800|900|950)\)$/i', $value, $reference) === 1) {
                    $paletteName = strtolower($reference[1]);
                    $paletteShade = (int) $reference[2];
                    if (isset($palettes[$paletteName][$paletteShade])) {
                        $palette[$shade] = $palettes[$paletteName][$paletteShade];
                    }

                    continue;
                }

                if (in_array(strtolower($value), ['white', 'black'], true)) {
                    $value = strtolower($value) === 'white' ? '#ffffff' : '#000000';
                }
                $palette[$shade] = Color::convertToOklch($value);
            }

            return $palette;
        }

        throw new RuntimeException('Dependable UI nm-studio theme source or primary palette was not found.');
    }
}
