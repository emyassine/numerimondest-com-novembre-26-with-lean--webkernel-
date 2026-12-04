<?php declare(strict_types=1);

namespace Webkernel\SimpleSite\Site;

use RuntimeException;
use Webkernel\Config\Config;

final class SiteRegistry
{
    /** @return array<string, array<string, mixed>> */
    public static function all(): array
    {
        $sites = Config::get('simple-site.sites', []);
        if (!is_array($sites)) {
            throw new RuntimeException('The simple-site.sites configuration must be an array.');
        }

        foreach ($sites as $id => &$site) {
            if (!is_string($id) || preg_match('/\A[a-zA-Z0-9_-]+\z/', $id) !== 1 || !is_array($site)) {
                throw new RuntimeException('Simple-site registrations require a stable string ID and site settings.');
            }
            $prefix = $site['prefix'] ?? null;
            $canonical = $site['canonical_url'] ?? null;
            $locales = $site['locales'] ?? null;
            $fallback = $site['fallback_locale'] ?? $site['locale'] ?? null;
            $origin = is_string($canonical) ? parse_url($canonical) : false;
            if (!is_string($prefix) || !str_starts_with($prefix, '/') || str_contains($prefix, '?') || str_contains($prefix, '#')
                || !is_array($origin) || !in_array($origin['scheme'] ?? null, ['http', 'https'], true)
                || !is_string($origin['host'] ?? null) || isset($origin['user']) || isset($origin['pass'])
                || (isset($origin['path']) && !in_array($origin['path'], ['', '/'], true))
                || !is_array($locales) || $locales === [] || !is_string($fallback) || !in_array($fallback, $locales, true)) {
                throw new RuntimeException(sprintf('Simple-site "%s" requires a prefix, canonical origin, supported locales and an included fallback.', $id));
            }
            foreach ($locales as $locale) {
                if (!is_string($locale) || preg_match('/\A[a-zA-Z][a-zA-Z0-9_-]*\z/', $locale) !== 1) {
                    throw new RuntimeException(sprintf('Simple-site "%s" contains an invalid locale identifier.', $id));
                }
            }
            $collections = $site['collections'] ?? [];
            if (!is_array($collections)) {
                throw new RuntimeException(sprintf('Simple-site "%s" collections must be an array.', $id));
            }
            foreach ($collections as $collectionId => $collection) {
                if (!is_string($collectionId) || preg_match('/\A[a-z][a-z0-9_-]{0,63}\z/', $collectionId) !== 1 || !is_array($collection)) {
                    throw new RuntimeException(sprintf('Simple-site "%s" has an invalid document collection declaration.', $id));
                }
                $collectionLocales = $collection['locales'] ?? null;
                $collectionFallback = $collection['fallback'] ?? null;
                if (!is_string($collection['root'] ?? null) || !is_dir($collection['root'])
                    || !is_string($collection['documents_config'] ?? null)
                    || preg_match('/\A[a-z][a-z0-9_.-]*\z/', $collection['documents_config']) !== 1
                    || !is_array($collectionLocales) || $collectionLocales === []
                    || !is_string($collectionFallback) || !in_array($collectionFallback, $collectionLocales, true)
                    || !is_string($collection['prefix'] ?? '')) {
                    throw new RuntimeException(sprintf('Simple-site "%s" collection "%s" is incomplete.', $id, $collectionId));
                }
                foreach ($collectionLocales as $collectionLocale) {
                    if (!is_string($collectionLocale) || !in_array($collectionLocale, $locales, true)) {
                        throw new RuntimeException(sprintf('Simple-site "%s" collection "%s" uses an unsupported locale.', $id, $collectionId));
                    }
                }
                foreach (['storage_budget_bytes', 'max_ttl_seconds'] as $limit) {
                    if (isset($collection[$limit]) && (!is_int($collection[$limit]) || $collection[$limit] < 1)) {
                        throw new RuntimeException(sprintf('Simple-site "%s" collection "%s" has an invalid %s.', $id, $collectionId, $limit));
                    }
                }
                if (isset($collection['tokens']) && !is_array($collection['tokens'])) {
                    throw new RuntimeException(sprintf('Simple-site "%s" collection "%s" tokens must be an array.', $id, $collectionId));
                }
                foreach (($collection['tokens'] ?? []) as $token => $configKey) {
                    if (!is_string($token) || !is_string($configKey) || $token === '') {
                        throw new RuntimeException(sprintf('Simple-site "%s" collection "%s" has an invalid token mapping.', $id, $collectionId));
                    }
                }
            }
            if (isset($site['pages']) && (!is_string($site['pages']) || !is_dir($site['pages']))) {
                throw new RuntimeException(sprintf('Simple-site "%s" must configure an existing pages directory.', $id));
            }
            $cache = $site['fragment_cache'] ?? null;
            if ($cache !== null && (!is_array($cache)
                || (isset($cache['max_ttl_seconds']) && (!is_int($cache['max_ttl_seconds']) || $cache['max_ttl_seconds'] < 1))
                || (isset($cache['storage_budget_bytes']) && (!is_int($cache['storage_budget_bytes']) || $cache['storage_budget_bytes'] < 1))
                || (isset($cache['lock_wait_ms']) && (!is_int($cache['lock_wait_ms']) || $cache['lock_wait_ms'] < 0))
                || (isset($cache['enabled']) && !is_bool($cache['enabled']))
                || (isset($cache['disabled_fragments']) && !is_array($cache['disabled_fragments']))
                || (isset($cache['warm_paths']) && !is_array($cache['warm_paths']))
                || (isset($cache['revision_providers']) && !is_array($cache['revision_providers']))
                || (isset($cache['fragment_dependencies']) && !is_array($cache['fragment_dependencies'])))) {
                throw new RuntimeException(sprintf('Simple-site "%s" has an invalid fragment cache policy.', $id));
            }
            foreach (($cache['disabled_fragments'] ?? []) as $fragment) {
                if (!is_string($fragment) || preg_match('/\A[a-z][a-z0-9-]*\.[a-z][a-z0-9_.-]{0,90}\z/', $fragment) !== 1) {
                    throw new RuntimeException(sprintf('Simple-site "%s" contains an invalid disabled fragment name.', $id));
                }
            }
            if (count($cache['warm_paths'] ?? []) > 8) {
                throw new RuntimeException(sprintf('Simple-site "%s" may declare at most eight fragment warm paths.', $id));
            }
            foreach (($cache['warm_paths'] ?? []) as $path) {
                if (!is_string($path) || $path === '' || $path[0] !== '/' || str_contains($path, '?') || str_contains($path, '#')
                    || preg_match('/[\\\\\x00-\x20]/', $path) === 1 || str_contains($path, '..')) {
                    throw new RuntimeException(sprintf('Simple-site "%s" contains an invalid fragment warm path.', $id));
                }
            }
            foreach (($cache['revision_providers'] ?? []) as $token => $provider) {
                if (!is_string($token) || preg_match('/\A[a-z][a-z0-9_.-]{0,63}\z/', $token) !== 1 || !is_callable($provider)) {
                    throw new RuntimeException(sprintf('Simple-site "%s" contains an invalid revision provider.', $id));
                }
            }
            foreach (($cache['fragment_dependencies'] ?? []) as $fragment => $tokens) {
                if (!is_string($fragment) || preg_match('/\A[a-z][a-z0-9-]*\.[a-z][a-z0-9_.-]{0,90}\z/', $fragment) !== 1 || !is_array($tokens)) {
                    throw new RuntimeException(sprintf('Simple-site "%s" contains invalid fragment dependencies.', $id));
                }
                foreach ($tokens as $token) {
                    if (!is_string($token) || !isset($cache['revision_providers'][$token])) {
                        throw new RuntimeException(sprintf('Simple-site "%s" references an unknown fragment revision token.', $id));
                    }
                }
            }
            $site['id'] = $id;
        }
        unset($site);

        return $sites;
    }

    /** @return array<string, mixed> */
    public static function byId(string $id): array
    {
        $site = self::all()[$id] ?? null;
        if (!is_array($site)) {
            throw new RuntimeException('The requested simple site is not configured.');
        }

        return $site;
    }

    public static function currentId(): string
    {
        $uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
        $path = is_string($uri) ? $uri : '/';
        $sites = self::all();
        uasort($sites, static function (mixed $left, mixed $right): int {
            $leftPrefix = is_array($left) && is_string($left['prefix'] ?? null) ? rtrim($left['prefix'], '/') : '';
            $rightPrefix = is_array($right) && is_string($right['prefix'] ?? null) ? rtrim($right['prefix'], '/') : '';

            return strlen($rightPrefix) <=> strlen($leftPrefix);
        });
        foreach ($sites as $id => $site) {
            $prefix = is_array($site) ? ($site['prefix'] ?? null) : null;
            if (is_string($id) && is_string($prefix)
                && ($path === rtrim($prefix, '/') || str_starts_with($path, rtrim($prefix, '/').'/'))
            ) {
                return $id;
            }
        }

        throw new RuntimeException('No simple site matches the current request.');
    }

    /** @return array<string, mixed> */
    public static function get(string $prefix): array
    {
        foreach (self::all() as $site) {
            if (is_array($site) && is_string($site['prefix'] ?? null) && rtrim($site['prefix'], '/') === rtrim($prefix, '/')) {
                return $site;
            }
        }
        throw new RuntimeException('The requested simple site is not configured.');
    }

    /** @return array<string, mixed> */
    public static function forCurrentRequest(): array
    {
        return self::byId(self::currentId());
    }
}
