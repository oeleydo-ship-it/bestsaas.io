<?php

use App\Domain\Catalog\Models\Product;
use App\Domain\Discovery\Models\Comparison;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    [$this->a, $this->b] = [
        Product::factory()->published()->create(['name' => 'Alpha', 'slug' => 'alpha']),
        Product::factory()->published()->create(['name' => 'Beta', 'slug' => 'beta']),
    ];
});

function reviewed(Product $a, Product $b, array $with = []): Comparison
{
    return Comparison::create($with + [
        'product_a_id' => min($a->id, $b->id), 'product_b_id' => max($a->id, $b->id),
        'summary' => 'Alpha suits small teams; Beta suits larger ones.', 'published_at' => now(),
    ]);
}

it('keeps a pair nobody has reviewed out of search engines', function () {
    $this->get('/compare/alpha-vs-beta')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Compare/Show')->where('review', null)->where('seo.noindex', true));

    reviewed($this->a, $this->b, ['published_at' => null]);
    $this->get('/compare/alpha-vs-beta')->assertInertia(fn (Assert $page) => $page->where('review', null)->where('seo.noindex', true));
});

it('indexes a published comparison at one address and links to it', function () {
    reviewed($this->b, $this->a);

    $this->get('/compare/alpha-vs-beta')->assertInertia(fn (Assert $page) => $page
        ->where('review.summary', 'Alpha suits small teams; Beta suits larger ones.')
        ->where('seo.noindex', false)->where('seo.canonical', url('/compare/alpha-vs-beta')));
    $this->get('/compare/beta-vs-alpha')->assertRedirect('/compare/alpha-vs-beta')->assertStatus(301);

    foreach (['/', '/compare'] as $page) {
        $this->get($page)->assertInertia(fn (Assert $p) => $p
            ->where('comparisons.0.name', 'Alpha vs Beta')->where('comparisons.0.href', '/compare/alpha-vs-beta'));
    }
});

it('withdraws a comparison when one of its products is no longer public', function () {
    reviewed($this->a, $this->b);
    $this->b->delete();

    $this->get('/compare/alpha-vs-beta')->assertNotFound();
    $this->get('/compare')->assertInertia(fn (Assert $page) => $page->where('comparisons', []));
});

it('shows sourced facts and leaves unknown ones out', function () {
    $this->a->facts()->create(['key' => 'sso', 'supported' => false, 'source_url' => 'https://alpha.example/security', 'checked_at' => '2026-12-01']);

    $this->get('/compare/alpha-vs-beta')->assertInertia(fn (Assert $page) => $page
        ->where('products.0.facts.sso.supported', false)
        ->where('products.0.facts.sso.source_url', 'https://alpha.example/security')
        ->where('products.0.facts.sso.checked_at', '2026-12-01')
        ->missing('products.1.facts.sso'));
});

it('turns chosen products into the canonical address, and explains when there are too few', function () {
    $this->get('/compare?slugs[]=beta&slugs[]=alpha')->assertRedirect('/compare/alpha-vs-beta');
    $this->get("/compare?ids={$this->b->id},{$this->a->id}")->assertRedirect('/compare/alpha-vs-beta');
    $this->get('/compare?slugs[]=alpha')->assertOk()->assertInertia(fn (Assert $page) => $page->component('Compare/Index'));
});
