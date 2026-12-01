<?php declare(strict_types=1);

namespace Numerimondes\Offerings\Content;

use Numerimondes\Offerings\Catalog\OfferingCatalog;
use RuntimeException;

/** Published practice-area read model stored in the same catalogue revision as offers. */
final class PracticeAreaCatalog
{
    /** @return list<PracticeArea> */
    public static function all(): array
    {
        static $areas = null;
        if (is_array($areas)) return $areas;

        $revision = OfferingCatalog::snapshot('published');
        $records = $revision['catalogue']['practice_areas'] ?? null;
        if (!is_array($records) || $records === []) {
            throw new RuntimeException('The published catalogue has no practice areas.');
        }

        self::validate($records);
        $areas = [];
        foreach ($records as $record) $areas[] = PracticeArea::fromArray($record);

        return $areas;
    }

    /** @param array<mixed> $records */
    public static function validate(array $records): void
    {
        if ($records === []) throw new RuntimeException('The published catalogue has no practice areas.');
        $ids = [];
        foreach ($records as $record) {
            if (!is_array($record)) throw new RuntimeException('The published catalogue contains an invalid practice area.');
            $area = PracticeArea::fromArray($record);
            if (isset($ids[$area->id])) throw new RuntimeException('Practice area IDs must be unique.');
            $ids[$area->id] = true;
        }
    }
}
