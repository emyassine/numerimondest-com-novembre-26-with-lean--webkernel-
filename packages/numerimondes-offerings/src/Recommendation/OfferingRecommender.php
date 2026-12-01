<?php declare(strict_types=1);

namespace Numerimondes\Offerings\Recommendation;

use Numerimondes\Offerings\Catalog\OfferingCatalog;

/** Ranks published offerings using criteria stored beside the published questionnaire. */
final class OfferingRecommender
{
    /** @param array<string,string> $answers @return list<array{id:string,name:array<string,string>|string,label:string,type:string,score:int}> */
    public static function recommend(string $industry, string $businessNeed, array $answers = [], int $limit = 5): array
    {
        $criteria = OfferingCatalog::questionnaire()['recommendation'];
        $ranked = [];
        foreach (OfferingCatalog::all() as $offering) {
            if (($offering['active'] ?? false) !== true || ($offering['visibility'] ?? 'catalog') !== 'catalog') continue;
            $id = (string) ($offering['id'] ?? '');
            $name = $offering['name'] ?? null;
            $type = (string) ($offering['type'] ?? '');
            if ($id === '' || !is_array($name) || !isset($name['en'])) continue;
            $needs = is_array($offering['business_needs'] ?? null) ? $offering['business_needs'] : [];
            $industries = is_array($offering['industries'] ?? null) ? $offering['industries'] : [];
            $industryMatch = $industry !== '' && in_array($industry, $industries, true);
            $needMatch = $businessNeed !== '' && in_array($businessNeed, $needs, true);
            if (!$industryMatch && !$needMatch) continue;
            $score = ($industryMatch ? (int) $criteria['industry_weight'] : 0) + ($needMatch ? (int) $criteria['business_need_weight'] : 0);
            $answersWithTaxonomies = $answers + ['industry' => $industry, 'business_need' => $businessNeed];
            $price = self::oneTimePriceMad($offering);
            foreach ($criteria['rules'] as $rule) {
                $field = $rule['field'];
                $expected = $rule['answers'] ?? [$rule['answer']];
                if (!in_array($answersWithTaxonomies[$field] ?? '', $expected, true)) continue;
                $requiredNeeds = $rule['needs'] ?? [];
                if ($requiredNeeds !== [] && array_intersect($requiredNeeds, $needs) === []) continue;
                if (isset($rule['minimum_price_mad']) && ($price === null || $price < $rule['minimum_price_mad'])) continue;
                if (isset($rule['maximum_price_mad']) && ($price === null || $price > $rule['maximum_price_mad'])) continue;
                $score += (int) $rule['points'];
            }
            $ranked[] = ['id' => $id, 'name' => $name, 'label' => (string) ($name['en'] ?? $id), 'type' => $type, 'score' => $score];
        }
        usort($ranked, static fn (array $left, array $right): int => ($right['score'] <=> $left['score']) ?: strcmp($left['label'], $right['label']));
        $limit = max(1, min(20, $limit));
        $representatives = [];
        $selected = [];
        $types = [];
        foreach ($ranked as $item) {
            if (isset($types[$item['type']])) continue;
            $representatives[] = $item;
            $selected[$item['id']] = true;
            $types[$item['type']] = true;
        }
        foreach ($ranked as $item) if (!isset($selected[$item['id']])) $representatives[] = $item;
        return array_slice($representatives, 0, $limit);
    }

    /** @param array<string,mixed> $offering */
    private static function oneTimePriceMad(array $offering): ?float
    {
        foreach (($offering['prices'] ?? []) as $component) {
            if (!is_array($component) || ($component['billing'] ?? '') !== 'one_time') continue;
            $amount = $component['amount_mad'] ?? $component['minimum_mad'] ?? null;
            if (is_numeric($amount)) return (float) $amount;
        }
        return null;
    }
}
