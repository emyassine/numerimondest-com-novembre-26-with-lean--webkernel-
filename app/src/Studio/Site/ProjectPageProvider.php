<?php declare(strict_types=1);

namespace App\Studio\Site;

use Numerimondes\Offerings\Content\ProjectCatalog;
use Webkernel\SimpleSite\Site\PageProvider;

final class ProjectPageProvider implements PageProvider
{
    public static function pages(array $site): array
    {
        $namespace = trim((string) ($site['view_namespace'] ?? ''), ':');
        $prefix = trim((string) ($site['view_prefix'] ?? 'pages'), '.');
        $view = ($namespace !== '' ? $namespace.'::' : '')
            .($prefix !== '' ? $prefix.'.' : '')
            .'projects.detail.inc';

        $pages = [];
        foreach (ProjectCatalog::all() as $slug => $project) {
            $pages[] = [
                'path' => 'projects/'.$slug,
                'view' => $view,
                'props' => [
                    'title' => (string) ($project['name'] ?? $slug).' — Numerimondes',
                    'description' => (string) ($project['introduction'] ?? ''),
                    'rss' => false,
                ],
            ];
        }

        return $pages;
    }

    public static function resolve(array $site, string $path): ?array
    {
        if (! str_starts_with($path, 'projects/')) {
            return null;
        }

        $slug = substr($path, strlen('projects/'));
        if ($slug === '' || str_contains($slug, '/')) {
            return null;
        }

        $project = ProjectCatalog::all()[$slug] ?? null;
        if (! is_array($project)) {
            return null;
        }

        return ['props' => ['project' => $project]];
    }
}
