<?php declare(strict_types=1);

use Webkernel\SimpleSite\Pricing\CurrencyRates;
use Webkernel\Utilities\Number;

if (! function_exists('simple_site')) {
    function simple_site(string $site_id, string $subpath = ''): string
    {
        $sites = config('simple-site.sites', []);
        $site = is_array($sites) ? ($sites[$site_id] ?? null) : null;
        if (! is_array($site) || ! is_string($site['prefix'] ?? null)) {
            throw new \InvalidArgumentException(sprintf('Simple site "%s" is not configured.', $site_id));
        }

        $prefix = rtrim($site['prefix'], '/');
        $path = trim($subpath, '/');
        if ($path === '') {
            return ($prefix === '' ? '' : $prefix).'/';
        }

        return $prefix.'/'.$path.(str_ends_with($subpath, '/') ? '/' : '');
    }
}

if (! function_exists('app_url')) {
    /** Build an absolute URL from app.url and a relative path. */
    function app_url(string $sub_path = ''): string
    {
        $configuredUrl = config('app.url');
        $base = is_string($configuredUrl) ? rtrim(trim($configuredUrl), '/') : '';
        $path = ltrim($sub_path, '/');

        if ($base === '') {
            return $path === '' ? '/' : '/'.$path;
        }

        return $path === '' ? $base.'/' : $base.'/'.$path;
    }
}

if (! function_exists('price')) {
    /** Format an amount with the current site's currency preferences and reference rates. */
    function price(int|float $amount, string $base_currency, ?string $target_currency = null, string $style = 'prestige', ?array $ratesPerBase = null): string
    {
        $currencyConfig = CurrencyRates::configuration();
        $options = is_array($currencyConfig['options'] ?? null) ? $currencyConfig['options'] : [];
        $base = strtoupper($base_currency);
        $cookieName = is_string($currencyConfig['cookie'] ?? null) ? $currencyConfig['cookie'] : 'currency';
        $default = is_string($currencyConfig['default'] ?? null) ? $currencyConfig['default'] : 'USD';
        $target = strtoupper($target_currency ?? (is_string($_COOKIE[$cookieName] ?? null) ? $_COOKIE[$cookieName] : $default));

        if (! isset($options[$base])) {
            $base = $default;
        }
        $rates = $ratesPerBase ?? CurrencyRates::forPricing()['rates'];
        if (! isset($options[$target]) || ! isset($rates[$target], $rates[$base]) || (float) $rates[$base] <= 0) {
            $target = $base;
        }

        $converted = isset($rates[$target], $rates[$base]) && (float) $rates[$base] > 0
            ? $amount * ((float) $rates[$target] / (float) $rates[$base])
            : $amount;
        if ($target !== $base) {
            $bufferPercent = is_numeric($currencyConfig['conversion_buffer_percent'] ?? null)
                ? max(0.0, (float) $currencyConfig['conversion_buffer_percent'])
                : 0.0;
            $converted *= 1 + ($bufferPercent / 100);
            $step = match (true) {
                $converted < 1_000 => 10,
                $converted < 10_000 => $style === 'precise' ? 50 : 100,
                $converted < 100_000 => $style === 'precise' ? 250 : 500,
                default => 1_000,
            };
            $converted = round($converted / $step) * $step;
            if ($style === 'soft_charm' && $converted >= 10_000 && fmod($converted, 1_000) === 0.0) {
                $converted -= 100;
            }
        }

        $locale = $currencyConfig['number_locales'][$target] ?? config('app.locale', 'en');
        $formatted = Number::format($converted, 0, null, is_string($locale) ? $locale : 'en');
        if (! is_string($formatted)) {
            $formatted = number_format($converted, 0, '.', ',');
        }

        return ($target !== $base ? '≈ ' : '').$formatted.' '.$target;
    }
}
