<?php

namespace App\Http\Controllers;

use App\Domain\Catalog\Models\Product;
use App\Domain\Catalog\Services\HomeFeed;
use App\Domain\Discovery\Services\Shortlist;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Private bookmarks; guests get a session list instead. Both verbs are idempotent and answer {bookmarked}.
 * Only published products can be saved.
 */
class BookmarkController extends Controller
{
    public function store(Request $request, string $slug, Shortlist $shortlist): JsonResponse
    {
        $product = HomeFeed::published()->where('slug', $slug)->firstOrFail();
        if (! $shortlist->add($product, $request->user(), $request->session())) {
            return response()->json(['message' => 'You can save '.Shortlist::GUEST_MAX.' products without an account. Remove one, or sign in to save more.'], 422);
        }

        return response()->json(['bookmarked' => true]);
    }

    /** A product that was unpublished since can still be un-saved. */
    public function destroy(Request $request, string $slug, Shortlist $shortlist): JsonResponse
    {
        $product = Product::withTrashed()->where('slug', $slug)->firstOrFail();
        $shortlist->remove($product, $request->user(), $request->session());

        return response()->json(['bookmarked' => false]);
    }
}
