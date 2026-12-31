<?php

use App\Domain\Catalog\Actions\MergeProducts;
use App\Domain\Catalog\Enums\ProductStatus;
use App\Domain\Catalog\Models\Product;
use App\Domain\Catalog\Models\ProductPricingRule;
use Illuminate\Database\QueryException;
use Inertia\Testing\AssertableInertia as Assert;

function pricedProduct(string $slug, array $rule = []): Product
{
    $product = Product::factory()->create(['slug' => $slug, 'status' => ProductStatus::Published, 'published_at' => now()]);
    ProductPricingRule::factory()->for($product)->create($rule);

    return $product;
}

it('sends sourced pricing rules to the product page', function () {
    pricedProduct('novaflow', ['checked_at' => '2026-12-01']);

    $this->get('/software/novaflow')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->has('product.pricing_rules', 1)
        ->where('product.pricing_rules.0.kind', 'per_seat')
        ->where('product.pricing_rules.0.amount_minor', 1200)
        ->where('product.pricing_rules.0.currency', 'USD')
        ->where('product.pricing_rules.0.source_url', 'https://vendor.example/pricing')
        ->where('product.pricing_rules.0.checked_at', '2026-12-01'));
});

it('sends an empty list, not a guess, when only the free-text price is known', function () {
    Product::factory()->create(['slug' => 'lumendesk', 'status' => ProductStatus::Published, 'published_at' => now(), 'starting_price' => '$9/mo']);

    $this->get('/software/lumendesk')->assertOk()->assertInertia(fn (Assert $page) => $page->where('product.pricing_rules', []));
});

it('sends pricing rules for every compared product', function () {
    pricedProduct('alpha-app');
    pricedProduct('beta-app', ['kind' => 'flat', 'amount_minor' => 4900]);

    $this->get('/compare/alpha-app-vs-beta-app')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->where('products.0.pricing_rules.0.kind', 'per_seat')
        ->where('products.1.pricing_rules.0.kind', 'flat'));
});

it('never sends an unsafe source link', function () {
    pricedProduct('novaflow', ['source_url' => 'javascript:alert(1)']);

    $this->get('/software/novaflow')->assertInertia(fn (Assert $page) => $page->where('product.pricing_rules.0.source_url', null));
});

it('rejects impossible rules in the database', function (array $rule) {
    expect(fn () => ProductPricingRule::factory()->create($rule))->toThrow(QueryException::class);
})->with([
    'zero price on a paid plan' => [['amount_minor' => 0]],
    'price on a custom plan' => [['kind' => 'custom']],
    'lowercase currency' => [['currency' => 'usd']],
    'limit below the minimum' => [['min_seats' => 5, 'max_seats' => 2]],
    'unknown kind' => [['kind' => 'usage']],
]);

it('moves prices in a merge only when the kept product has none', function () {
    $admin = roleUser('admin');
    $keep = pricedProduct('keep-app', ['plan' => 'Kept']);
    app(MergeProducts::class)->handle($admin, $keep, pricedProduct('drop-one', ['plan' => 'Dropped']));
    expect($keep->pricingRules()->pluck('plan')->all())->toBe(['Kept']);

    $empty = Product::factory()->create(['slug' => 'empty-app', 'status' => ProductStatus::Published, 'published_at' => now()]);
    app(MergeProducts::class)->handle($admin, $empty, pricedProduct('drop-two', ['plan' => 'Moved']));
    expect($empty->pricingRules()->pluck('plan')->all())->toBe(['Moved']);
});
