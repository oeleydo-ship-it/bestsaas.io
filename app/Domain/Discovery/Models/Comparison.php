<?php

namespace App\Domain\Discovery\Models;

use App\Domain\Catalog\Enums\ProductStatus;
use App\Domain\Catalog\Models\Product;
use App\Domain\Discovery\Jobs\SitemapGenerator;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A comparison an editor has written and reviewed. Any other pair still works, but is kept out of search engines. */
#[Fillable(['product_a_id', 'product_b_id', 'summary', 'published_at', 'reviewed_by'])]
class Comparison extends Model
{
    protected function casts(): array
    {
        return ['published_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::saved(fn () => SitemapGenerator::markStale());
        static::deleted(fn () => SitemapGenerator::markStale());
    }

    public function productA(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_a_id');
    }

    public function productB(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'product_b_id');
    }

    /** Published, and both products are still public. */
    public function scopePublic(Builder $query): void
    {
        $public = fn (Builder $q) => $q->where('status', ProductStatus::Published->value);
        $query->whereNotNull('published_at')->whereHas('productA', $public)->whereHas('productB', $public);
    }

    public static function forPair(int $one, int $two): ?self
    {
        return self::query()->public()->where('product_a_id', min($one, $two))->where('product_b_id', max($one, $two))->first();
    }

    /** Needs productA and productB loaded. */
    public function path(): string
    {
        return self::pathFor($this->productA->slug, $this->productB->slug);
    }

    /** The one address of a pair, whichever way round it is asked for. */
    public static function pathFor(string ...$slugs): string
    {
        sort($slugs, SORT_STRING);

        return '/compare/'.implode('-vs-', $slugs);
    }

    /** @return array{name: string, href: string, summary: string} */
    public function link(): array
    {
        $names = [$this->productA->slug => $this->productA->name, $this->productB->slug => $this->productB->name];
        ksort($names, SORT_STRING);

        return ['name' => implode(' vs ', $names), 'href' => $this->path(), 'summary' => $this->summary];
    }
}
