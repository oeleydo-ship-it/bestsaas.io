<?php

use App\Domain\Catalog\Models\Product;
use App\Domain\Discovery\Services\Shortlist;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Inertia\Testing\AssertableInertia as Assert;

it('lets a guest save, see and remove products without an account', function () {
    $a = Product::factory()->published()->create(['name' => 'First']);
    $b = Product::factory()->published()->create(['name' => 'Second']);

    $this->postJson("/software/{$a->slug}/bookmark")->assertOk()->assertJson(['bookmarked' => true]);
    $this->postJson("/software/{$b->slug}/bookmark")->assertOk();
    $this->postJson("/software/{$b->slug}/bookmark")->assertOk();

    $this->get('/shortlist')->assertOk()->assertInertia(fn (Assert $page) => $page
        ->component('Shortlist/Index')
        ->where('products', fn ($p) => collect($p)->pluck('name')->all() === ['Second', 'First'])
        ->where('products.0.viewer_bookmarked', true)
        ->where('shortlist_count', 2)
        ->where('seo.noindex', true));
    $this->get("/software/{$a->slug}")->assertInertia(fn (Assert $page) => $page->where('product.viewer_bookmarked', true));

    $this->deleteJson("/software/{$b->slug}/bookmark")->assertOk()->assertJson(['bookmarked' => false]);
    $this->get('/shortlist')->assertInertia(fn (Assert $page) => $page->has('products', 1));
    expect(DB::table('bookmarks')->count())->toBe(0);
});

it('keeps each guest list separate', function () {
    $p = Product::factory()->published()->create();
    $this->postJson("/software/{$p->slug}/bookmark")->assertOk();
    $this->flushSession();
    $this->get('/shortlist')->assertInertia(fn (Assert $page) => $page->has('products', 0));
});

it('stops a guest list at its limit and says why', function () {
    $products = Product::factory()->published()->count(Shortlist::GUEST_MAX + 1)->create();
    foreach ($products->take(Shortlist::GUEST_MAX) as $p) {
        $this->postJson("/software/{$p->slug}/bookmark")->assertOk();
    }
    $this->postJson("/software/{$products->last()->slug}/bookmark")->assertStatus(422)->assertJsonPath('message', fn ($m) => str_contains($m, '20'));
});

it('hides products that are no longer published', function () {
    $p = Product::factory()->published()->create();
    $this->postJson("/software/{$p->slug}/bookmark")->assertOk();
    $p->update(['status' => 'suspended']);
    $this->get('/shortlist')->assertInertia(fn (Assert $page) => $page->has('products', 0));
});

it('moves the guest list into the account at sign-in', function () {
    $user = User::factory()->create();
    [$old, $new] = Product::factory()->published()->count(2)->create();
    DB::table('bookmarks')->insert(['user_id' => $user->id, 'product_id' => $old->id]);
    $this->postJson("/software/{$old->slug}/bookmark");
    $this->postJson("/software/{$new->slug}/bookmark");

    $this->post('/login', ['email' => $user->email, 'password' => 'password'])->assertRedirect();

    $this->assertAuthenticatedAs($user);
    expect(DB::table('bookmarks')->where('user_id', $user->id)->pluck('product_id')->sort()->values()->all())->toBe([$old->id, $new->id]);
    $this->post('/logout');
    $this->get('/shortlist')->assertInertia(fn (Assert $page) => $page->has('products', 0));
});
