<?php

namespace App\Domain\Discovery\Services;

use App\Domain\Catalog\Models\ProductPricingRule;
use Carbon\CarbonInterface;

/**
 * The lowest known monthly list price for a team. Follows the same rules as resources/js/lib/costEstimate.ts
 * (tests/fixtures/monthly-cost.json checks both): unsourced, custom and yearly-only prices are never turned into a
 * monthly figure, and currencies are never converted.
 */
final class MonthlyCost
{
    /**
     * @param  iterable<ProductPricingRule>  $rules
     * @return array{amount_minor: int, currency: ?string, plan: string, source_url: string, checked_at: string}|null null when not known
     */
    public static function lowest(iterable $rules, int $teamSize, CarbonInterface $today): ?array
    {
        $known = [];
        foreach ($rules as $rule) {
            $r = $rule->toEstimatorRule();
            if ($r['source_url'] === null || $r['checked_at'] === null || $r['checked_at'] > $today->toDateString()
                || ($r['max_seats'] !== null && $teamSize > $r['max_seats'])) {
                continue;
            }
            $amount = match (true) {
                $r['kind'] === 'free' => 0,
                $r['interval'] !== 'month' || ! $r['amount_minor'] || ! preg_match('/^[A-Z]{3}$/', (string) $r['currency']) => null,
                $r['kind'] === 'flat' => $r['amount_minor'],
                $r['kind'] === 'per_seat' => $r['amount_minor'] * max($teamSize, $r['min_seats'] ?? 1),
                default => null,
            };
            if ($amount !== null) {
                $known[] = ['amount_minor' => $amount, 'currency' => $r['currency'], 'plan' => $r['plan'], 'source_url' => $r['source_url'], 'checked_at' => $r['checked_at']];
            }
        }
        usort($known, fn ($a, $b) => $a['amount_minor'] <=> $b['amount_minor']);
        $currencies = array_unique(array_column(array_filter($known, fn ($k) => $k['amount_minor'] > 0), 'currency'));

        return $known !== [] && ($known[0]['amount_minor'] === 0 || count($currencies) === 1) ? $known[0] : null;
    }
}
