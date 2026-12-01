<?php declare(strict_types=1);

namespace App\Studio\Presentation;

use Numerimondes\Offerings\Catalog\Taxonomy\BusinessDemographic;
use Numerimondes\Offerings\Catalog\Taxonomy\BusinessNeed;
use Numerimondes\Offerings\Catalog\Taxonomy\BusinessStructure;
use Numerimondes\Offerings\Catalog\Taxonomy\Industry;

final class ServiceFitFlow
{
    /** @return array<string, string> */
    public static function businessStructures(): array
    {
        return BusinessStructure::options();
    }

    /** @return list<array{name:string,label:string,options:array<string,string>}> */
    public static function journeyFields(): array
    {
        $fields = [
            ['name' => 'team_size', 'label' => 'team size', 'options' => ['' => 'not specified', 'solo' => 'one person', '2-10' => '2–10 people', '11-50' => '11–50 people', '51+' => 'more than 50 people']],
            ['name' => 'annual_revenue', 'label' => 'annual revenue', 'options' => ['' => 'not disclosed', 'under-1m' => 'under 1M MAD', '1m-10m' => '1–10M MAD', '10m-50m' => '10–50M MAD', '50m+' => 'over 50M MAD']],
            ['name' => 'profit_margin', 'label' => 'net profit margin', 'options' => ['' => 'not disclosed', 'negative' => 'below 0%', '0-10' => '0–10%', '11-25' => '11–25%', '26+' => 'over 25%']],
            ['name' => 'ownership', 'label' => 'ownership', 'options' => ['' => 'not specified', 'solo' => 'held by a sole owner', 'partners' => 'shared with partners']],
            ['name' => 'discovery', 'label' => 'when you discovered Numerimondes', 'options' => ['' => 'not specified', 'recent' => 'recently', 'months' => 'a few months ago', 'year+' => 'over a year ago']],
        ];
        foreach ($fields as &$field) {
            $demographic = BusinessDemographic::from($field['name']);
            $field['color'] = $demographic->color();
            $field['icon'] = $demographic->icon();
            $field['optionStyles'] = array_fill_keys(array_keys($field['options']), ['color' => $demographic->color(), 'icon' => $demographic->icon()]);
        }
        unset($field);

        return $fields;
    }

    /** @return array<string, list<string>> */
    public static function journeyAnswerOptions(?array $fields = null): array
    {
        $options = [];
        foreach ($fields ?? self::journeyFields() as $field) {
            $options[$field['name']] = array_values(array_filter(array_keys($field['options']), static fn (string $value): bool => $value !== ''));
        }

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
        $journeyFields = $journey ?? self::journeyFields();
        [$industryMain, $industryRest] = self::split($industries, $featuredIndustries);
        [$needMain, $needRest] = self::split($businessNeeds, $featuredNeedsLimit);

        $industryOptions = $industries;
        $needOptions = $businessNeeds;
        asort($industryOptions, SORT_NATURAL | SORT_FLAG_CASE);
        asort($needOptions, SORT_NATURAL | SORT_FLAG_CASE);

        $steps = [
            [
                'key' => 'business-structure', 'type' => 'choice', 'name' => 'business_structure',
                'label' => 'Business profile', 'title' => 'Which best describes your business?',
                'category' => 'journey', 'required' => true, 'error' => 'Choose which description best fits your business.',
                'image' => 'services/img/business-structure-workspace.jpg',
                'image_alt' => 'A shared business workspace with people working at laptops',
                'options' => self::businessStructures(), 'more' => [], 'more_label' => '', 'all_columns' => [],
            ],
            [
                'key' => 'industry', 'type' => 'choice', 'name' => 'industry',
                'label' => 'Industry', 'title' => 'What is your industry?',
                'category' => 'industry', 'required' => false, 'error' => '',
                'image' => 'services/img/operations-team.jpg',
                'image_alt' => 'A team working together around a table',
                'options' => $industryMain, 'more' => $industryRest, 'more_label' => 'View all industries',
                'all_columns' => self::columns($industryOptions),
            ],
            [
                'key' => 'need', 'type' => 'choice', 'name' => 'business_need',
                'label' => 'Business need', 'title' => 'What is your business need?',
                'category' => 'business_need', 'required' => false, 'error' => '',
                'image' => 'services/img/business-need-planning.jpg',
                'image_alt' => 'A business planning its next steps on a strategy board',
                'options' => $needMain, 'more' => $needRest, 'more_label' => 'View all business needs',
                'all_columns' => self::columns($needOptions),
            ],
            [
                'key' => 'journey', 'type' => 'fields',
                'label' => 'Your journey', 'title' => 'Where are you in your business journey?',
                'category' => 'journey', 'required' => false, 'error' => '',
                'image' => 'services/img/business-journey-workshop.jpg',
                'image_alt' => 'A team discussing ideas in a workshop',
                'fields' => $journeyFields,
            ],
        ];
        foreach ($steps as &$step) {
            if ($step['type'] !== 'choice') {
                continue;
            }
            $step['optionStyles'] = self::stylesFor($step['name'], $step['options']);
            $step['moreStyles'] = self::stylesFor($step['name'], $step['more']);
        }
        unset($step);

        $summaryFields = [
            ['name' => 'business_structure', 'label' => 'Business profile', 'group' => 'profile', 'options' => self::businessStructures(), 'placeholder' => 'Choose a profile', 'before' => 'Business profile: ', 'after' => '. '],
            ['name' => 'industry', 'label' => 'Industry', 'group' => 'profile', 'options' => $industryOptions, 'placeholder' => 'Choose an industry', 'before' => 'Industry: ', 'after' => '. '],
            ['name' => 'business_need', 'label' => 'Business need', 'group' => 'profile', 'options' => $needOptions, 'placeholder' => 'Choose a business need', 'before' => 'Business need: ', 'after' => '.'],
        ];
        $journeySummaryCopy = [
            'team_size' => ['before' => 'Team size: ', 'after' => '. ', 'group' => 'details'],
            'annual_revenue' => ['before' => 'Annual revenue: ', 'after' => '. ', 'group' => 'details'],
            'profit_margin' => ['before' => 'Net profit margin: ', 'after' => '. ', 'group' => 'details'],
            'ownership' => ['before' => 'Ownership: ', 'after' => '. ', 'group' => 'details'],
            'discovery' => ['before' => 'When you discovered Numerimondes: ', 'after' => '.', 'group' => 'discovery'],
        ];
        foreach ($journeyFields as $field) {
            $summaryFields[] = [
                'name' => $field['name'],
                'label' => match ($field['name']) {
                    'team_size' => 'team size',
                    'profit_margin' => 'net profit margin',
                    'discovery' => 'discovery',
                    default => $field['label'],
                },
                'options' => $field['options'],
                'placeholder' => $field['options'][''] ?? 'Choose an option',
                ...($journeySummaryCopy[$field['name']] ?? ['before' => strtolower($field['label']) . ' is ', 'after' => '.', 'group' => 'details']),
            ];
        }
        foreach ($summaryFields as &$field) {
            foreach (array_keys($field['options']) as $value) {
                $field['optionStyles'][$value] = self::optionStyle($field['name'], (string) $value);
            }
        }
        unset($field);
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

    /** @param array<string, mixed> $answers */
    public static function categoryCount(array $answers): int
    {
        $count = (isset($answers['industry']) && $answers['industry'] !== '' ? 1 : 0)
            + (isset($answers['business_need']) && $answers['business_need'] !== '' ? 1 : 0);

        foreach (['business_structure', ...array_keys(self::journeyAnswerOptions())] as $field) {
            if (isset($answers[$field]) && $answers[$field] !== '') return $count + 1;
        }

        return $count;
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
