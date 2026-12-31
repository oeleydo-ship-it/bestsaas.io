<?php

namespace App\Domain\Discovery\Services;

use App\Domain\Catalog\Models\Product;
use App\Domain\Catalog\Presenters\ProductCardPresenter;
use App\Domain\Catalog\Services\HomeFeed;
use App\Domain\Catalog\Support\Needs;

/**
 * The guided finder. Every requirement ends as met, not met or not known for a product, from sourced facts and prices
 * only. "Not known" is never counted as met and never hides a product: those products are listed separately.
 */
final class SoftwareFinder
{
    public const MAX_TEAM = 10_000;

    public const MAX_BUDGET = 1_000_000;

    public const SHOWN = 24;

    /**
     * Supported, valid values only.
     *
     * @return array{category: ?string, team: ?int, budget: ?int, currency: string, needs: list<string>}
     */
    public static function criteria(array $input): array
    {
        $int = function (mixed $v, int $min, int $max): ?int {
            $v = is_string($v) || is_int($v) ? trim((string) $v) : '';

            return preg_match('/^\d{1,7}$/', $v) && (int) $v >= $min && (int) $v <= $max ? (int) $v : null;
        };
        $needs = array_filter((array) ($input['needs'] ?? []), 'is_string');

        return [
            'category' => is_string($input['category'] ?? null) && preg_match('/^[a-z0-9-]{1,100}$/', $input['category']) ? $input['category'] : null,
            'team' => $int($input['team'] ?? null, 1, self::MAX_TEAM),
            'budget' => $int($input['budget'] ?? null, 0, self::MAX_BUDGET),
            'currency' => in_array($input['currency'] ?? null, config('discovery.finder.currencies'), true) ? $input['currency'] : config('discovery.finder.currencies')[0],
            'needs' => array_values(array_intersect(array_keys(Needs::labels()), $needs)),
        ];
    }

    /**
     * @param  array{category: ?string, team: ?int, budget: ?int, currency: string, needs: list<string>}  $criteria
     * @return array{fits: list<array>, check: list<array>, fits_count: int, check_count: int, excluded_count: int}
     */
    public function find(array $criteria): array
    {
        $products = HomeFeed::published()
            ->when($criteria['category'], fn ($q, $slug) => $q->whereHas('categories', fn ($c) => $c->where('categories.slug', $slug)))
            ->with(['categories:id,name,slug', 'facts', 'pricingRules'])
            ->orderBy('name')
            ->orderBy('id');

        $out = ['fits' => [], 'check' => [], 'fits_count' => 0, 'check_count' => 0, 'excluded_count' => 0];
        foreach ($products->lazy(200) as $product) {
            $checks = $this->check($product, $criteria);
            $statuses = array_column($checks, 'status');
            $group = in_array('no', $statuses, true) ? 'excluded' : (in_array('unknown', $statuses, true) ? 'check' : 'fits');
            $out["{$group}_count"]++;
            if ($group !== 'excluded') {
                $out[$group][] = ['product' => $product, 'checks' => $checks, 'unknown' => count(array_keys($statuses, 'unknown', true))];
            }
        }
        // Fewest open questions first; the sort is stable, so names stay alphabetical.
        usort($out['check'], fn ($a, $b) => $a['unknown'] <=> $b['unknown']);
        foreach (['fits', 'check'] as $group) {
            $out[$group] = array_map(
                fn ($row) => ['product' => ProductCardPresenter::card($row['product']), 'checks' => $row['checks']],
                array_slice($out[$group], 0, self::SHOWN),
            );
        }

        return $out;
    }

    /** @return list<array{label: string, status: 'yes'|'no'|'unknown', detail: string, source_url: ?string, checked_at: ?string}> */
    private function check(Product $product, array $criteria): array
    {
        $checks = [];
        if ($criteria['budget'] !== null) {
            $checks[] = $this->budget($product, $criteria);
        }

        $facts = $product->facts->keyBy('key');
        $labels = Needs::labels();
        foreach ($criteria['needs'] as $key) {
            $fact = $facts->get($key)?->present();
            $checks[] = [
                'label' => $labels[$key],
                'status' => $fact === null ? 'unknown' : ($fact['supported'] ? 'yes' : 'no'),
                'detail' => $fact['note'] ?? '',
                'source_url' => $fact['source_url'] ?? null,
                'checked_at' => $fact['checked_at'] ?? null,
            ];
        }

        return $checks;
    }

    private function budget(Product $product, array $criteria): array
    {
        $team = $criteria['team'] ?? 1;
        $cost = MonthlyCost::lowest($product->pricingRules, $team, now());
        $check = ['label' => 'Budget', 'source_url' => $cost['source_url'] ?? null, 'checked_at' => $cost['checked_at'] ?? null];
        if ($cost === null) {
            return $check + ['status' => 'unknown', 'detail' => 'No sourced monthly price for this team size.'];
        }
        if ($cost['amount_minor'] === 0) {
            return $check + ['status' => 'yes', 'detail' => "{$cost['plan']}: free for this team size."];
        }

        // Every currency offered in the finder has two decimals.
        $price = $cost['currency'].' '.number_format($cost['amount_minor'] / 100, 2).' per month';
        if ($cost['currency'] !== $criteria['currency']) {
            return $check + ['status' => 'unknown', 'detail' => "{$cost['plan']}: {$price}. Not converted to {$criteria['currency']}."];
        }

        return $check + ['status' => $cost['amount_minor'] <= $criteria['budget'] * 100 ? 'yes' : 'no', 'detail' => "{$cost['plan']}: {$price}."];
    }
}
