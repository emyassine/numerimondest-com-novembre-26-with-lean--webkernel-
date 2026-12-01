<?php declare(strict_types=1);

namespace Numerimondes\Offerings\Pricing;

use InvalidArgumentException;

/** Resolves the partner share of an authoritative customer price. */
final class PartnerSettlementPolicy
{
    /** @return array{partner_remuneration_mad:float,numerimondes_revenue_mad:float} */
    public static function resolve(array $partner, string $offeringId, float $customerPriceMad): array
    {
        $rule = $partner['settlement_rules'][$offeringId] ?? $partner['settlement_default'] ?? ['mode' => 'share_percent', 'partner_share_percent' => 0];
        self::validateRule(is_array($rule) ? $rule : []);
        if (!is_finite($customerPriceMad) || $customerPriceMad < 0) {
            throw new InvalidArgumentException('Customer prices must be finite and non-negative.');
        }
        $remuneration = round($customerPriceMad * (float) $rule['partner_share_percent'] / 100, 2);
        return ['partner_remuneration_mad' => $remuneration, 'numerimondes_revenue_mad' => round($customerPriceMad - $remuneration, 2)];
    }

    /** @param array<string,mixed> $rule */
    public static function validateRule(array $rule): void
    {
        if (array_diff(array_keys($rule), ['mode', 'partner_share_percent']) !== []
            || ($rule['mode'] ?? null) !== 'share_percent'
            || !is_numeric($rule['partner_share_percent'] ?? null)
            || !is_finite((float) $rule['partner_share_percent'])
            || (float) $rule['partner_share_percent'] < 0
            || (float) $rule['partner_share_percent'] > 100) {
            throw new InvalidArgumentException('Settlement rules require a share_percent from 0 to 100.');
        }
    }
}
