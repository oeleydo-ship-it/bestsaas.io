<?php

namespace App\Http\Controllers;

use App\Domain\Billing\Services\SponsoredPlacementService;
use App\Domain\Catalog\Services\HomeFeed;
use App\Domain\Community\Services\ViewerVotes;
use App\Domain\Content\Models\BlogPost;
use App\Domain\Discovery\Models\Comparison;
use App\Domain\Discovery\Services\AlternativeTools;
use App\Domain\Search\Services\SearchLogger;
use App\Support\Seo\SeoMeta;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class HomeController extends Controller
{
    public function __invoke(Request $request, SeoMeta $seo): Response
    {
        // The feed is cached for everyone; what this visitor voted for and saved is layered on top.
        $feed = HomeFeed::build();
        $marked = ViewerVotes::markGroups(['featured' => array_slice($feed['featured'], 0, 6), 'recent' => $feed['recent']], $request->user());

        $defaults = $seo->defaults();
        $listed = collect([...$marked['featured'], ...$marked['recent']])->unique('id')->take(10)->values();

        return Inertia::render('Home', [
            'feed' => ['featured' => $marked['featured'], 'recent' => $marked['recent'], 'categories' => $feed['categories']],
            'comparisons' => Comparison::query()->public()->with(['productA:id,name,slug', 'productB:id,name,slug'])
                ->latest('published_at')->limit(6)->get()->map->link()->all(),
            'alternatives' => array_slice(array_map(
                fn (array $t) => ['name' => $t['name'], 'slug' => $t['slug']],
                array_values(AlternativeTools::curated() + AlternativeTools::all()),
            ), 0, 8),
            'posts' => BlogPost::query()->published()->latest('published_at')->limit(3)->get(['title', 'slug', 'excerpt', 'published_at'])
                ->map(fn (BlogPost $p) => ['title' => $p->title, 'slug' => $p->slug, 'excerpt' => $p->excerpt, 'published_at' => $p->published_at?->toDateString()])->all(),
            // Real top queries once there are enough of them (SearchLogger), else the static defaults.
            'popularSearches' => SearchLogger::popularOrDefault(),
            // Paid placements stay in their own labelled section; empty when monetization is off.
            'sponsored' => SponsoredPlacementService::activeForSlot('home', 3),
            'seo' => [
                'title' => $defaults['title'],
                'description' => $defaults['description'],
                'og_image' => $defaults['image'],
                'canonical' => url('/'),
                'item_list' => $listed->map(fn (array $p, int $i) => [
                    '@type' => 'ListItem',
                    'position' => $i + 1,
                    'name' => $p['name'],
                    'url' => url('/software/'.$p['slug']),
                ])->all(),
            ],
        ]);
    }
}
