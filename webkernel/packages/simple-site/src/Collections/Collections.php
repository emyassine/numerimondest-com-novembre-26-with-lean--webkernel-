<?php declare(strict_types=1);

namespace Webkernel\SimpleSite\Collections;

use InvalidArgumentException;
use Webkernel\Config\Config;
use Webkernel\ServiceProvider\Deployment\DeploymentLock;

final class Collections
{
    public static function get(string $siteId, string $id, ?string $artifactDirectory = null): DocumentCollection
    {
        $settings = Config::get('simple-site.sites.'.$siteId.'.collections.'.$id);
        if (!is_array($settings)) throw new InvalidArgumentException('Unknown document collection: '.$id);

        $tokens = [];
        foreach (($settings['tokens'] ?? []) as $token => $configKey) {
            if (is_string($token) && is_string($configKey)) $tokens[$token] = (string) Config::get($configKey, '');
        }
        $release = DeploymentLock::read(base_path());
        $siteSettings = Config::get('simple-site.sites.'.$siteId, []);
        $siteSwitch = 'WEBKERNEL_DISABLE_FRAGMENTS_'.strtoupper(preg_replace('/[^a-zA-Z0-9]+/', '_', $siteId) ?? '');
        $enabled = $artifactDirectory !== null || (is_array($siteSettings)
            && (($siteSettings['fragment_cache']['enabled'] ?? false) === true)
            && getenv('WEBKERNEL_DISABLE_FRAGMENTS') !== '1'
            && getenv($siteSwitch) !== '1');

        $publishedDirectory = $artifactDirectory ?? DeploymentLock::artifactDirectory(base_path(), 'documents');
        $manifestPath = $publishedDirectory !== null ? $publishedDirectory.'/'.hash('sha256', $siteId).'/'.hash('sha256', $id).'.manifest.json' : null;
        $raw = $manifestPath !== null ? @file_get_contents($manifestPath) : false;
        $manifest = is_string($raw) ? json_decode($raw, true) : null;
        $manifestUsable = is_array($manifest);
        foreach (($settings['locales'] ?? []) as $locale) {
            if (!is_string($locale) || !isset($manifest[$locale]) || !is_array($manifest[$locale])) $manifestUsable = false;
        }
        $published = $artifactDirectory !== null || $manifestUsable;

        // A damaged release artifact is a cache miss. Never write into an active generation.
        $directory = $published ? $publishedDirectory : base_path('runtime/cache/documents');
        $cacheGeneration = $published && $artifactDirectory === null ? ($release['generation'] ?? null) : null;
        $sitePolicy = is_array($siteSettings) && is_array($siteSettings['fragment_cache'] ?? null) ? $siteSettings['fragment_cache'] : [];

        return new DocumentCollection(
            $settings['root'],
            $directory ?? base_path('runtime/cache/documents'),
            Config::get($settings['documents_config'], []),
            $settings['locales'],
            $settings['fallback'],
            $tokens,
            $siteId,
            $cacheGeneration,
            is_array($manifest) ? $manifest : null,
            $enabled,
            !$published,
            (int) ($sitePolicy['storage_budget_bytes'] ?? $settings['storage_budget_bytes'] ?? 67108864),
            (int) ($sitePolicy['max_ttl_seconds'] ?? $settings['max_ttl_seconds'] ?? 604800),
            $published && $artifactDirectory === null,
            $id,
        );
    }
}
