<?php declare(strict_types=1);

namespace Numerimondes\Offerings\Catalog;

/** Catalogue visibility and public detail route rules shared by every consumer. */
final class OfferingAvailability
{
    public static function exposesPublicDetail(OfferingRelationType $type, OfferingVisibility $visibility): bool
    {
        return in_array($type, [OfferingRelationType::Complementary, OfferingRelationType::Maintenance, OfferingRelationType::FollowUp], true)
            && $visibility === OfferingVisibility::DetailOnly;
    }

    /** @param array<string,Offering> $offerings */
    public static function hasPublicDetail(string $id, array $offerings): bool
    {
        $offering = $offerings[$id] ?? null;
        if (!$offering instanceof Offering || !$offering->active || $offering->visibility === OfferingVisibility::Hidden) return false;
        if ($offering->visibility === OfferingVisibility::Catalog) return true;

        foreach ($offerings as $parent) {
            if (!$parent instanceof Offering || !$parent->active || $parent->visibility !== OfferingVisibility::Catalog) continue;
            foreach ($parent->relations as $relation) {
                if ($relation->childId === $id && self::exposesPublicDetail(
                    $relation->type,
                    OfferingVisibility::from($relation->visibility),
                )) return true;
            }
        }
        return false;
    }
}
