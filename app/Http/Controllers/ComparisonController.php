<?php

namespace App\Http\Controllers;

use App\Domain\Catalog\Enums\ProductStatus;
use App\Domain\Catalog\Models\Product;
use App\Domain\Catalog\Presenters\ProductCardPresenter;
use App\Domain\Catalog\Support\Needs;
use App\Domain\Community\Services\ViewerVotes;
use App\Domain\Discovery\Models\Comparison;
use App\Support\Seo\PageTitle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Side-by-side product comparison (/compare/{a}-vs-{b}[-vs-{c}[-vs-{d}]]).
 * Accepts 2 to 4 unique published product slugs; redirects non-canonical slug orders (301).
 */
class ComparisonController extends Controller
{
    public function index(Request $request): Response|RedirectResponse
    {
        if (($slugs = $this->requestedSlugs($request)) !== []) {
            return redirect()->route('compare.show', ['slugs' => implode('-vs-', $slugs)]);
        }

        $products = Product::query()
            ->where('status', ProductStatus::Published->value)
            ->orderByDesc('votes_count')
            ->orderBy('name')
            ->limit(60)
            ->get(['id', 'name', 'slug', 'tagline', 'logo_path'])
            ->map(fn (Product $p) => [
                'id' => $p->id,
                'name' => $p->name,
                'slug' => $p->slug,
                'tagline' => $p->tagline,
                'logo_url' => ProductCardPresenter::logoUrl($p->logo_path),
            ])
            ->values()
            ->all();

        return Inertia::render('Compare/Index', [
            'products' => $products,
            'max_products' => (int) config('discovery.compare.max', 4),
            'comparisons' => Comparison::query()->public()->with(['productA:id,name,slug', 'productB:id,name,slug'])->latest('published_at')->limit(48)->get()->map->link()->all(),
        ]);
    }

    /**
     * The products named by ?slugs[]=a&slugs[]=b (the shortlist form without JavaScript) or ?ids=1,2 (listing pages), in
     * canonical order. Empty when fewer than two are published.
     *
     * @return list<string>
     */
    private function requestedSlugs(Request $request): array
    {
        $slugs = array_filter((array) $request->query('slugs', []), 'is_string');
        $ids = is_string($request->query('ids')) ? array_filter(explode(',', $request->query('ids')), fn ($id) => preg_match('/^\d{1,9}$/', $id)) : [];
        if ($slugs === [] && $ids === []) {
            return [];
        }
        $found = Product::query()->where('status', ProductStatus::Published->value)
            ->where(fn ($q) => $q->whereIn('slug', $slugs)->orWhereIn('id', $ids))
            ->limit((int) config('discovery.compare.max', 4))->pluck('slug')->all();
        sort($found, SORT_STRING);

        return count($found) >= (int) config('discovery.compare.min', 2) ? $found : [];
    }

    public function show(Request $request, string $slugs): Response|RedirectResponse
    {
        $min = (int) config('discovery.compare.min', 2);
        $max = (int) config('discovery.compare.max', 4);

        $rawSlugs = array_values(array_filter(
            array_map(fn ($s) => strtolower(trim($s)), explode('-vs-', $slugs)),
            fn ($s) => $s !== '',
        ));
        $uniqueSlugs = array_values(array_unique($rawSlugs));

        if (count($uniqueSlugs) < $min || count($uniqueSlugs) > $max) {
            abort(422, "You can compare between {$min} and {$max} products at once.");
        }

        $canonicalSlugs = $uniqueSlugs;
        sort($canonicalSlugs, SORT_STRING);
        $canonicalParam = implode('-vs-', $canonicalSlugs);

        if ($slugs !== $canonicalParam) {
            return redirect()->route('compare.show', ['slugs' => $canonicalParam], 301);
        }

        $products = Product::query()
            ->whereIn('slug', $canonicalSlugs)
            ->where('status', ProductStatus::Published->value)
            ->with(['categories:id,name,slug', 'tags:id,name,slug', 'features:id,product_id,title,description', 'pricingRules', 'facts'])
            ->get()
            ->keyBy('slug');

        if ($products->count() !== count($canonicalSlugs)) {
            abort(404);
        }

        $ordered = collect($canonicalSlugs)->map(fn (string $slug) => $this->formatForCompare($products->get($slug)))->values()->all();

        $saved = ViewerVotes::bookmarkedAmong($request->user(), $products->pluck('id')->all());
        $ordered = array_map(fn (array $p) => $p + ['viewer_bookmarked' => isset($saved[$p['id']])], $ordered);

        $review = $products->count() === 2 ? Comparison::forPair(...$products->pluck('id')->all()) : null;

        return Inertia::render('Compare/Show', [
            'products' => $ordered,
            'need_groups' => Needs::groups(),
            'review' => $review ? ['summary' => $review->summary, 'updated_at' => $review->updated_at->toDateString()] : null,
            // Any pair can be compared, but only reviewed ones have text of their own worth indexing.
            'seo' => self::compareSeo($ordered) + ['canonical' => url("/compare/{$canonicalParam}"), 'noindex' => $review === null],
        ]);
    }

    /** @param  list<array<string, mixed>>  $products  @return array{title: string, description: string} */
    private static function compareSeo(array $products): array
    {
        $names = implode(' vs ', array_column($products, 'name'));

        return [
            'title' => PageTitle::extend(PageTitle::fit("Compare {$names}"), 'Features, pricing and reviews'),
            'description' => "{$names}: compare features, pricing and reviews side by side.",
        ];
    }

    /** @return array<string, mixed> */
    private function formatForCompare(Product $p): array
    {
        $pricing = $p->pricing_model instanceof \BackedEnum ? $p->pricing_model->value : $p->pricing_model;
        $type = $p->product_type instanceof \BackedEnum ? $p->product_type->value : $p->product_type;

        return [
            'id' => $p->id,
            'name' => $p->name,
            'slug' => $p->slug,
            'tagline' => $p->tagline,
            'logo_url' => ProductCardPresenter::logoUrl($p->logo_path),
            'website_url' => ProductCardPresenter::safeUrl($p->website_url),
            'pricing_model' => $pricing !== null && $pricing !== '' && strtolower($pricing) !== 'unknown' ? $pricing : 'Unknown',
            'starting_price' => $p->starting_price,
            'pricing_rules' => $p->pricingRules->map->toEstimatorRule()->values()->all(),
            'facts' => (object) $p->facts->keyBy('key')->map->present()->all(),
            'has_free_tier' => in_array(strtolower((string) $pricing), ['free', 'freemium'], true),
            'tech_stack' => array_values(array_filter((array) ($p->tech_stack ?? []))),
            'indie_tags' => array_values(array_filter((array) ($p->indie_tags ?? []))),
            'product_type' => $type !== null && $type !== '' && strtolower($type) !== 'unknown' ? $type : 'Unknown',
            'votes_count' => (int) $p->votes_count,
            'rating_avg' => $p->reviews_count > 0 && $p->rating_avg !== null ? (float) $p->rating_avg : null,
            'reviews_count' => (int) $p->reviews_count,
            'categories' => $p->categories->map(fn ($c) => ['name' => $c->name, 'slug' => $c->slug])->values()->all(),
            'tags' => $p->tags->map(fn ($t) => ['name' => $t->name, 'slug' => $t->slug])->values()->all(),
            'features' => $p->features->map(fn ($f) => ['id' => $f->id, 'title' => $f->title])->values()->all(),
        ];
    }
}
