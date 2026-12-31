<?php

namespace App\Http\Controllers;

use App\Domain\Admin\Models\AuditLog;
use App\Domain\Catalog\Enums\ProductStatus;
use App\Domain\Catalog\Models\Product;
use App\Domain\Catalog\Presenters\ProductCardPresenter;
use App\Domain\Community\Services\ViewerVotes;
use App\Domain\Discovery\Jobs\SitemapGenerator;
use App\Domain\Discovery\Models\Comparison;
use App\Domain\Discovery\Services\AlternativesFinder;
use App\Domain\Discovery\Services\AlternativeTools;
use App\Support\Seo\PageTitle;
use App\Support\Seo\SeoData;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/** Public alternatives hub (/alternatives), one page per product or tool (/alternatives/{slug}), and admin curation. */
class AlternativesController extends Controller
{
    public function index(): Response
    {
        $products = Product::query()
            ->where('status', ProductStatus::Published->value)
            ->with('categories:id,name,slug')
            ->orderByDesc('votes_count')
            ->orderBy('name')
            ->paginate(24)
            ->through(fn (Product $p) => [
                'id' => $p->id,
                'name' => $p->name,
                'slug' => $p->slug,
                'tagline' => $p->tagline,
                'logo_url' => ProductCardPresenter::logoUrl($p->logo_path),
                'categories' => $p->categories->map(fn ($c) => ['name' => $c->name, 'slug' => $c->slug])->values()->all(),
            ]);

        return Inertia::render('Products/AlternativesIndex', [
            'products' => $products,
            // Every generated tool page, on the first page only.
            'tools' => $products->currentPage() === 1 ? array_map(fn (array $t) => ['name' => $t['name'], 'slug' => $t['slug']], array_values(AlternativeTools::all() + AlternativeTools::curated())) : [],
            'seo' => SeoData::page(Arr::only(config('page_seo')['Products/AlternativesIndex'], ['title', 'description']) + ['canonical' => url('/alternatives')], $products),
        ]);
    }

    /**
     * /alternatives/{slug} for a listed product or a tool that listed products name. Editors' picks come first, then
     * products whose makers name this tool, then the catalogue's own groups of similar tools, then automatic matches. Each says which it is, and a page with automatic
     * matches only is kept out of search engines.
     */
    public function show(Request $request, string $slug, AlternativesFinder $finder): Response|RedirectResponse
    {
        $source = Product::query()->where('slug', $slug)->where('status', ProductStatus::Published->value)->first();
        $limit = (int) config('discovery.alternatives.limit', 12);
        $found = $source ? $finder->for($source, $limit) : collect();

        $name = $source?->name;
        $named = Product::query()
            ->where('status', ProductStatus::Published->value)
            ->whereNotNull('alternatives_to')
            ->when($source, fn ($q) => $q->whereKeyNot($source->id))
            ->with(['categories:id,name,slug', 'tags:id,name,slug'])
            ->orderByDesc('votes_count')->orderByDesc('id')->get()
            ->filter(function (Product $p) use ($slug, &$name): bool {
                foreach (AlternativeTools::links((array) $p->alternatives_to) as $tool) {
                    if ($tool['slug'] === $slug) {
                        $name ??= $tool['name'];

                        return true;
                    }
                }

                return false;
            });

        if ($source === null && $named->isEmpty()) {
            // Product pages used to link "Copy.ai" as copy-ai; its page is copyai.
            $known = AlternativeTools::sameNameSlug($slug);
            abort_if($known === null, 404);

            return redirect("/alternatives/{$known}", 301);
        }

        [$picked, $similar] = $found->partition(fn (Product $p) => (bool) $p->getAttribute('is_curated_alternative'));
        $rows = $picked->isEmpty() ? collect() : DB::table('product_alternatives')->where('product_id', $source->id)->get(['alternative_product_id', 'curated_by', 'reason'])->keyBy('alternative_product_id');
        $reasons = $rows->map(fn ($row) => $row->reason);
        // The starting catalogue groups similar products without an editor: do not call those a pick.
        [$picked, $grouped] = $picked->partition(fn (Product $p) => $rows[$p->id]->curated_by !== null || $rows[$p->id]->reason !== null);
        $cards = collect();
        foreach (['editor' => $picked, 'maker' => $named, 'grouped' => $grouped, 'similar' => $similar] as $match => $products) {
            foreach ($products as $p) {
                $cards[$p->id] ??= ProductCardPresenter::card($p) + [
                    'match' => $match,
                    'is_curated' => $match === 'editor',
                    'reason' => $match === 'editor' ? $reasons[$p->id] ?? null : null,
                    'compare_url' => $source ? Comparison::pathFor($source->slug, $p->slug) : null,
                ];
            }
        }
        $cards = ViewerVotes::mark($cards->values()->all(), $request->user());

        $canonical = url("/alternatives/{$slug}");
        $title = PageTitle::extend(PageTitle::fit("{$name} Alternatives"), 'Compare similar software');

        return Inertia::render('Products/Alternatives', [
            'tool' => ['name' => $name, 'slug' => $slug],
            'product' => $source ? ['name' => $source->name, 'slug' => $source->slug, 'tagline' => $source->tagline, 'logo_url' => ProductCardPresenter::logoUrl($source->logo_path)] : null,
            'alternatives' => $cards,
            'related_tools' => AlternativeTools::related($slug),
            'seo' => [
                'title' => $title,
                'description' => "Software to consider instead of {$name}, with pricing, features and side-by-side comparisons.",
                'canonical' => $canonical,
                'noindex' => $picked->isEmpty() && $named->isEmpty() && $grouped->isEmpty(),
                'breadcrumbs' => [
                    ['name' => 'Home', 'url' => '/'],
                    ['name' => 'Alternatives', 'url' => '/alternatives'],
                    ['name' => "{$name} alternatives", 'url' => "/alternatives/{$slug}"],
                ],
                'json_ld' => $cards === [] ? null : [
                    '@context' => 'https://schema.org',
                    '@type' => 'ItemList',
                    'name' => "{$name} alternatives",
                    'url' => $canonical,
                    'numberOfItems' => count($cards),
                    'itemListElement' => array_map(fn (array $c, int $i) => ['@type' => 'ListItem', 'position' => $i + 1, 'name' => $c['name'], 'url' => url("/software/{$c['slug']}")], $cards, array_keys($cards)),
                ],
            ],
        ]);
    }

    public function pin(Request $request, Product $product): RedirectResponse
    {
        $validated = $request->validate([
            'alternative_product_id' => ['required_without:alternative_slug', 'integer', 'exists:products,id'],
            'alternative_slug' => ['required_without:alternative_product_id', 'string', Rule::exists('products', 'slug')->whereNull('deleted_at')],
            'position' => ['sometimes', 'integer', 'min:0', 'max:999'],
            'reason' => ['nullable', 'string', 'max:300'],
        ], ['alternative_slug.exists' => 'No product has this address.']);

        $altId = (int) ($validated['alternative_product_id'] ?? Product::query()->where('slug', $validated['alternative_slug'])->value('id'));
        if ($altId === $product->id) {
            return back()->withErrors([isset($validated['alternative_product_id']) ? 'alternative_product_id' : 'alternative_slug' => 'A product cannot be an alternative to itself.']);
        }

        DB::table('product_alternatives')->updateOrInsert(
            ['product_id' => $product->id, 'alternative_product_id' => $altId],
            [
                'position' => (int) ($validated['position'] ?? 0),
                'reason' => $validated['reason'] ?? null,
                'curated_by' => $request->user()->id,
                'updated_at' => now(),
                'created_at' => now(),
            ],
        );

        AuditLog::record($request->user(), 'product.alternative_pinned', $product, ['alternative_id' => $altId]);
        SitemapGenerator::markStale();

        return back()->with('toast', ['id' => uniqid('t', true), 'message' => 'Curated alternative pinned.', 'variant' => 'success']);
    }

    public function unpin(Request $request, Product $product, Product $alternative): RedirectResponse
    {
        DB::table('product_alternatives')
            ->where('product_id', $product->id)
            ->where('alternative_product_id', $alternative->id)
            ->delete();

        AuditLog::record($request->user(), 'product.alternative_removed', $product, ['alternative_id' => $alternative->id]);
        SitemapGenerator::markStale();

        return back()->with('toast', ['id' => uniqid('t', true), 'message' => 'Curated alternative removed.', 'variant' => 'success']);
    }
}
