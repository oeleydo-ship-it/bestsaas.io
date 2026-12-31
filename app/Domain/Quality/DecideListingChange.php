<?php

namespace App\Domain\Quality;

use App\Domain\Admin\Models\AuditLog;
use App\Domain\Catalog\Models\Product;
use App\Domain\Owner\Models\ProductEditRequest;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Publishes or turns down a proposed change, once. Who may decide is ProductEditRequestPolicy's job. */
final class DecideListingChange
{
    public function approve(User $reviewer, ProductEditRequest $request, ?string $notes = null): void
    {
        $this->decide($reviewer, $request, 'approved', $notes, function (Product $product, ProductEditRequest $r) {
            $live = ListingData::of($product);
            foreach ($r->before ?? [] as $section => $value) {
                if (! ListingData::same($value, $live[$section])) {
                    throw ValidationException::withMessages(['decision' => 'The listing has changed since this was proposed. Reject this change and propose it again from the current listing.']);
                }
            }
            $this->apply($product, $r);
        });
    }

    public function reject(User $reviewer, ProductEditRequest $request, string $notes): void
    {
        $this->decide($reviewer, $request, 'rejected', $notes, fn () => null);
    }

    private function decide(User $reviewer, ProductEditRequest $request, string $status, ?string $notes, \Closure $then): void
    {
        DB::transaction(function () use ($reviewer, $request, $status, $notes, $then) {
            $locked = ProductEditRequest::query()->lockForUpdate()->findOrFail($request->id);
            if ($locked->status !== 'pending') {
                throw ValidationException::withMessages(['decision' => "This change was already {$locked->status}."]);
            }
            $product = Product::query()->lockForUpdate()->find($locked->product_id);
            if ($product === null) {
                throw ValidationException::withMessages(['decision' => 'This listing has been deleted.']);
            }

            $then($product, $locked);

            $locked->update(['status' => $status, 'reviewed_by' => $reviewer->id, 'reviewed_at' => now(), 'review_notes' => $notes]);
            AuditLog::record($reviewer, "product.edit_{$status}", $product, ['edit_request_id' => $locked->id, 'fields' => array_keys($locked->proposed_changes)]);
        });
    }

    private function apply(Product $product, ProductEditRequest $request): void
    {
        $changes = $request->proposed_changes;

        if (array_key_exists('pricing_rules', $changes)) {
            $product->pricingRules()->delete();
            foreach ($changes['pricing_rules'] as $i => $rule) {
                $product->pricingRules()->create($rule + ['sort_order' => $i]);
            }
        }
        if (array_key_exists('facts', $changes)) {
            $product->facts()->whereNotIn('key', array_keys($changes['facts']))->delete();
            foreach ($changes['facts'] as $key => $fact) {
                $product->facts()->updateOrCreate(['key' => $key], $fact + ['checked_by' => $request->user_id]);
            }
        }

        $product->forceFill(array_intersect_key($changes, array_flip(['name', 'website_url', 'pricing_model', 'editorial'])));
        // Prices and facts are part of the page, so the sitemap date and "recently updated" move with them.
        $product->forceFill(['content_updated_at' => now(), 'last_activity_at' => now()])->save();
    }
}
