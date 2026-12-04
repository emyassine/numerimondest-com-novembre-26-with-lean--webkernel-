<?php declare(strict_types=1);

namespace Webkernel\SimpleSite\Site;

use Webkernel\SimpleSite\Fragments\FragmentContext;
use Webkernel\SimpleSite\Fragments\FragmentStore;
use Webkernel\ServiceProvider\Deployment\DeploymentLock;

/** Creates public cache context only from trusted registration and release settings. */
final class SiteFragments
{
    public static function context(array $site, string $locale): FragmentContext
    {
        $policy = $site['fragment_cache'] ?? [];
        $release = DeploymentLock::read(base_path());
        $generation = $release['generation'] ?? 'dynamic';
        $enabled = is_array($policy) && ($policy['enabled'] ?? false) === true
            && getenv('WEBKERNEL_DISABLE_FRAGMENTS') !== '1'
            && getenv('WEBKERNEL_DISABLE_FRAGMENTS_'.strtoupper(preg_replace('/[^a-zA-Z0-9]+/', '_', (string) ($site['id'] ?? '')))) !== '1'
            && $release !== null;
        $store = $enabled ? new FragmentStore(
            base_path('runtime/cache/public-fragments'),
            max(0, (int) ($policy['lock_wait_ms'] ?? 50)),
            max(1, (int) ($policy['max_ttl_seconds'] ?? 86400)),
            max(1, (int) ($policy['storage_budget_bytes'] ?? 67108864)),
        ) : null;

        return new FragmentContext($store, (string) $site['id'], $generation, $locale,
            is_array($policy['disabled_fragments'] ?? null) ? $policy['disabled_fragments'] : []);
    }
}
