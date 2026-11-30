<?php declare(strict_types=1);

namespace Numerimondes\Offerings\Catalog\Taxonomy;

enum BusinessDemographic: string
{
    case TeamSize = 'team_size';
    case AnnualRevenue = 'annual_revenue';
    case ProfitMargin = 'profit_margin';
    case Ownership = 'ownership';
    case Discovery = 'discovery';

    public function color(): string
    {
        return match ($this) {
            self::TeamSize => '#0f766e',
            self::AnnualRevenue => '#2563eb',
            self::ProfitMargin => '#059669',
            self::Ownership => '#7c3aed',
            self::Discovery => '#c2410c',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::TeamSize => 'users-round',
            self::AnnualRevenue => 'banknote',
            self::ProfitMargin => 'chart-no-axes-combined',
            self::Ownership => 'key-round',
            self::Discovery => 'calendar-days',
        };
    }
}
