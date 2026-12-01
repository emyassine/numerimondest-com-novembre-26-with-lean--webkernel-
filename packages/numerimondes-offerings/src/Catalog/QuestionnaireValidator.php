<?php declare(strict_types=1);

namespace Numerimondes\Offerings\Catalog;

use InvalidArgumentException;

final class QuestionnaireValidator
{
    /** @param array<string,mixed> $questionnaire @return array{industries:list<string>,business_needs:list<string>} */
    public static function taxonomyOptions(array $questionnaire): array
    {
        self::validate($questionnaire);
        $taxonomies = ['industries' => [], 'business_needs' => []];
        foreach ($questionnaire['definition']['steps'] as $step) {
            $key = match ($step['name'] ?? null) { 'industry' => 'industries', 'business_need' => 'business_needs', default => null };
            if ($key === null) continue;
            $options = ($step['options'] ?? []) + ($step['more'] ?? []);
            $taxonomies[$key] = array_values(array_filter(array_keys($options), 'is_string'));
        }
        if ($taxonomies['industries'] === [] || $taxonomies['business_needs'] === []) throw new InvalidArgumentException('Questionnaire taxonomies need industry and business need options.');
        return $taxonomies;
    }

    /** @param array<string,mixed> $questionnaire */
    public static function validate(array $questionnaire): void
    {
        $structures = $questionnaire['business_structures'] ?? null;
        $definition = $questionnaire['definition'] ?? null;
        if (!is_array($structures) || $structures === [] || !is_array($definition)) {
            throw new InvalidArgumentException('Questionnaire needs business profiles and a step definition.');
        }
        foreach ($structures as $id => $label) {
            if (!is_string($id) || !preg_match('/^[a-z0-9][a-z0-9-]*$/', $id) || !is_string($label) || trim($label) === '') {
                throw new InvalidArgumentException('Questionnaire business profiles need stable IDs and labels.');
            }
        }
        $steps = $definition['steps'] ?? null;
        if (!is_array($steps) || count($steps) !== 4) throw new InvalidArgumentException('Questionnaire must define its four ordered steps.');
        $stepKeys = [];
        $fields = [];
        $answersByField = [];
        foreach ($steps as $step) {
            if (!is_array($step) || !is_string($step['key'] ?? null) || !is_string($step['title'] ?? null) || !is_string($step['label'] ?? null)) {
                throw new InvalidArgumentException('Each questionnaire step needs an ID, title and label.');
            }
            if (isset($stepKeys[$step['key']])) throw new InvalidArgumentException('Questionnaire step IDs must be unique.');
            $stepKeys[$step['key']] = true;
            if (($step['type'] ?? '') === 'fields') {
                foreach ($step['fields'] ?? [] as $field) {
                    if (!is_array($field) || !is_string($field['name'] ?? null)) throw new InvalidArgumentException('Question fields need stable names.');
                    self::validateOptions($field['options'] ?? null);
                    $fields[$field['name']] = true;
                    $answersByField[$field['name']] = array_values(array_filter(array_keys($field['options']), static fn (string $id): bool => $id !== ''));
                }
            } else {
                self::validateOptions($step['options'] ?? null);
                self::validateOptions($step['more'] ?? []);
                if (is_string($step['name'] ?? null)) $answersByField[$step['name']] = array_values(array_filter(array_keys(($step['options'] ?? []) + ($step['more'] ?? [])), static fn (string $id): bool => $id !== ''));
            }
        }
        if (count($stepKeys) !== 4 || !isset($stepKeys['business-structure'], $stepKeys['industry'], $stepKeys['need'], $stepKeys['journey'])) {
            throw new InvalidArgumentException('Questionnaire must contain business profile, industry, need, and journey steps.');
        }
        if (!isset($fields['team_size'], $fields['annual_revenue'], $fields['profit_margin'], $fields['ownership'], $fields['discovery'])) {
            throw new InvalidArgumentException('The journey step must contain all five business questions.');
        }
        $recommendation = $questionnaire['recommendation'] ?? null;
        if (!is_array($recommendation) || !is_numeric($recommendation['industry_weight'] ?? null)
            || !is_numeric($recommendation['business_need_weight'] ?? null) || !is_array($recommendation['rules'] ?? null)) {
            throw new InvalidArgumentException('Questionnaire recommendation weights and rules are required.');
        }
        foreach ($recommendation['rules'] as $rule) {
            if (!is_array($rule) || !is_string($rule['field'] ?? null) || !isset($answersByField[$rule['field']])) {
                throw new InvalidArgumentException('Each recommendation rule must target a questionnaire answer.');
            }
            $accepted = $rule['answers'] ?? (isset($rule['answer']) ? [$rule['answer']] : null);
            if (!is_array($accepted) || $accepted === [] || !is_numeric($rule['points'] ?? null) || (float) $rule['points'] <= 0) {
                throw new InvalidArgumentException('Recommendation rules require accepted answers and a positive weight.');
            }
            foreach ($accepted as $answer) if (!is_string($answer) || !in_array($answer, $answersByField[$rule['field']], true)) throw new InvalidArgumentException('A recommendation rule references an unknown answer.');
            foreach (($rule['needs'] ?? []) as $need) if (!is_string($need)) throw new InvalidArgumentException('Recommendation need filters must be identifiers.');
            foreach (['minimum_price_mad', 'maximum_price_mad'] as $bound) if (isset($rule[$bound]) && (!is_numeric($rule[$bound]) || !is_finite((float) $rule[$bound]) || (float) $rule[$bound] < 0)) throw new InvalidArgumentException('Recommendation price bounds must be finite non-negative amounts.');
        }
    }

    private static function validateOptions(mixed $options): void
    {
        if (!is_array($options)) throw new InvalidArgumentException('Question choices must be a key-to-label map.');
        foreach ($options as $id => $label) {
            if (!is_string($id) || !is_string($label) || trim($label) === '') throw new InvalidArgumentException('Question choice IDs and labels must be non-empty strings.');
        }
    }
}
