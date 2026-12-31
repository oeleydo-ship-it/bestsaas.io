<?php

use App\Domain\Catalog\Models\Product;
use App\Domain\Quality\QualityIssues;
use Illuminate\Support\Facades\Http;
use Inertia\Testing\AssertableInertia as Assert;

function listed(string $name, array $over = []): Product
{
    return Product::factory()->published()->create($over + ['name' => $name, 'slug' => str($name)->slug(), 'website_url' => 'https://'.str($name)->slug().'.example', 'starting_price' => null]);
}
$found = fn (string $issue) => QualityIssues::query($issue)->pluck('name')->all();

it('finds prices that are out of date or have no source', function () use ($found) {
    $rule = fn (Product $p, array $over = []) => $p->pricingRules()->create($over + ['plan' => 'Team', 'kind' => 'free', 'source_url' => 'https://s.example', 'checked_at' => now()->subDays(90)->toDateString()]);
    $rule(listed('Fresh'));
    $rule(listed('Stale'), ['checked_at' => now()->subDays(91)->toDateString()]);
    $rule(listed('No Source'), ['source_url' => null]);
    listed('Text Price', ['starting_price' => '$9/mo']);
    listed('No Price'); // unknown is honest, not an error

    expect($found('pricing_stale'))->toBe(['Stale'])->and($found('pricing_unsourced'))->toBe(['No Source', 'Text Price']);
});

it('flags a link by its newest check, while the listing still uses it, without opening anything', function () use ($found) {
    Http::preventStrayRequests();
    $p = listed('Linked');
    listed('No Website', ['website_url' => null]);
    $this->actingAs(roleUser('moderator'));
    $check = fn (bool $works, string $url = 'https://linked.example') => $this->post("/admin/products/{$p->id}/links", compact('url', 'works'));

    $check(false)->assertSessionHasNoErrors();
    expect($found('link_broken'))->toBe(['Linked', 'No Website']);
    $check(true);
    expect($found('link_broken'))->toBe(['No Website']);
    $check(false);
    $p->update(['website_url' => 'https://new.example']);
    expect($found('link_broken'))->toBe(['No Website']);

    $check(false, 'https://somewhere-else.example')->assertSessionHasErrors('url');
});

it('finds possible duplicates by address or name until someone rules them out', function () use ($found) {
    $a = listed('Acme');
    $b = listed('Acme Suite', ['website_url' => 'https://www.acme.example/suite']);
    $c = listed('Other');
    listed('Unrelated');
    Product::factory()->create(['name' => ' OTHER ', 'website_url' => 'https://elsewhere.example']); // a draft counts too
    expect($found('duplicate'))->toBe(['Acme', 'Acme Suite', 'Other'])
        ->and(QualityIssues::duplicatesOf($a)->pluck('id')->all())->toBe([$b->id]);

    $this->actingAs(roleUser('moderator'))->post("/admin/products/{$b->id}/duplicates/{$a->id}/dismiss")->assertSessionHasNoErrors();
    expect($found('duplicate'))->toBe(['Other']);
    $this->post("/admin/products/{$a->id}/duplicates/{$a->id}/dismiss")->assertSessionHasErrors('duplicate');
    $c->delete();
    expect($found('duplicate'))->toBe([]);
});

it('shows each listing with its problems, and only published ones', function () {
    listed('Shown', ['website_url' => null]);
    Product::factory()->create(['website_url' => null]);

    $this->actingAs(roleUser('moderator'))->get('/admin/quality?tab=issues')->assertInertia(fn (Assert $p) => $p
        ->has('listings.data', 1)->where('listings.data.0.issues', ['link_broken'])
        ->where('issue_types', fn ($t) => collect($t)->firstWhere('key', 'link_broken')['count'] === 1));
    $this->get('/admin/quality?tab=issues&issue=duplicate')->assertInertia(fn (Assert $p) => $p->has('listings.data', 0));
    $this->get('/admin/quality?tab=issues&issue=nonsense')->assertOk();
});

it('warns staff at the same age as it warns visitors', function () {
    preg_match('/STALE_AFTER_DAYS = (\d+)/', file_get_contents(resource_path('js/lib/costEstimate.ts')), $m);
    expect((int) $m[1])->toBe(config('quality.pricing_stale_after_days'));
});
