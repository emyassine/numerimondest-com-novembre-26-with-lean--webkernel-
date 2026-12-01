<?php declare(strict_types=1);

namespace Numerimondes\Offerings\Content;

use Numerimondes\Offerings\Persistence\OfferingStore;
use RuntimeException;

/** Published project read model sharing the offerings publication revision. */
final class ProjectCatalog
{
    /** @return array<string,array<string,mixed>> */
    public static function all(): array
    {
        static $projects = null;
        if (is_array($projects)) return $projects;
        $revision = (new OfferingStore())->current('published');
        $projects = $revision['catalogue']['projects'] ?? null;
        if (!is_array($projects)) throw new RuntimeException('The published catalogue has no project content.');
        foreach ($projects as $slug => $project) {
            if (!is_string($slug) || !is_array($project) || ($project['slug'] ?? null) !== $slug) {
                throw new RuntimeException('The published catalogue contains invalid project content.');
            }
        }
        return $projects;
    }

    /** @return array<string,mixed> */
    public static function find(string $slug): array
    {
        $project = self::all()[$slug] ?? null;
        if (!is_array($project)) throw new RuntimeException('Studio project not found: '.$slug);
        return $project;
    }

    /** @return array<string,array<string,mixed>> */
    public static function initiatives(): array
    {
        return array_filter(self::all(), static fn (array $project): bool => ($project['kind'] ?? 'initiative') !== 'service');
    }
}
