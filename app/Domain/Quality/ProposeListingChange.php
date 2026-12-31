<?php

namespace App\Domain\Quality;

use App\Domain\Admin\Models\AuditLog;
use App\Domain\Catalog\Models\Product;
use App\Domain\Owner\Models\ProductEditRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/** Stores a change for review. The live listing is not touched. */
final class ProposeListingChange
{
    /**
     * @param  array<string, mixed>  $sections  section (ListingData::SECTIONS) => complete new value
     * @return ?ProductEditRequest null when nothing differs from the live listing
     */
    public function handle(User $actor, Product $product, array $sections, ?string $reason = null): ?ProductEditRequest
    {
        return DB::transaction(function () use ($actor, $product, $sections, $reason) {
            $live = ListingData::of(Product::query()->lockForUpdate()->findOrFail($product->id));
            $changed = array_filter(
                array_intersect_key($sections, array_flip(ListingData::SECTIONS)),
                fn (mixed $value, string $section) => ! ListingData::same($value, $live[$section]),
                ARRAY_FILTER_USE_BOTH,
            );
            if ($changed === []) {
                return null;
            }

            $request = ProductEditRequest::query()->create([
                'product_id' => $product->id,
                'user_id' => $actor->id,
                'status' => 'pending',
                'proposed_changes' => $changed,
                'before' => array_intersect_key($live, $changed),
                'reason' => $reason,
            ]);
            AuditLog::record($actor, 'product.edit_requested', $product, ['edit_request_id' => $request->id, 'fields' => array_keys($changed)]);

            return $request;
        });
    }
}
