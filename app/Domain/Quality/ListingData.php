<?php

namespace App\Domain\Quality;

use App\Domain\Catalog\Models\Product;
use App\Domain\Catalog\Models\ProductFact;
use App\Domain\Catalog\Models\ProductPricingRule;
use App\Domain\Catalog\Support\Needs;

/** The parts of a listing that change only after review, in one comparable form. */
final class ListingData
{
    public const SECTIONS = ['name', 'website_url', 'pricing_model', 'pricing_rules', 'facts', 'editorial'];

    /** @return array{name: string, website_url: ?string, pricing_model: ?string, pricing_rules: list<array<string, mixed>>, facts: array<string, array<string, mixed>>, editorial: ?array<string, mixed>} */
    public static function of(Product $product): array
    {
        return [
            'name' => $product->name,
            'website_url' => $product->website_url,
            'pricing_model' => $product->pricing_model,
            'pricing_rules' => $product->pricingRules()->get()->map(fn (ProductPricingRule $r) => [
                ...$r->only(['plan', 'kind', 'interval', 'amount_minor', 'currency', 'min_seats', 'max_seats', 'source_url']),
                'checked_at' => $r->checked_at?->toDateString(),
            ])->values()->all(),
            'facts' => $product->facts()->orderBy('key')->get()->mapWithKeys(fn (ProductFact $f) => [
                $f->key => [...$f->only(['supported', 'note', 'source_url']), 'checked_at' => $f->checked_at->toDateString()],
            ])->all(),
            'editorial' => $product->editorial,
        ];
    }

    /** Key order and types do not matter, so values read back from JSON compare equal. */
    public static function same(mixed $a, mixed $b): bool
    {
        return self::canonical($a) === self::canonical($b);
    }

    private static function canonical(mixed $value): string
    {
        $sort = function (mixed $v) use (&$sort): mixed {
            if (! is_array($v)) {
                return $v;
            }
            $v = array_map($sort, $v);
            if (! array_is_list($v)) {
                ksort($v);
            }

            return $v;
        };

        return json_encode($sort($value), JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    /**
     * One row per value that differs, in words a reviewer can check. Null means "not there".
     *
     * @param  array<string, mixed>  $before
     * @param  array<string, mixed>  $after  only the sections being changed
     * @return list<array{label: string, before: ?string, after: ?string}>
     */
    public static function diff(array $before, array $after): array
    {
        $rows = [];
        foreach ($after as $section => $value) {
            $old = self::describe($section, $before[$section] ?? null);
            $new = self::describe($section, $value);
            foreach (array_keys($old + $new) as $label) {
                if (($old[$label] ?? null) !== ($new[$label] ?? null)) {
                    $rows[] = ['label' => $label, 'before' => $old[$label] ?? null, 'after' => $new[$label] ?? null];
                }
            }
        }

        return $rows;
    }

    /** @return array<string, string> label => text */
    private static function describe(string $section, mixed $value): array
    {
        if ($value === null || $value === '' || $value === []) {
            return [];
        }

        return match ($section) {
            'name' => ['Name' => (string) $value],
            'website_url' => ['Website' => (string) $value],
            'pricing_model' => ['Pricing model' => str_replace('_', ' ', (string) $value)],
            'pricing_rules' => self::describePrices($value),
            'facts' => self::describeFacts($value),
            'editorial' => self::describeEditorial($value),
            default => [],
        };
    }

    /** @param  list<array<string, mixed>>  $rules  @return array<string, string> */
    private static function describePrices(array $rules): array
    {
        $rows = [];
        foreach ($rules as $r) {
            $period = $r['interval'] ? " per {$r['interval']}" : '';
            $price = match (true) {
                $r['kind'] === 'free' => 'Free',
                $r['kind'] === 'custom' => 'Custom price',
                $r['amount_minor'] === null => 'Price not known',
                default => $r['currency'].' '.number_format($r['amount_minor'] / 100, 2).($r['kind'] === 'per_seat' ? ' per person' : '').$period,
            };
            $seats = array_filter([$r['min_seats'] ? "at least {$r['min_seats']} people" : null, $r['max_seats'] ? "at most {$r['max_seats']} people" : null]);
            $rows["Price: {$r['plan']}".($r['interval'] ? ", {$r['interval']}ly" : '')] = implode('; ', [$price, ...$seats, self::source($r)]);
        }

        return $rows;
    }

    /** @param  array<string, array<string, mixed>>  $facts  @return array<string, string> */
    private static function describeFacts(array $facts): array
    {
        $labels = Needs::labels();
        $rows = [];
        foreach ($facts as $key => $f) {
            $rows[$labels[$key] ?? $key] = implode('; ', array_filter([$f['supported'] ? 'Yes' : 'No', $f['note'], self::source($f)]));
        }

        return $rows;
    }

    /** @param  array<string, mixed>  $view  @return array<string, string> */
    private static function describeEditorial(array $view): array
    {
        $rows = array_filter([
            'Best for' => $view['best_for'] ?? '',
            'Pros' => implode("\n", $view['pros'] ?? []),
            'Cons' => implode("\n", $view['cons'] ?? []),
        ]);
        foreach ($view['faq'] ?? [] as $q) {
            $rows["Question: {$q['question']}"] = $q['answer'];
        }

        return $rows;
    }

    /** @param  array<string, mixed>  $row */
    private static function source(array $row): string
    {
        return ($row['source_url'] ? "source {$row['source_url']}" : 'no source').($row['checked_at'] ? ", checked {$row['checked_at']}" : ', never checked');
    }
}
