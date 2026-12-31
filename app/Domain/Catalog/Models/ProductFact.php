<?php

namespace App\Domain\Catalog\Models;

use App\Domain\Catalog\Presenters\ProductCardPresenter;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** A checked yes/no answer to one need, with where and when it was checked. A missing row means "not known". */
#[Fillable(['product_id', 'key', 'supported', 'note', 'source_url', 'checked_at', 'checked_by'])]
class ProductFact extends Model
{
    protected function casts(): array
    {
        return ['supported' => 'boolean', 'checked_at' => 'immutable_date'];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /** @return array{supported: bool, note: ?string, source_url: ?string, checked_at: string} */
    public function present(): array
    {
        return [
            'supported' => $this->supported,
            'note' => $this->note,
            'source_url' => ProductCardPresenter::safeUrl($this->source_url),
            'checked_at' => $this->checked_at->toDateString(),
        ];
    }
}
