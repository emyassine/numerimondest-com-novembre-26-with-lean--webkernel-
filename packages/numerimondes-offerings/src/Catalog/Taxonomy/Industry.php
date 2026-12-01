<?php declare(strict_types=1);

namespace Numerimondes\Offerings\Catalog\Taxonomy;

enum Industry: string
{
    case AdvancedManufacturingServices = 'advanced-manufacturing-services';
    case AerospaceDefense = 'aerospace-defense';
    case Agribusiness = 'agribusiness';
    case Automotive = 'automotive';
    case Aviation = 'aviation';
    case Chemicals = 'chemicals';
    case ConstructionInfrastructure = 'construction-infrastructure';
    case EducationTraining = 'education-training';
    case ConsumerProducts = 'consumer-products';
    case EnergyNaturalResources = 'energy-natural-resources';
    case FinancialServices = 'financial-services';
    case HealthcareLifeSciences = 'healthcare-life-sciences';
    case MachineryEquipment = 'machinery-equipment';
    case MediaEntertainment = 'media-entertainment';
    case Mining = 'mining';
    case OilGas = 'oil-gas';
    case PaperPackaging = 'paper-packaging';
    case PrivateEquity = 'private-equity';
    case Retail = 'retail';
    case SocialImpact = 'social-impact';
    case Technology = 'technology';
    case Telecommunications = 'telecommunications';

    public function label(): string
    {
        return match ($this) {
            self::AdvancedManufacturingServices => 'Advanced Manufacturing and Services',
            self::AerospaceDefense => 'Aerospace and Defense',
            self::Agribusiness => 'Agribusiness',
            self::Automotive => 'Automotive',
            self::Aviation => 'Aviation',
            self::Chemicals => 'Chemicals',
            self::ConstructionInfrastructure => 'Construction and Infrastructure',
            self::EducationTraining => 'Education and Training',
            self::ConsumerProducts => 'Consumer Products',
            self::EnergyNaturalResources => 'Energy and Natural Resources',
            self::FinancialServices => 'Financial Services',
            self::HealthcareLifeSciences => 'Healthcare and Life Sciences',
            self::MachineryEquipment => 'Machinery and Equipment',
            self::MediaEntertainment => 'Media and Entertainment',
            self::Mining => 'Mining',
            self::OilGas => 'Oil and Gas',
            self::PaperPackaging => 'Paper and Packaging',
            self::PrivateEquity => 'Private Equity',
            self::Retail => 'Retail',
            self::SocialImpact => 'Social Impact',
            self::Technology => 'Technology',
            self::Telecommunications => 'Telecommunications',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::AdvancedManufacturingServices, self::MachineryEquipment => '#b45309',
            self::AerospaceDefense, self::Aviation => '#2563eb',
            self::Agribusiness => '#15803d',
            self::Automotive => '#475569',
            self::Chemicals => '#7c3aed',
            self::ConstructionInfrastructure => '#c2410c',
            self::EducationTraining => '#0f766e',
            self::ConsumerProducts, self::Retail => '#db2777',
            self::EnergyNaturalResources, self::OilGas, self::Mining => '#a16207',
            self::FinancialServices, self::PrivateEquity => '#1d4ed8',
            self::HealthcareLifeSciences => '#0891b2',
            self::MediaEntertainment => '#9333ea',
            self::PaperPackaging => '#65a30d',
            self::SocialImpact => '#059669',
            self::Technology, self::Telecommunications => '#4f46e5',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::AdvancedManufacturingServices, self::MachineryEquipment => 'factory',
            self::AerospaceDefense, self::Aviation => 'plane',
            self::Agribusiness => 'sprout',
            self::Automotive => 'car-front',
            self::Chemicals => 'flask-conical',
            self::ConstructionInfrastructure => 'hard-hat',
            self::EducationTraining => 'graduation-cap',
            self::ConsumerProducts, self::Retail => 'shopping-bag',
            self::EnergyNaturalResources, self::OilGas => 'fuel',
            self::FinancialServices, self::PrivateEquity => 'landmark',
            self::HealthcareLifeSciences => 'heart-pulse',
            self::MediaEntertainment => 'clapperboard',
            self::Mining => 'pickaxe',
            self::PaperPackaging => 'package',
            self::SocialImpact => 'hand-heart',
            self::Technology => 'cpu',
            self::Telecommunications => 'radio-tower',
        };
    }

    /** @return array<string, string> */
    public static function options(): array
    {
        $options = [];
        foreach (self::cases() as $industry) {
            $options[$industry->value] = $industry->label();
        }

        return $options;
    }
}
