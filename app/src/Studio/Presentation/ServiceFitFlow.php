<?php declare(strict_types=1);

namespace App\Studio\Presentation;

final class ServiceFitFlow
{
    /** @return array<string, string> */
    public static function businessStructures(): array
    {
        return [
            'established-groups-institutions' => 'We’re an established group or institution.',
            'owner-led-businesses' => 'We’re an owner-led business looking to grow sales.',
            'small-business-paper' => 'We’re a small business still relying on paper or spreadsheets.',
        ];
    }

    /** @return list<array{name:string,label:string,options:array<string,string>}> */
    public static function journeyFields(): array
    {
        return [
            ['name' => 'team_size', 'label' => 'Full-time team size', 'options' => ['' => 'Any', 'solo' => 'Solo', '2-10' => '2–10', '11-50' => '11–50', '51+' => '51+']],
            ['name' => 'annual_revenue', 'label' => 'Annual revenue', 'options' => ['' => 'Prefer not to say', 'under-1m' => 'Under 1M MAD', '1m-10m' => '1–10M MAD', '10m-50m' => '10–50M MAD', '50m+' => '50M+ MAD']],
            ['name' => 'profit_margin', 'label' => 'Net profit margin', 'options' => ['' => 'Prefer not to say', 'negative' => 'Below 0%', '0-10' => '0–10%', '11-25' => '11–25%', '26+' => '26%+']],
            ['name' => 'ownership', 'label' => 'Ownership', 'options' => ['' => 'Any', 'solo' => 'Solo owner', 'partners' => 'With partners']],
            ['name' => 'discovery', 'label' => 'When did you discover Numerimondes?', 'options' => ['' => 'Prefer not to say', 'recent' => 'Recently', 'months' => 'A few months ago', 'year+' => 'Over a year ago']],
        ];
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
                'options' => self::businessStructures(), 'more' => [], 'more_label' => '', 'all_columns' => [],
            ],
            [
                'key' => 'industry', 'type' => 'choice', 'name' => 'industry',
                'label' => 'Industry', 'title' => 'What is your industry?',
                'category' => 'industry', 'required' => false, 'error' => '',
                'options' => $industryMain, 'more' => $industryRest, 'more_label' => 'View all industries',
                'all_columns' => self::columns($industryOptions),
            ],
            [
                'key' => 'need', 'type' => 'choice', 'name' => 'business_need',
                'label' => 'Business need', 'title' => 'What is your business need?',
                'category' => 'business_need', 'required' => false, 'error' => '',
                'options' => $needMain, 'more' => $needRest, 'more_label' => 'View all business needs',
                'all_columns' => self::columns($needOptions),
            ],
            [
                'key' => 'journey', 'type' => 'fields',
                'label' => 'Your journey', 'title' => 'Where are you in your business journey?',
                'category' => 'journey', 'required' => false, 'error' => '',
                'fields' => $journeyFields,
            ],
        ];

        $summaryFields = [
            ['name' => 'business_structure', 'label' => 'Business profile', 'options' => self::businessStructures(), 'placeholder' => 'Choose a profile'],
            ['name' => 'industry', 'label' => 'Industry', 'options' => $industryOptions, 'placeholder' => 'Choose an industry'],
            ['name' => 'business_need', 'label' => 'Business need', 'options' => $needOptions, 'placeholder' => 'Choose a business need'],
        ];
        foreach ($journeyFields as $field) {
            $summaryFields[] = [
                'name' => $field['name'],
                'label' => match ($field['name']) {
                    'team_size' => 'Team size',
                    'profit_margin' => 'Net profit margin',
                    'discovery' => 'How you found us',
                    default => $field['label'],
                },
                'options' => $field['options'],
                'placeholder' => $field['options'][''] ?? 'Choose an option',
            ];
        }

        return ['steps' => $steps, 'journeyFields' => $journeyFields, 'summaryFields' => $summaryFields];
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
