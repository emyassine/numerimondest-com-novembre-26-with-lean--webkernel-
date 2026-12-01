<?php declare(strict_types=1);

namespace App\Studio\Site;

use Numerimondes\Offerings\Catalog\OfferingCatalog;
use Webkernel\SimpleSite\Site\PageProvider;

final class ServiceMandatePageProvider implements PageProvider
{
    public static function pages(array $site): array
    {
        $offerings = OfferingCatalog::all();
        $namespace = trim((string) ($site['view_namespace'] ?? ''), ':');
        $prefix = trim((string) ($site['view_prefix'] ?? 'pages'), '.');
        $view = ($namespace !== '' ? $namespace.'::' : '')
            .($prefix !== '' ? $prefix.'.' : '')
            .'services.inc.mandate.service-detail.inc';
        $pages = [];

        foreach ($offerings as $slug => $offering) {
            if (! self::isRoutable($slug, $offering, $offerings)) {
                continue;
            }
            $name = self::text($offering['name'] ?? [], (string) $slug);
            $description = self::text($offering['summary'] ?? $offering['description'] ?? [], '');
            $pages[] = [
                'path' => 'services/'.$slug,
                'view' => $view,
                'props' => [
                    'title' => $name.' — Numerimondes',
                    'description' => $description,
                    'rss' => false,
                ],
            ];
        }

        return $pages;
    }

    public static function resolve(array $site, string $path): ?array
    {
        if (! str_starts_with($path, 'services/')) {
            return null;
        }
        $slug = substr($path, strlen('services/'));
        if ($slug === '' || str_contains($slug, '/')) {
            return null;
        }

        $offerings = OfferingCatalog::all();
        $offering = $offerings[$slug] ?? null;
        if (! is_array($offering) || ! self::isRoutable($slug, $offering, $offerings)) {
            return null;
        }
        $data = self::detailData($slug, $offering, $offerings);
        if ($data === null) {
            return null;
        }

        return ['props' => $data];
    }

    /** @param array<string, mixed> $offering @param array<string, array<string, mixed>> $offerings */
    private static function isRoutable(string $slug, array $offering, array $offerings): bool
    {
        if (($offering['active'] ?? false) !== true) {
            return false;
        }
        if (($offering['visibility'] ?? 'catalog') === 'catalog') {
            return true;
        }

        foreach ($offerings as $parent) {
            if (($parent['active'] ?? false) !== true || ($parent['visibility'] ?? 'catalog') !== 'catalog') {
                continue;
            }
            foreach ($parent['relations'] ?? [] as $relation) {
                if (is_array($relation)
                    && ($relation['offering_id'] ?? null) === $slug
                    && in_array($relation['type'] ?? null, ['complementary', 'maintenance', 'follow_up'], true)
                    && ($relation['visibility'] ?? '') === 'detail_only'
                ) {
                    return true;
                }
            }
        }

        return false;
    }

    /** @param array<string, mixed> $offering @param array<string, array<string, mixed>> $offerings */
    private static function detailData(string $slug, array $offering, array $offerings): ?array
    {
        $name = self::text($offering['name'] ?? [], $slug);
        $description = self::text($offering['description'] ?? [], '');
        $displayCurrency = self::displayCurrency();
        $priceDisplay = offering_price_display($offering, $displayCurrency);

        $sections = [];
        $deliverables = (string) ($offering['deliverables'] ?? '');
        $deliverableItems = array_values(array_filter(array_map('trim', explode('·', $deliverables)), static fn (string $item): bool => $item !== ''));
        if ($deliverableItems !== []) {
            $sections[] = ['title' => 'Deliverables', 'items' => $deliverableItems];
        }
        $sections[] = ['title' => 'Engagement terms', 'paragraphs' => [(string) ($offering['terms'] ?? 'Fixed fee · 50% at kickoff, 50% on delivery')]];

        $extensions = [];
        $related = [];
        foreach ($offering['relations'] ?? [] as $relation) {
            $relatedId = $relation['offering_id'] ?? null;
            if (! is_string($relatedId) || ! isset($offerings[$relatedId])) {
                continue;
            }
            $child = $offerings[$relatedId];
            $relationType = $relation['type'] ?? '';
            $relationVisibility = $relation['visibility'] ?? 'detail_only';
            if (($child['active'] ?? true) !== true || $relationVisibility === 'hidden') {
                continue;
            }
            if ($relationType === 'extension' && $relationVisibility === 'detail_only') {
                $child['name'] = self::text($child['name'] ?? [], $relatedId);
                $child['description'] = self::text($child['description'] ?? [], '');
                $child['slug'] = $relatedId;
                $child['parent'] = $slug;
                $child['parent_name'] = $name;
                $child['category'] = 'Extension · '.$name;
                $child['format'] = 'Extension';
                $child['href'] = simple_site('studio', 'services/'.$slug);
                $child['parent_id'] = $slug;
                $childPrice = $child['prices'][0] ?? [];
                $child['price_mad'] = is_numeric($childPrice['amount_mad'] ?? null) ? (float) $childPrice['amount_mad'] : null;
                $child['monthly'] = ($childPrice['billing'] ?? '') === 'monthly';
                $child['price_display'] = offering_price_display($child, $displayCurrency);
                $extensions[] = $child;
            } elseif (in_array($relationType, ['complementary', 'maintenance', 'follow_up'], true)
                && in_array($relationVisibility, ['catalog', 'detail_only'], true)
            ) {
                $child['slug'] = $child['id'];
                $child['name'] = self::text($child['name'] ?? [], $relatedId);
                $child['category'] = (string) ($child['category'] ?? ucfirst(str_replace('_', ' ', $relationType)));
                $child['format'] = (string) ($child['format'] ?? 'Related offering');
                $child['status'] = (string) ($child['status'] ?? 'Taking enquiries');
                $child['summary'] = self::text($child['summary'] ?? $child['description'] ?? [], '');
                $child['description'] = self::text($child['description'] ?? [], '');
                $child['href'] = simple_site('studio', 'services/'.$relatedId);
                $child['price_display'] = offering_price_display($child, $displayCurrency);
                $child['relation_type'] = $relationType;
                $related[] = $child;
            }
        }

        $service = [
            'id' => $offering['id'], 'slug' => $offering['id'], 'type' => $offering['type'] ?? 'service',
            'name' => $name, 'category' => (string) ($offering['category'] ?? 'Mandate'),
            'status' => 'Taking enquiries', 'scope' => $description, 'introduction' => $description,
            'format' => (string) ($offering['format'] ?? 'Mandate'),
            'engagement' => (string) ($offering['engagement'] ?? 'Project'),
            'summary' => self::text($offering['summary'] ?? $offering['description'] ?? [], $description),
            'description' => $description, 'price_display' => $priceDisplay,
            'sections' => $sections, 'extensions' => $extensions,
            'image_source' => $offering['image_source'] ?? '', 'image' => $offering['image'] ?? '',
            'image_alt' => $offering['image_alt'] ?? $name, 'href' => simple_site('studio', 'services/'.$slug),
            'industries' => $offering['industries'] ?? [], 'business_needs' => $offering['business_needs'] ?? [],
        ];

        return ['service' => $service, 'relatedServices' => $related];
    }

    /** @param array<string, string>|string $value */
    private static function text(array|string $value, string $fallback): string
    {
        if (is_string($value)) {
            return $value;
        }
        $locale = (string) self::configValue('app.locale', 'en');

        return $value[$locale] ?? $value['en'] ?? reset($value) ?: $fallback;
    }

    private static function displayCurrency(): string
    {
        $settings = self::configValue('nm-studio.currencies', []);
        $options = is_array($settings['options'] ?? null) ? $settings['options'] : [];
        $cookieName = is_string($settings['cookie'] ?? null) ? $settings['cookie'] : 'numerimondes_currency';
        $selected = strtoupper((string) ($_COOKIE[$cookieName] ?? $settings['default'] ?? 'MAD'));

        return isset($options[$selected]) ? $selected : 'MAD';
    }

    private static function configValue(string $key, mixed $default = null): mixed
    {
        if (function_exists('config')) {
            return config($key, $default);
        }

        $segments = explode('.', $key);
        $file = array_shift($segments);
        $path = base_path('config/'.$file.'.php');
        if (! is_file($path)) {
            return $default;
        }
        $value = require $path;
        foreach ($segments as $segment) {
            if (! is_array($value) || ! array_key_exists($segment, $value)) {
                return $default;
            }
            $value = $value[$segment];
        }

        return $value;
    }
}
