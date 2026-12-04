<?php declare(strict_types=1);

use Numerimondes\Offerings\Catalog\OfferingCatalog;
use Numerimondes\Offerings\Pricing\OfferingPriceResolver;
use Webkernel\SimpleSite\Pricing\CurrencyRates;

if (! function_exists('offering_price_components')) {
    /** @return list<array<string,mixed>> */
    function offering_price_components(array $record, ?string $currency = null, ?array $ratesPerMad = null): array
    {
        $settings = config('nm-studio.currencies', []);
        $options = is_array($settings['options'] ?? null) ? $settings['options'] : [];
        $cookie = is_string($settings['cookie'] ?? null) ? $settings['cookie'] : 'numerimondes_currency';
        $selected = strtoupper($currency ?? (is_string($_COOKIE[$cookie] ?? null) ? $_COOKIE[$cookie] : (string)($settings['default'] ?? 'MAD')));
        if (!isset($options[$selected])) $selected = 'MAD';
        return (new OfferingPriceResolver())->resolve(
            OfferingCatalog::modelFromArray($record),
            $selected,
            ratesPerMad: $ratesPerMad ?? CurrencyRates::forPricing()['rates'],
        );
    }
}

if (! function_exists('offering_price_display')) {
    function offering_price_display(array $record, ?string $currency = null, ?array $ratesPerMad = null): string
    {
        $ratesPerMad ??= CurrencyRates::forPricing()['rates'];
        $components = offering_price_components($record, $currency, $ratesPerMad);
        $parts = [];
        foreach ($components as $component) {
            $label = __t($component['label'] ?? []);
            $percentage = is_numeric($component['percentage'] ?? null) ? (float)$component['percentage'] : null;
            $amount = is_numeric($component['amount'] ?? null) ? (float)$component['amount'] : null;
            $minimum = is_numeric($component['minimum'] ?? null) ? (float)$component['minimum'] : null;
            $maximum = is_numeric($component['maximum'] ?? null) ? (float)$component['maximum'] : null;
            $unit = strtoupper((string)($component['currency'] ?? $currency ?? 'MAD'));
            if ($percentage !== null) {
                $basisKind = (string)($component['basis']['kind'] ?? '');
                $basisKey = (string)($component['basis']['value_key'] ?? '');
                $basisLabel = $basisKind === 'monthly_salary' || $basisKey === 'monthly_salary' ? 'monthly salary' : 'the stated basis';
                $percentageText = number_format($percentage, 0).'% of '.$basisLabel;
                $part = $label !== '' && stripos($label, $percentageText) !== false
                    ? $label
                    : $percentageText.($label !== '' ? ' · '.$label : '');
                if ($amount !== null) $part .= ' · '.price($amount, $unit, $unit, 'prestige', $ratesPerMad);
            } elseif ($minimum !== null && $maximum !== null) {
                $range = price($minimum, $unit, $unit, 'prestige', $ratesPerMad).'–'.price($maximum, $unit, $unit, 'prestige', $ratesPerMad);
                $part = $label !== '' ? $label.' · '.$range : 'From '.$range;
            } elseif ($amount !== null) {
                $value = price($amount, $unit, $unit, 'prestige', $ratesPerMad);
                $part = $label !== '' ? $label.' · '.$value : 'From '.$value;
            } else {
                $part = $label;
            }
            $part .= match ($component['billing'] ?? '') {
                'monthly' => ' / month', 'quarterly' => ' / quarter', 'annual' => ' / year', default => '',
            };
            if ($part !== '') $parts[] = $part;
        }
        return implode(' + ', $parts);
    }
}
