<?php declare(strict_types=1);

namespace Numerimondes\Offerings\Catalog\Taxonomy;

enum BusinessStructure: string
{
    case EstablishedGroupsInstitutions = 'established-groups-institutions';
    case OwnerLedBusinesses = 'owner-led-businesses';
    case SmallBusinessPaper = 'small-business-paper';

    public function label(): string
    {
        return match ($this) {
            self::EstablishedGroupsInstitutions => 'We’re an established group or institution',
            self::OwnerLedBusinesses => 'We’re an owner-led business looking to grow sales',
            self::SmallBusinessPaper => 'We’re a small business still relying on paper or spreadsheets',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::EstablishedGroupsInstitutions => '#1d4ed8',
            self::OwnerLedBusinesses => '#c2410c',
            self::SmallBusinessPaper => '#15803d',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::EstablishedGroupsInstitutions => 'landmark',
            self::OwnerLedBusinesses => 'briefcase-business',
            self::SmallBusinessPaper => 'store',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        $options = [];
        foreach (self::cases() as $structure) $options[$structure->value] = $structure->label();
        return $options;
    }
}
