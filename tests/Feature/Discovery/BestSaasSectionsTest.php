<?php

use App\Domain\Catalog\Models\Product;
use App\Domain\Content\Services\FooterNavigation;
use App\Domain\Discovery\Jobs\SitemapGenerator;
use App\Support\LegacySections;
use Inertia\Testing\AssertableInertia as Assert;

/*
| The rest of the suite runs with the inherited sections on (phpunit.xml), so their code stays covered.
| These tests use the setting BestSaaS ships with.
*/
beforeEach(fn () => config(['legacy.enabled' => false]));

it('answers 404 for every inherited section', function (string $path) {
    $this->get($path)->assertNotFound();
    $this->actingAs(roleUser('super_admin'))->get($path)->assertNotFound();
})->with(['/forum', '/forum/create', '/launches', '/collections', '/deals', '/random', '/tools', '/pricing', '/newsletter/sponsor', '/owner/social-proof', '/dashboard/billing', '/admin/forum', '/admin/launches', '/admin/payments']);

it('keeps the pages of BestSaaS open', function (string $path) {
    $this->get($path)->assertOk();
})->with(['/', '/software', '/finder', '/shortlist', '/compare', '/alternatives', '/categories', '/blog', '/about', '/contact', '/search']);

it('does not link to a hidden section from the server HTML of any public page', function (string $path) {
    Product::factory()->published()->create(['slug' => 'box', 'name' => 'Box']);
    preg_match_all('/<a\s[^>]*href="([^"]+)"/', $this->get($path)->assertOk()->getContent(), $links);

    expect($links[1])->not->toBeEmpty();
    expect(array_values(array_filter($links[1], LegacySections::hides(...))))->toBe([]);
})->with(['/', '/software', '/software/box', '/compare', '/alternatives', '/alternatives/box', '/categories', '/about']);

it('leaves hidden sections out of the footer and the sitemap', function () {
    $footer = collect(app(FooterNavigation::class)->current()['columns'])->pluck('links')->flatten(1)->pluck('href');
    expect($footer->filter(LegacySections::hides(...))->all())->toBe([]);

    SitemapGenerator::markStale();
    $xml = $this->get('/sitemap.xml')->assertOk()->getContent();
    preg_match_all('#<loc>([^<]+)</loc>#', $xml, $locs);
    $urls = collect($locs[1])->flatMap(function (string $loc) {
        if (! str_ends_with($loc, '.xml')) {
            return [$loc];
        }
        preg_match_all('#<loc>([^<]+)</loc>#', $this->get(parse_url($loc, PHP_URL_PATH))->getContent(), $m);

        return $m[1];
    });
    expect($urls->all())->toContain(url('/finder'))
        ->and($urls->filter(LegacySections::hides(...))->all())->toBe([]);
});

it('loads no votes, comments or forum thread on a product page', function () {
    $product = Product::factory()->published()->create();

    $this->get("/software/{$product->slug}")->assertInertia(fn (Assert $page) => $page
        ->component('Products/Show')
        ->where('comments', [])->where('changelogs', [])->where('linked_forum_thread', null)
        ->has('need_groups')->has('hidden_sections'));
});
