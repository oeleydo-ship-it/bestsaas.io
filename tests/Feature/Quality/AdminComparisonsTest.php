<?php

use App\Domain\Catalog\Models\Product;
use App\Domain\Discovery\Models\Comparison;

beforeEach(function () {
    Product::factory()->published()->create(['slug' => 'alpha']);
    Product::factory()->published()->create(['slug' => 'beta']);
    Product::factory()->create(['slug' => 'draft']);
    $this->text = str_repeat('Alpha suits small teams because it is simple. ', 4);
});

it('publishes a written comparison and takes it back', function () {
    $this->actingAs(roleUser('admin'))->post('/admin/comparisons', ['a' => 'beta', 'b' => 'alpha', 'summary' => $this->text, 'published' => true])->assertSessionHasNoErrors();
    $c = Comparison::sole();
    expect(Comparison::query()->public()->count())->toBe(1);

    // One comparison per pair, whichever way round.
    $this->post('/admin/comparisons', ['a' => 'alpha', 'b' => 'beta', 'summary' => $this->text, 'published' => true])->assertSessionHasErrors('a');

    $this->put("/admin/comparisons/{$c->id}", ['summary' => 'Short draft.', 'published' => false])->assertSessionHasNoErrors();
    expect(Comparison::query()->public()->count())->toBe(0);
    $this->put("/admin/comparisons/{$c->id}", ['summary' => 'Too short to publish.', 'published' => true])->assertSessionHasErrors('summary');

    $this->get('/admin/comparisons')->assertOk();
    $this->delete("/admin/comparisons/{$c->id}")->assertSessionHasNoErrors();
    expect(Comparison::count())->toBe(0);
});

it('compares two different published products only', function (string $a, string $b, string $field) {
    $this->actingAs(roleUser('admin'))->post('/admin/comparisons', ['a' => $a, 'b' => $b, 'summary' => $this->text, 'published' => true])->assertSessionHasErrors($field);
})->with([['alpha', 'alpha', 'b'], ['alpha', 'draft', 'b'], ['nothing', 'alpha', 'a']]);

it('is for admins only', function () {
    foreach (['user', 'moderator'] as $role) {
        $this->actingAs(roleUser($role))->get('/admin/comparisons')->assertForbidden();
        $this->post('/admin/comparisons', ['a' => 'alpha', 'b' => 'beta', 'summary' => $this->text, 'published' => true])->assertForbidden();
    }
});
