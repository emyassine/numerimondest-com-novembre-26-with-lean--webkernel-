<?php declare(strict_types=1);

namespace Numerimondes\Offerings\Catalog\Taxonomy;

enum BusinessNeed: string
{
    case ChangeManagement = 'change-management';
    case CostReduction = 'cost-reduction';
    case CustomerExperience = 'customer-experience';
    case DataAnalytics = 'data-analytics';
    case DigitalStrategy = 'digital-strategy';
    case Innovation = 'innovation';
    case MarketExpansion = 'market-expansion';
    case Operations = 'operations';
    case Organization = 'organization';
    case RevenueGrowth = 'revenue-growth';
    case SalesMarketing = 'sales-marketing';
    case Transformation = 'transformation';

    public function label(): string
    {
        return match ($this) {
            self::ChangeManagement => 'Change Management',
            self::CostReduction => 'Cost Reduction',
            self::CustomerExperience => 'Customer Experience',
            self::DataAnalytics => 'Data Analytics',
            self::DigitalStrategy => 'Digital Strategy',
            self::Innovation => 'Innovation',
            self::MarketExpansion => 'Market Expansion',
            self::Operations => 'Operations',
            self::Organization => 'Organization',
            self::RevenueGrowth => 'Revenue Growth',
            self::SalesMarketing => 'Sales and Marketing',
            self::Transformation => 'Transformation',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::ChangeManagement, self::Transformation => '#7c3aed',
            self::CostReduction => '#059669',
            self::CustomerExperience => '#db2777',
            self::DataAnalytics => '#2563eb',
            self::DigitalStrategy => '#4f46e5',
            self::Innovation => '#d97706',
            self::MarketExpansion => '#0891b2',
            self::Operations => '#475569',
            self::Organization => '#0f766e',
            self::RevenueGrowth, self::SalesMarketing => '#c2410c',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::ChangeManagement => 'shuffle',
            self::CostReduction => 'circle-dollar-sign',
            self::CustomerExperience => 'heart-handshake',
            self::DataAnalytics => 'chart-no-axes-combined',
            self::DigitalStrategy => 'workflow',
            self::Innovation => 'lightbulb',
            self::MarketExpansion => 'globe-2',
            self::Operations => 'settings-2',
            self::Organization => 'network',
            self::RevenueGrowth => 'trending-up',
            self::SalesMarketing => 'megaphone',
            self::Transformation => 'refresh-cw',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        $options = [];
        foreach (self::cases() as $need) {
            $options[$need->value] = $need->label();
        }

        return $options;
    }
}
