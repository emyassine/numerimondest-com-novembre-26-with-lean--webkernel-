<?php declare(strict_types=1);

namespace Numerimondes\Offerings\Catalog;

use Numerimondes\Offerings\Persistence\OfferingStore;

/** The single runtime read model for public offerings. */
final class OfferingCatalog
{
    /** @var array<string,Offering> */
    private static array $models = [];
    /** @return array<string,array<string,mixed>> */
    public static function all(string $status = 'published'): array
    {
        static $cache = [];
        if (isset($cache[$status])) return $cache[$status];
        $store = new OfferingStore();
        $revision = $store->current($status);
        if ($revision === null && $status === 'published') {
            throw new \RuntimeException('No published catalogue exists; install the configured SQLite catalogue before serving requests.');
        }
        if ($revision === null) return $cache[$status] = [];
        $items = [];
        foreach (($revision['catalogue']['offerings'] ?? []) as $item) {
            if (is_array($item) && is_string($item['id'] ?? null)) $items[$item['id']] = $item;
        }
        return $cache[$status] = $items;
    }

    /** @return array<string,mixed> */
    public static function find(string $id): array
    {
        $offering = self::all()[$id] ?? null;
        if ($offering === null) throw new \RuntimeException('Offering not found: '.$id);
        return $offering;
    }

    public static function model(string $id): Offering
    {
        return self::modelFromArray(self::find($id));
    }

    /** @param array<string,mixed> $row */
    public static function modelFromArray(array $row): Offering
    {
        $id = (string) ($row['id'] ?? '');
        $key = $id.'|'.hash('sha256', json_encode($row, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES));
        return self::$models[$key] ??= Offering::fromArray($row);
    }

    /** @return array<string,mixed> */
    public static function questionnaire(string $status = 'published'): array
    {
        $revision = (new OfferingStore())->current($status);
        $questionnaire = $revision['catalogue']['questionnaire'] ?? null;
        if (!is_array($questionnaire)) throw new \RuntimeException('The published catalogue has no questionnaire definition.');
        QuestionnaireValidator::validate($questionnaire);
        return $questionnaire;
    }

    public static function survey(string $status = 'published'): Questionnaire
    {
        return new Questionnaire(self::questionnaire($status));
    }

    /** @return array<string,mixed>|null */
    public static function parentOf(string $id, ?string $relationType = null): ?array
    {
        foreach (self::all() as $offering) {
            foreach (($offering['relations'] ?? []) as $relation) {
                if (($relation['offering_id'] ?? null) !== $id || ($relationType !== null && ($relation['type'] ?? null) !== $relationType)) continue;
                if (($relation['visibility'] ?? 'detail_only') === 'hidden') continue;
                return $offering;
            }
        }
        return null;
    }

}
