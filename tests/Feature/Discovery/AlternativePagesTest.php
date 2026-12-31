<?php

use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\Product;
use App\Domain\Catalog\Models\Tag;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

/** A product and one automatic match for it. */
beforeEach(function () {
    [$cat, $tag] = [Category::factory()->create(), Tag::factory()->create()];
    $make = function (string $name) use ($cat, $tag): Product {
        $p = Product::factory()->published()->create(['name' => $name, 'slug' => str($name)->slug()]);
        $p->categories()->attach($cat->id);
        $p->tags()->attach($tag->id);

        return $p;
    };
    $this->target = $make('Target');
    $this->auto = $make('Auto');
});

it('labels automatic matches as such and keeps a page with nothing else out of search engines', function () {
    $this->get('/alternatives/target')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Products/Alternatives')
        ->has('alternatives', 1)
        ->where('alternatives.0.match', 'similar')->where('alternatives.0.reason', null)
        ->where('alternatives.0.compare_url', '/compare/auto-vs-target')
        ->where('seo.noindex', true));
});

it('puts editors picks first in their order with the reason, then makers, then automatic matches', function () {
    $second = Product::factory()->published()->create(['slug' => 'second']);
    $first = Product::factory()->published()->create(['slug' => 'first']);
    Product::factory()->published()->create(['slug' => 'maker', 'alternatives_to' => ['Target']]);
    $admin = roleUser('admin');
    foreach ([[$second, 2, null], [$first, 1, 'Simpler for small teams.']] as [$p, $position, $reason]) {
        $this->actingAs($admin)->post("/admin/products/{$this->target->id}/alternatives", ['alternative_product_id' => $p->id, 'position' => $position, 'reason' => $reason])
            ->assertSessionHasNoErrors();
    }

    $this->get('/alternatives/target')->assertInertia(fn (Assert $page) => $page
        ->where('alternatives', fn ($all) => collect($all)->map(fn ($a) => $a['slug'].':'.$a['match'])->all() === ['first:editor', 'second:editor', 'maker:maker', 'auto:similar'])
        ->where('alternatives.0.reason', 'Simpler for small teams.')
        ->where('seo.noindex', false));
});

it('has one address per page', function () {
    $this->get('/software/target/alternatives')->assertRedirect('/alternatives/target')->assertStatus(301);
    $this->get('/alternatives/nothing-by-this-name')->assertNotFound();

    $this->target->delete();
    $this->get('/alternatives/target')->assertNotFound();
});

it('lets only staff curate', function () {
    $this->actingAs(roleUser('user'))->post("/admin/products/{$this->target->id}/alternatives", ['alternative_product_id' => $this->auto->id])->assertForbidden();
    expect(DB::table('product_alternatives')->count())->toBe(0);
});
