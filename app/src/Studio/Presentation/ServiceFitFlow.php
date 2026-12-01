<?php declare(strict_types=1);

namespace App\Studio\Presentation;

use Numerimondes\Offerings\Catalog\Taxonomy\BusinessDemographic;
use Numerimondes\Offerings\Catalog\Taxonomy\BusinessNeed;
use Numerimondes\Offerings\Catalog\Taxonomy\BusinessStructure;
use Numerimondes\Offerings\Catalog\Taxonomy\Industry;
use Numerimondes\Offerings\Catalog\OfferingCatalog;

final class ServiceFitFlow
{
    /** @return array<string, string> */
    public static function businessStructures(): array
    {
        return OfferingCatalog::survey()->businessProfiles();
    }

    /** @return list<array<string,mixed>> */
    public static function journeyFields(): array
    {
        return OfferingCatalog::survey()->journeyFields();
    }

    /** @return array<string,string> */
    public static function industryOptions(): array
    {
        return self::taxonomyOptions('industry');
    }

    /** @return array<string,string> */
    public static function businessNeedOptions(): array
    {
        return self::taxonomyOptions('business_need');
    }

    /** @return array<string,string> */
    private static function taxonomyOptions(string $name): array
    {
        $options = OfferingCatalog::survey()->taxonomyOptions($name);
        if ($options === []) throw new \RuntimeException('Questionnaire taxonomy '.$name.' has no options.');
        return $options;
    }

    /** @param array<string, string> $industries
     *  @param array<string, string> $businessNeeds
     *  @param list<array{name:string,label:string,options:array<string,string>}>|null $journey
     *  @return array{steps:list<array<string,mixed>>,journeyFields:list<array{name:string,label:string,options:array<string,string>}>,summaryFields:list<array{name:string,label:string,options:array<string,string>,placeholder:string}>}
     */
    public static function build(
        array $industries,
        array $businessNeeds,
        ?array $journey = null,
        array|int $featuredIndustries = ['retail', 'private-equity', 'advanced-manufacturing-services', 'technology', 'oil-gas', 'healthcare-life-sciences', 'chemicals', 'consumer-products', 'mining', 'financial-services'],
        int $featuredNeedsLimit = 10,
    ): array {
        $definition = OfferingCatalog::questionnaire()['definition'];
        $journeyFields = $journey ?? $definition['journeyFields'];
        $steps = $definition['steps'];
        $industryOptions = self::industryOptions();
        $needOptions = self::businessNeedOptions();
        asort($industryOptions, SORT_NATURAL | SORT_FLAG_CASE);
        asort($needOptions, SORT_NATURAL | SORT_FLAG_CASE);
        foreach ($steps as &$step) {
            if (($step['name'] ?? '') === 'industry') {
                [$step['options'], $step['more']] = self::split($industryOptions, $featuredIndustries);
                $step['all_columns'] = self::columns($industryOptions);
                $step['optionStyles'] = self::stylesFor('industry', $step['options']);
                $step['moreStyles'] = self::stylesFor('industry', $step['more']);
            } elseif (($step['name'] ?? '') === 'business_need') {
                [$step['options'], $step['more']] = self::split($needOptions, $featuredNeedsLimit);
                $step['all_columns'] = self::columns($needOptions);
                $step['optionStyles'] = self::stylesFor('business_need', $step['options']);
                $step['moreStyles'] = self::stylesFor('business_need', $step['more']);
            } elseif (($step['name'] ?? '') === 'business_structure') {
                $step['options'] = self::businessStructures();
            } elseif (($step['type'] ?? '') === 'fields') {
                $step['fields'] = $journeyFields;
            }
        }
        unset($step);
        $summaryFields = $definition['summaryFields'];
        foreach ($summaryFields as &$field) {
            if ($field['name'] === 'business_structure') $field['options'] = self::businessStructures();
            elseif ($field['name'] === 'industry') $field['options'] = $industryOptions;
            elseif ($field['name'] === 'business_need') $field['options'] = $needOptions;
            foreach (array_keys($field['options']) as $value) $field['optionStyles'][$value] = self::optionStyle($field['name'], (string) $value);
        }
        unset($field);
        foreach ($journeyFields as $journeyField) {
            foreach ($summaryFields as &$field) {
                if ($field['name'] === $journeyField['name']) $field['options'] = $journeyField['options'];
            }
            unset($field);
        }
        $summaryGroups = ['profile' => [], 'details' => [], 'discovery' => []];
        foreach ($summaryFields as $field) $summaryGroups[$field['group']][] = $field;
        return ['steps' => $steps, 'journeyFields' => $journeyFields, 'summaryFields' => $summaryFields, 'summaryGroups' => $summaryGroups];
    }

    /** @return array{color:string,icon:string} */
    private static function optionStyle(string $field, string $value): array
    {
        $taxonomy = match ($field) {
            'business_structure' => BusinessStructure::tryFrom($value),
            'industry' => Industry::tryFrom($value),
            'business_need' => BusinessNeed::tryFrom($value),
            default => BusinessDemographic::tryFrom($field),
        };

        return $taxonomy === null
            ? ['color' => '#64748b', 'icon' => 'circle-help']
            : ['color' => $taxonomy->color(), 'icon' => $taxonomy->icon()];
    }

    /** @param array<string, string> $options
     *  @return array<string, array{color:string,icon:string}>
     */
    private static function stylesFor(string $field, array $options): array
    {
        $styles = [];
        foreach (array_keys($options) as $value) {
            $styles[$value] = self::optionStyle($field, (string) $value);
        }

        return $styles;
    }

    /** @param array<string, string> $options
     *  @return array{array<string,string>,array<string,string>}
     */
    private static function split(array $options, array|int $featured): array
    {
        if (is_int($featured)) {
            return [array_slice($options, 0, $featured, true), array_slice($options, $featured, null, true)];
        }

        $main = [];
        foreach ($featured as $slug) {
            if (isset($options[$slug])) $main[$slug] = $options[$slug];
        }

        return [$main, array_diff_key($options, $main)];
    }

    /** @param array<string, string> $options
     *  @return list<array<string, string>>
     */
    private static function columns(array $options): array
    {
        return array_chunk($options, max(1, (int) ceil(count($options) / 3)), true);
    }
}
