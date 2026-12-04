<?php declare(strict_types=1);

namespace Webkernel\SimpleSite\Deployment;

use Webkernel\I18n\I18nContext;
use Webkernel\ServiceProvider\Deployment\DeploymentLock;

/** Data-only deployment map. Missing or damaged maps restore dynamic discovery. */
final class SiteRouteManifest
{
    public static function siteKey(array $site): string
    {
        return hash('sha256', json_encode([
            $site['id'] ?? '', $site['prefix'] ?? '', $site['pages'] ?? '',
            $site['view_namespace'] ?? '', $site['view_prefix'] ?? '',
        ], JSON_THROW_ON_ERROR));
    }

    public static function locale(array $site): string
    {
        $locale = I18nContext::get_locale();
        $locales = $site['locales'] ?? [];

        return is_array($locales) && in_array($locale, $locales, true)
            ? $locale : (string) ($site['fallback_locale'] ?? $site['locale'] ?? 'en');
    }

    public static function filename(array $site, string $locale): string
    {
        return self::siteKey($site).'-'.hash('sha256', $locale).'.json';
    }

    public static function read(array $site): ?array
    {
        $directory = DeploymentLock::artifactDirectory(base_path(), 'site-routes');
        if ($directory === null) {
            return null;
        }
        $raw = @file_get_contents($directory.'/'.self::filename($site, self::locale($site)));
        $data = is_string($raw) ? json_decode($raw, true) : null;
        if (!is_array($data) || ($data['schema'] ?? null) !== 1
            || ($data['site'] ?? null) !== self::siteKey($site)
            || !is_array($data['pages'] ?? null) || !is_array($data['assets'] ?? null)) {
            return null;
        }
        foreach ($data['pages'] as $path => $page) {
            if (!is_array($page) || ($page['path'] ?? null) !== (string) $path
                || !is_string($page['view'] ?? null) || !is_array($page['props'] ?? null)
                || !is_string($page['file'] ?? null)
                || (isset($page['provider']) && !is_string($page['provider']))) {
                return null;
            }
        }
        foreach ($data['assets'] as $asset) {
            if (!is_string($asset)) {
                return null;
            }
        }

        return $data;
    }
}
