<?php declare(strict_types=1);

namespace Webkernel\SimpleSite\Deployment;

use RuntimeException;
use Webkernel\I18n\I18nContext;
use Webkernel\ServiceProvider\Deployment\ArtifactBuilder;
use Webkernel\ServiceProvider\Deployment\ArtifactBuildContext;
use Webkernel\SimpleSite\Site\PageDiscovery;
use Webkernel\SimpleSite\Site\SiteRegistry;

/** Validates all finite provider URLs and page metadata before release activation. */
final class SiteRouteArtifactBuilder implements ArtifactBuilder
{
    public function artifactKey(): string { return 'site-routes'; }
    public function dependencies(): array { return ['config']; }

    public function build(ArtifactBuildContext $context): void
    {
        $directory = $context->artifactPath($this->artifactKey());
        $previousLocale = I18nContext::get_locale();
        try {
            foreach (SiteRegistry::all() as $site) {
                $locales = array_unique(array_merge($site['locales'] ?? [], [$site['fallback_locale'] ?? $site['locale'] ?? 'en']));
                foreach ($locales as $locale) {
                    if (!is_string($locale) || preg_match('/\A[a-zA-Z][a-zA-Z0-9_-]*\z/', $locale) !== 1) {
                        throw new RuntimeException('Site locale identifiers must be nonempty language tags.');
                    }
                    I18nContext::set_locale($locale);
                    $pages = [];
                    foreach (PageDiscovery::pages($site) as $page) {
                        if ($page['path'] !== '' && in_array($page['path'], self::reservedPaths($site), true)) {
                            throw new RuntimeException(sprintf('Page "%s" conflicts with a reserved Simple Site route.', $page['path']));
                        }
                        $pages[$page['path']] = $page;
                    }
                    $assets = PageDiscovery::publicAssetPaths($site);
                    foreach ($assets as $asset) {
                        if (isset($pages[$asset])) throw new RuntimeException(sprintf('Public asset "%s" conflicts with a page route.', $asset));
                    }
                    $data = ['schema' => 1, 'site' => SiteRouteManifest::siteKey($site), 'locale' => $locale,
                        'pages' => (object) $pages, 'assets' => $assets, 'precedence' => ['declared-routes', 'site-utilities', 'public-assets', 'pages']];
                    $json = json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
                    if (file_put_contents($directory.'/'.SiteRouteManifest::filename($site, $locale), $json, LOCK_EX) === false) {
                        throw new RuntimeException('Unable to publish site route manifest.');
                    }
                }
            }
        } finally {
            I18nContext::set_locale($previousLocale);
        }
    }

    /** @return list<string> */
    private static function reservedPaths(array $site): array
    {
        $paths = ['language', 'currency', 'sitemap.xml', 'rss.xml', 'llms.txt'];
        if (is_array($site['currency_refresh'] ?? null) && ($site['currency_refresh']['enabled'] ?? false) === true) $paths[] = 'cron';
        if (is_string($site['terms_page'] ?? null) && trim($site['terms_page'], '/') !== '') $paths[] = trim($site['terms_page'], '/');

        return $paths;
    }
}
