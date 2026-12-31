<?php

namespace App\Http\Controllers;

use App\Domain\Catalog\Presenters\ProductCardPresenter;
use App\Domain\Community\Services\ViewerVotes;
use App\Domain\Discovery\Services\Shortlist;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** The visitor's own saved products, ready to compare. Works without an account. */
class ShortlistController extends Controller
{
    public function __invoke(Request $request, Shortlist $shortlist): Response
    {
        $cards = $shortlist->products($request->user(), $request->session())->map(fn ($p) => ProductCardPresenter::card($p))->all();

        return Inertia::render('Shortlist/Index', [
            'products' => ViewerVotes::mark($cards, $request->user()),
            'max_compare' => (int) config('discovery.compare.max'),
            'seo' => ['title' => 'Your shortlist', 'description' => 'The software you saved, ready to compare side by side.', 'canonical' => url('/shortlist'), 'noindex' => true],
        ]);
    }
}
