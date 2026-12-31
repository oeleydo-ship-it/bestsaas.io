<?php

namespace App\Http\Controllers;

use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Support\Needs;
use App\Domain\Community\Services\ViewerVotes;
use App\Domain\Discovery\Services\SoftwareFinder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Guided finder: a plain GET form, so an answer can be bookmarked and shared. */
class FinderController extends Controller
{
    public function __invoke(Request $request, SoftwareFinder $finder): Response
    {
        $criteria = SoftwareFinder::criteria($request->query());
        $problems = array_filter([
            'team' => $request->query('team') !== null && $criteria['team'] === null ? 'Enter a whole number from 1 to '.number_format(SoftwareFinder::MAX_TEAM).'.' : null,
            'budget' => $request->query('budget') !== null && $criteria['budget'] === null ? 'Enter a whole number from 0 to '.number_format(SoftwareFinder::MAX_BUDGET).'.' : null,
        ]);
        $asked = $criteria['budget'] !== null || $criteria['needs'] !== [];

        $results = null;
        if ($asked && $problems === []) {
            $results = $finder->find($criteria);
            foreach (['fits', 'check'] as $group) {
                $marked = ViewerVotes::mark(array_column($results[$group], 'product'), $request->user());
                foreach ($marked as $i => $card) {
                    $results[$group][$i]['product'] = $card;
                }
            }
        }

        return Inertia::render('Finder/Index', [
            'criteria' => $criteria,
            'problems' => (object) $problems,
            'results' => $results,
            'categories' => Category::query()->orderBy('sort_order')->orderBy('name')->get(['name', 'slug']),
            'need_groups' => Needs::groups(),
            'currencies' => config('discovery.finder.currencies'),
            'seo' => [
                'title' => 'Software finder: match budget, team and needs',
                'description' => 'Answer three questions and see which software meets your budget, team size and needs, with sources and anything still unknown.',
                'canonical' => url('/finder'),
                'noindex' => $request->query() !== [],
            ],
        ]);
    }
}
