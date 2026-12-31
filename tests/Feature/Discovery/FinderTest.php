<?php

use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\Product;
use Inertia\Testing\AssertableInertia as Assert;

/** A published product with facts [key => supported] and an optional sourced monthly price per person. */
function findable(string $name, array $facts = [], ?int $perSeat = null, string $currency = 'USD'): Product
{
    $product = Product::factory()->published()->create(['name' => $name, 'slug' => str($name)->slug()]);
    $source = ['source_url' => 'https://'.str($name)->slug().'.example/docs', 'checked_at' => now()->subDays(3)->toDateString()];
    foreach ($facts as $key => $supported) {
        $product->facts()->create(['key' => $key, 'supported' => $supported] + $source);
    }
    if ($perSeat !== null) {
        $product->pricingRules()->create(['plan' => 'Team', 'kind' => 'per_seat', 'interval' => 'month', 'amount_minor' => $perSeat, 'currency' => $currency] + $source);
    }

    return $product;
}
$names = fn ($rows) => collect($rows)->pluck('product.name')->all();

it('opens without an answer and stays indexable until someone searches', function () {
    $this->get('/finder')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Finder/Index')->where('results', null)->where('seo.noindex', false));
    $this->get('/finder?budget=50')->assertInertia(fn (Assert $page) => $page->where('seo.noindex', true));
});

it('separates confirmed matches, open questions and mismatches', function () use ($names) {
    findable('Yes App', ['api' => true, 'sso' => true]);
    findable('Unknown App', ['api' => true]);
    findable('Unknown Twice');
    findable('No App', ['api' => true, 'sso' => false]);

    $this->get('/finder?needs[]=api&needs[]=sso')->assertInertia(fn (Assert $page) => $page
        ->where('results.fits', fn ($r) => $names($r) === ['Yes App'])
        ->where('results.check', fn ($r) => $names($r) === ['Unknown App', 'Unknown Twice'])
        ->where('results.excluded_count', 1)
        ->where('results.fits.0.checks.0.source_url', 'https://yes-app.example/docs')
        ->where('results.check.0.checks.0.status', 'unknown')
        ->where('results.check.0.checks.0.source_url', null));
});

it('uses the team size to judge the budget, and never converts currencies', function () use ($names) {
    findable('Cheap App', perSeat: 500);
    findable('Pricey App', perSeat: 2000);
    findable('Euro App', perSeat: 100, currency: 'EUR');
    findable('No Price App');

    $this->get('/finder?budget=50&team=10')->assertInertia(fn (Assert $page) => $page
        ->where('results.fits', fn ($r) => $names($r) === ['Cheap App'])
        ->where('results.check', fn ($r) => $names($r) === ['Euro App', 'No Price App'])
        ->where('results.excluded_count', 1)
        ->where('results.fits.0.checks.0.detail', 'Team: USD 50.00 per month.'));
    $this->get('/finder?budget=49&team=10')->assertInertia(fn (Assert $page) => $page->where('results.fits_count', 0));
});

it('narrows to a category and never shows unpublished products', function () use ($names) {
    $crm = Category::query()->firstOrCreate(['slug' => 'crm'], ['name' => 'CRM']);
    findable('In Category', ['api' => true])->syncCategories([$crm->id]);
    findable('Elsewhere', ['api' => true]);
    findable('Hidden', ['api' => true])->update(['status' => 'suspended']);

    $this->get('/finder?needs[]=api&category=crm')->assertInertia(fn (Assert $page) => $page->where('results.fits', fn ($r) => $names($r) === ['In Category']));
    $this->get('/finder?needs[]=api')->assertInertia(fn (Assert $page) => $page->where('results.fits_count', 2));
});

it('explains invalid numbers and ignores unknown needs', function (string $query, ?string $problem) {
    findable('Any App');
    $this->get('/finder?'.$query)->assertOk()->assertInertia(fn (Assert $page) => $problem
        ? $page->where('results', null)->has("problems.{$problem}")
        : $page->where('results', null));
})->with([
    ['budget=-5', 'budget'], ['budget=1e9', 'budget'], ['budget[]=5', 'budget'], ['budget=10&team=0', 'team'],
    ['needs[]=nonsense', null], ['needs[][x]=api', null], ['category[]=crm', null],
]);
