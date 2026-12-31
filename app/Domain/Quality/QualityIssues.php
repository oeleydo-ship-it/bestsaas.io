<?php

namespace App\Domain\Quality;

use App\Domain\Catalog\Enums\ProductStatus;
use App\Domain\Catalog\Models\Product;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/** Finds published listings that need a person's attention. It reads the database only; it opens no links. */
final class QualityIssues
{
    public const LABELS = [
        'pricing_unsourced' => 'Price without a source',
        'pricing_stale' => 'Price check is out of date',
        'facts_stale' => 'Fact check is out of date',
        'link_broken' => 'Broken or missing link',
        'duplicate' => 'Possible duplicate',
    ];

    /** True when `products` row p and row o may be the same product. */
    private const LOOKS_SAME = '(o.website_host = p.website_host OR lower(btrim(o.name)) = lower(btrim(p.name)))';

    /** @return array<string, string> issue => SQL condition on `products` */
    private static function conditions(): array
    {
        $priceLimit = now()->subDays((int) config('quality.pricing_stale_after_days'))->toDateString();
        $factLimit = now()->subDays((int) config('quality.facts_stale_after_days'))->toDateString();
        $rule = 'SELECT 1 FROM product_pricing_rules r WHERE r.product_id = products.id';
        $same = str_replace('p.', 'products.', self::LOOKS_SAME);

        return [
            'pricing_unsourced' => "(EXISTS ({$rule} AND (r.source_url IS NULL OR r.checked_at IS NULL)) OR (btrim(COALESCE(products.starting_price, '')) <> '' AND NOT EXISTS ({$rule})))",
            'pricing_stale' => "EXISTS ({$rule} AND r.checked_at < '{$priceLimit}')",
            'facts_stale' => "EXISTS (SELECT 1 FROM product_facts f WHERE f.product_id = products.id AND f.checked_at < '{$factLimit}')",
            // The newest check of each address decides, and only while the listing still uses that address.
            'link_broken' => "(btrim(COALESCE(products.website_url, '')) = '' OR EXISTS (
                SELECT 1 FROM (SELECT DISTINCT ON (c.url) c.url, c.works FROM product_link_checks c WHERE c.product_id = products.id ORDER BY c.url, c.id DESC) last
                WHERE NOT last.works AND (last.url = products.website_url
                    OR EXISTS ({$rule} AND r.source_url = last.url)
                    OR EXISTS (SELECT 1 FROM product_facts f WHERE f.product_id = products.id AND f.source_url = last.url))))",
            'duplicate' => "EXISTS (SELECT 1 FROM products o WHERE o.id <> products.id AND o.deleted_at IS NULL AND o.status IN ('published', 'pending', 'draft') AND {$same}
                AND NOT EXISTS (SELECT 1 FROM product_duplicate_dismissals d WHERE d.product_a_id = LEAST(o.id, products.id) AND d.product_b_id = GREATEST(o.id, products.id)))",
        ];
    }

    /** @return array<string, int> issue => number of listings */
    public static function counts(): array
    {
        $select = collect(self::conditions())->map(fn (string $sql, string $issue) => "COUNT(*) FILTER (WHERE {$sql}) AS {$issue}")->implode(', ');
        $row = Product::query()->where('status', ProductStatus::Published->value)->toBase()->selectRaw($select)->first();

        return array_map(intval(...), (array) $row);
    }

    /** Published listings with this issue, or with any. Each row has a boolean attribute per issue. */
    public static function query(?string $issue = null): Builder
    {
        $conditions = self::conditions();
        $query = Product::query()->where('status', ProductStatus::Published->value)
            ->select(['products.id', 'products.name', 'products.slug', 'products.website_url', 'products.website_host', 'products.starting_price']);
        foreach ($conditions as $key => $sql) {
            $query->selectRaw("({$sql}) AS {$key}");
        }

        return $query->whereRaw($issue !== null ? $conditions[$issue] : '('.implode(' OR ', $conditions).')')->orderBy('products.name')->orderBy('products.id');
    }

    /** @return list<string> issue keys of a row from query() */
    public static function of(Product $row): array
    {
        return array_values(array_filter(array_keys(self::LABELS), fn (string $k) => (bool) $row->getAttribute($k)));
    }

    /** Listings that look like this one and that nobody has ruled out. @return Collection<int, Product> */
    public static function duplicatesOf(Product $product): Collection
    {
        return Product::query()->whereKeyNot($product->id)
            ->whereIn('status', [ProductStatus::Published->value, ProductStatus::Pending->value, ProductStatus::Draft->value])
            ->where(fn (Builder $q) => $q->whereRaw('lower(btrim(name)) = lower(btrim(?))', [$product->name])
                ->when($product->website_host, fn (Builder $q, string $host) => $q->orWhere('website_host', $host)))
            ->whereNotExists(fn ($q) => $q->from('product_duplicate_dismissals')
                ->whereRaw('product_a_id = LEAST(products.id, ?) AND product_b_id = GREATEST(products.id, ?)', [$product->id, $product->id]))
            ->orderBy('id')->limit(10)->get(['id', 'name', 'slug', 'status', 'website_url']);
    }

    /**
     * Every address the listing relies on, with what the last person to open it saw.
     *
     * @return list<array{url: string, used_for: string, works: ?bool, checked_at: ?string}>
     */
    public static function links(Product $product): array
    {
        $links = [];
        $add = function (?string $url, string $use) use (&$links): void {
            if (filled($url)) {
                $links[$url][] = $use;
            }
        };
        $add($product->website_url, 'Website');
        foreach ($product->pricingRules()->get(['plan', 'source_url']) as $r) {
            $add($r->source_url, "Price: {$r->plan}");
        }
        foreach ($product->facts()->get(['key', 'source_url']) as $f) {
            $add($f->source_url, 'Facts');
        }
        $last = DB::table('product_link_checks')->where('product_id', $product->id)->orderBy('id')->get()->keyBy('url');

        return array_map(fn (string $url, array $uses) => [
            'url' => $url,
            'used_for' => implode(', ', array_unique($uses)),
            'works' => isset($last[$url]) ? (bool) $last[$url]->works : null,
            'checked_at' => isset($last[$url]) ? substr($last[$url]->created_at, 0, 10) : null,
        ], array_keys($links), $links);
    }
}
