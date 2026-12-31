<?php

use App\Domain\Catalog\Models\Product;
use Inertia\Testing\AssertableInertia as Assert;

$names = fn (string $url) => collect(test()->get($url)->assertOk()->viewData('page')['props']['products']['data'])->pluck('name')->all();

it('finds software with a confirmed free plan or a free pricing model', function () use ($names) {
    Product::factory()->published()->create(['name' => 'Freemium', 'pricing_model' => 'freemium']);
    Product::factory()->published()->create(['name' => 'Paid', 'pricing_model' => 'paid']);

    expect($names('/software?free=1'))->toBe(['Freemium']);
});

it('requires a confirmed yes for every chosen feature', function () use ($names) {
    foreach (['Both' => ['api' => true, 'sso' => true], 'One' => ['api' => true], 'Refuted' => ['api' => true, 'sso' => false], 'Unknown' => []] as $name => $facts) {
        $p = Product::factory()->published()->create(['name' => $name]);
        foreach ($facts as $key => $supported) {
            $p->facts()->create(['key' => $key, 'supported' => $supported, 'source_url' => 'https://a.example', 'checked_at' => now()]);
        }
    }

    expect($names('/software?needs[]=api&needs[]=sso'))->toBe(['Both']);
    // An unknown key is ignored, not an error.
    expect($names('/software?needs[]=nonsense&sort=name'))->toBe(['Both', 'One', 'Refuted', 'Unknown']);
});

it('sorts by name and keeps the choice in the address', function () use ($names) {
    foreach (['Cedar', 'Aspen', 'Birch'] as $name) {
        Product::factory()->published()->create(['name' => $name]);
    }

    expect($names('/software?sort=name'))->toBe(['Aspen', 'Birch', 'Cedar']);
    $this->get('/software?sort=name')->assertInertia(fn (Assert $page) => $page->where('sort', 'name')->has('options.need_groups'));
});
