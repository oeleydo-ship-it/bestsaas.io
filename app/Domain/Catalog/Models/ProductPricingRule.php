<?php

namespace App\Domain\Catalog\Models;

use App\Domain\Catalog\Presenters\ProductCardPresenter;
use Database\Factories\ProductPricingRuleFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** One plan's list price for one billing period, with where and when it was checked. Null means "not known". */
#[Fillable(['product_id', 'plan', 'kind', 'interval', 'amount_minor', 'currency', 'min_seats', 'max_seats', 'source_url', 'checked_at', 'sort_order'])]
class ProductPricingRule extends Model
{
    /** @use HasFactory<ProductPricingRuleFactory> */
    use HasFactory;

    protected static function newFactory(): ProductPricingRuleFactory
    {
        return ProductPricingRuleFactory::new();
    }

    protected function casts(): array
    {
        return [
            'amount_minor' => 'integer',
            'min_seats' => 'integer',
            'max_seats' => 'integer',
            'checked_at' => 'immutable_date',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * The PricingRule shape of resources/js/lib/costEstimate.ts, which does the calculation.
     *
     * @return array<string, mixed>
     */
    public function toEstimatorRule(): array
    {
        return [
            ...$this->only(['id', 'plan', 'kind', 'interval', 'amount_minor', 'currency', 'min_seats', 'max_seats']),
            'source_url' => ProductCardPresenter::safeUrl($this->source_url),
            'checked_at' => $this->checked_at?->toDateString(),
        ];
    }
}
