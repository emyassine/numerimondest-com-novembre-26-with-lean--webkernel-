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
                        $pages[$page['path']] = $page;
                    }
                    $data = ['schema' => 1, 'site' => SiteRouteManifest::siteKey($site), 'locale' => $locale,
                        'pages' => (object) $pages, 'assets' => PageDiscovery::publicAssetPaths($site)];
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
}
