<?php declare(strict_types=1);

namespace Webkernel\SimpleSite\Site;

use Webkernel\SimpleSite\Fragments\FragmentContext;
use Webkernel\SimpleSite\Fragments\FragmentStore;
use Webkernel\ServiceProvider\Deployment\DeploymentLock;

/** Creates public cache context only from trusted registration and release settings. */
final class SiteFragments
{
    public static function serverTiming(): string
    {
        $entries = ['app;dur='.number_format(request_time(), 3, '.', '')];
        $release = DeploymentLock::read(base_path());
        $generation = is_array($release) && is_string($release['generation'] ?? null)
            ? $release['generation']
            : 'dynamic';
        $entries[] = 'generation;desc="'.$generation.'"';
        if ((getenv('WEBKERNEL_PROFILE_REQUEST') ?: '') !== '1') return implode(', ', $entries);

        foreach (['webkernel_http_phase_timings', 'webkernel_request_phase_timings'] as $global) {
            $phases = $GLOBALS[$global] ?? [];
            if (!is_array($phases)) continue;
            foreach ($phases as $name => $duration) {
                if (!is_string($name) || !is_numeric($duration)) continue;
                $label = preg_replace('/[^a-zA-Z0-9_-]/', '_', $name) ?? 'phase';
                $entries[] = 'phase_'.$label.';dur='.number_format((float)$duration, 3, '.', '');
            }
        }
        if ((getenv('WEBKERNEL_PROFILE_VIEWS') ?: '') === '1') {
            $views = $GLOBALS['webkernel_view_exclusive_metrics'] ?? [];
            if (is_array($views)) {
                arsort($views, SORT_NUMERIC);
                foreach (array_slice($views, 0, 12, true) as $view => $duration) {
                    if (!is_string($view) || !is_numeric($duration)) continue;
                    $label = preg_replace('/[^a-zA-Z0-9_-]+/', '_', $view) ?? 'view';
                    $label = trim(substr($label, 0, 40), '_');
                    $entries[] = 'view_'.$label.'_'.substr(hash('sha256', $view), 0, 6).';dur='.number_format((float)$duration, 3, '.', '');
                }
            }
        }
        $fragments = $GLOBALS['webkernel_fragment_metrics'] ?? [];
        if (is_array($fragments) && $fragments !== []) {
            $totals = ['hit'=>0, 'miss'=>0, 'timeout'=>0, 'write_failure'=>0, 'render_on_miss'=>0, 'lookup_ms'=>0.0, 'write_ms'=>0.0, 'render_ms'=>0.0];
            $costs = [];
            foreach ($fragments as $name => $metrics) {
                if (!is_string($name) || !is_array($metrics)) continue;
                foreach ($totals as $metric => $_) $totals[$metric] += (float)($metrics[$metric] ?? 0);
                $costs[$name] = (float)($metrics['lookup_ms'] ?? 0) + (float)($metrics['write_ms'] ?? 0) + (float)($metrics['render_ms'] ?? 0);
            }
            $entries[] = 'fragments;desc="hit='.(int)$totals['hit'].' miss='.(int)$totals['miss'].' render_on_miss='.(int)$totals['render_on_miss'].' timeout='.(int)$totals['timeout'].' write_failure='.(int)$totals['write_failure'].'"';
            foreach (['lookup_ms'=>'fragment_lookup', 'write_ms'=>'fragment_write', 'render_ms'=>'fragment_render_miss'] as $metric => $label) {
                $entries[] = $label.';dur='.number_format($totals[$metric], 3, '.', '');
            }
            arsort($costs, SORT_NUMERIC);
            foreach (array_slice($costs, 0, 8, true) as $name => $_cost) {
                $label = preg_replace('/[^a-zA-Z0-9_.-]/', '_', $name) ?? 'unknown';
                $entries[] = 'fragment_'.$label.'_lookup;dur='.number_format((float)($fragments[$name]['lookup_ms'] ?? 0), 3, '.', '');
                $entries[] = 'fragment_'.$label.'_render;dur='.number_format((float)($fragments[$name]['render_ms'] ?? 0), 3, '.', '');
            }
        }
        $documents = $GLOBALS['webkernel_document_metrics'] ?? [];
        if (is_array($documents) && $documents !== []) {
            $totals = ['article_hit'=>0,'article_miss'=>0,'article_bypass'=>0,'article_write_failure'=>0,'article_timeout'=>0,'index_hit'=>0,'index_miss'=>0,'index_bypass'=>0,'index_write_failure'=>0,'index_timeout'=>0,'article_lookup_ms'=>0.0,'article_render_ms'=>0.0,'article_write_ms'=>0.0,'index_lookup_ms'=>0.0,'index_render_ms'=>0.0,'index_write_ms'=>0.0];
            $costs = [];
            foreach ($documents as $name => $metrics) {
                if (!is_string($name) || !is_array($metrics)) continue;
                foreach ($totals as $metric => $_) $totals[$metric] += (float)($metrics[$metric] ?? 0);
                $costs[$name] = (float)($metrics['article_lookup_ms'] ?? 0)+(float)($metrics['article_render_ms'] ?? 0)
                    +(float)($metrics['index_lookup_ms'] ?? 0)+(float)($metrics['index_render_ms'] ?? 0);
            }
            $entries[] = 'documents;desc="article_hit='.(int)$totals['article_hit'].' article_miss='.(int)$totals['article_miss'].' article_bypass='.(int)$totals['article_bypass'].' article_timeout='.(int)$totals['article_timeout'].' article_write_failure='.(int)$totals['article_write_failure'].' index_hit='.(int)$totals['index_hit'].' index_miss='.(int)$totals['index_miss'].' index_bypass='.(int)$totals['index_bypass'].' index_timeout='.(int)$totals['index_timeout'].' index_write_failure='.(int)$totals['index_write_failure'].'"';
            foreach (['article_lookup_ms'=>'document_article_lookup','article_render_ms'=>'document_article_render','article_write_ms'=>'document_article_write','index_lookup_ms'=>'document_index_lookup','index_render_ms'=>'document_index_render','index_write_ms'=>'document_index_write'] as $metric => $label) {
                $entries[] = $label.';dur='.number_format($totals[$metric], 3, '.', '');
            }
            arsort($costs, SORT_NUMERIC);
            foreach (array_slice($costs, 0, 8, true) as $name => $_cost) {
                $label = preg_replace('/[^a-zA-Z0-9_.-]/', '_', $name) ?? 'unknown';
                $entries[] = 'document_'.$label.'_article_render;dur='.number_format((float)($documents[$name]['article_render_ms'] ?? 0), 3, '.', '');
                $entries[] = 'document_'.$label.'_index_render;dur='.number_format((float)($documents[$name]['index_render_ms'] ?? 0), 3, '.', '');
            }
        }

        return implode(', ', $entries);
    }

    public static function context(array $site, string $locale): FragmentContext
    {
        $policy = $site['fragment_cache'] ?? [];
        $release = DeploymentLock::read(base_path());
        $generation = $release['generation'] ?? 'dynamic';
        $environment = config('app.env', 'production');
        $development = in_array($environment, ['local', 'development', 'testing'], true);
        $enabled = is_array($policy) && ($policy['enabled'] ?? false) === true
            && ! $development
            && getenv('WEBKERNEL_DISABLE_FRAGMENTS') !== '1'
            && getenv('WEBKERNEL_DISABLE_FRAGMENTS_'.strtoupper(preg_replace('/[^a-zA-Z0-9]+/', '_', (string) ($site['id'] ?? '')))) !== '1'
            && $release !== null;
        $store = $enabled ? new FragmentStore(
            base_path('runtime/cache/public-fragments'),
            max(0, (int) ($policy['lock_wait_ms'] ?? 50)),
            max(1, (int) ($policy['max_ttl_seconds'] ?? 86400)),
            max(1, (int) ($policy['storage_budget_bytes'] ?? 67108864)),
        ) : null;

        $providers = is_array($policy['revision_providers'] ?? null) ? $policy['revision_providers'] : [];
        $dependencies = is_array($policy['fragment_dependencies'] ?? null) ? $policy['fragment_dependencies'] : [];
        return new FragmentContext($store, (string) $site['id'], $generation, $locale,
            is_array($policy['disabled_fragments'] ?? null) ? $policy['disabled_fragments'] : [], $providers, $dependencies);
    }
}
