<?php

use App\Domain\Admin\Models\AuditLog;
use App\Domain\Catalog\Models\Product;
use App\Domain\Owner\Actions\UpdateOwnedProduct;
use App\Domain\Owner\Models\ProductEditRequest;
use Inertia\Testing\AssertableInertia as Assert;

/** A complete, valid form. Override whole sections. */
function listingForm(array $over = []): array
{
    $source = ['source_url' => 'https://acme.example/pricing', 'checked_at' => now()->toDateString()];

    return $over + [
        'pricing_rules' => [['plan' => 'Team', 'kind' => 'per_seat', 'interval' => 'month', 'amount' => '12.5', 'currency' => 'USD'] + $source],
        'facts' => [['key' => 'sso', 'supported' => '0'] + $source],
        'editorial' => ['best_for' => 'Small teams', 'pros' => ['Quick setup'], 'cons' => [], 'faq' => []],
        'reason' => 'Checked the pricing page.',
    ];
}

beforeEach(function () {
    $this->product = Product::factory()->published()->create(['name' => 'Acme', 'slug' => 'acme', 'website_url' => 'https://acme.example']);
    $this->editor = roleUser('admin');
    $this->reviewer = roleUser('moderator');
    $this->propose = function (array $over = []): ProductEditRequest {
        $this->actingAs($this->editor)->post("/admin/products/{$this->product->id}/data", listingForm($over))->assertSessionHasNoErrors()->assertRedirect('/admin/quality');

        return ProductEditRequest::query()->latest('id')->first();
    };
});

it('keeps a proposed change off the live listing until someone else approves it', function () {
    $change = ($this->propose)();

    $this->get('/software/acme')->assertInertia(fn (Assert $p) => $p->where('product.pricing_rules', [])->where('product.editorial', null));

    $this->actingAs($this->reviewer)->get('/admin/quality')->assertInertia(fn (Assert $p) => $p
        ->component('Admin/Quality/Index')->where('pending_count', 1)
        ->where('changes.data.0.can_decide', true)
        ->where('changes.data.0.reason', 'Checked the pricing page.')
        ->where('changes.data.0.rows', fn ($rows) => collect($rows)->firstWhere('label', 'Price: Team, monthly') == [
            'label' => 'Price: Team, monthly', 'before' => null, 'after' => 'USD 12.50 per person per month; source https://acme.example/pricing, checked '.now()->toDateString(),
        ]));

    $this->post("/admin/quality/changes/{$change->id}/approve")->assertSessionHasNoErrors();

    $this->get('/software/acme')->assertInertia(fn (Assert $p) => $p
        ->where('product.pricing_rules.0.amount_minor', 1250)
        ->where('product.facts.sso.supported', false)
        ->where('product.editorial.best_for', 'Small teams')
        ->where('product.editorial.reviewed_at', now()->toDateString()));
    expect($change->fresh()->only(['status', 'reviewed_by']))->toBe(['status' => 'approved', 'reviewed_by' => $this->reviewer->id])
        ->and(AuditLog::query()->where('action', 'product.edit_approved')->where('actor_id', $this->reviewer->id)->count())->toBe(1);
});

it('stops people from approving or rejecting their own change', function () {
    $change = ($this->propose)();

    foreach (['approve', 'reject'] as $decision) {
        $this->actingAs($this->editor)->post("/admin/quality/changes/{$change->id}/{$decision}", ['notes' => 'mine'])->assertForbidden();
    }
    $this->get('/admin/quality')->assertInertia(fn (Assert $p) => $p->where('changes.data.0.can_decide', false));
    expect($change->fresh()->status)->toBe('pending');
});

it('needs a reason to reject, keeps the listing as it was, and shows the decision in the history', function () {
    $change = ($this->propose)();
    $this->actingAs($this->reviewer)->post("/admin/quality/changes/{$change->id}/reject")->assertSessionHasErrors('notes');
    $this->post("/admin/quality/changes/{$change->id}/reject", ['notes' => 'The page says 14.'])->assertSessionHasNoErrors();

    expect($this->product->pricingRules()->count())->toBe(0);
    $this->get('/admin/quality?tab=history')->assertInertia(fn (Assert $p) => $p
        ->where('changes.data.0.status', 'rejected')->where('changes.data.0.review_notes', 'The page says 14.'));
    // A decision is final.
    $this->post("/admin/quality/changes/{$change->id}/approve")->assertSessionHasErrors('decision');
});

it('refuses to publish over a listing that changed in the meantime', function () {
    [$first, $second] = [($this->propose)(), ($this->propose)(['facts' => []])];

    $this->actingAs($this->reviewer)->post("/admin/quality/changes/{$first->id}/approve")->assertSessionHasNoErrors();
    $this->post("/admin/quality/changes/{$second->id}/approve")->assertSessionHasErrors('decision');
    expect($second->fresh()->status)->toBe('pending')->and($this->product->facts()->count())->toBe(1);
});

it('shows what a later change replaces, and removes what was taken out', function () {
    $review = fn (ProductEditRequest $c) => $this->actingAs($this->reviewer)->post("/admin/quality/changes/{$c->id}/approve")->assertSessionHasNoErrors();
    $review(($this->propose)());
    $change = ($this->propose)(['facts' => [], 'pricing_rules' => [['plan' => 'Team', 'kind' => 'custom', 'source_url' => 'https://acme.example/pricing', 'checked_at' => now()->toDateString()]]]);

    expect(array_keys($change->proposed_changes))->toBe(['pricing_rules', 'facts']); // the unchanged view is not part of it
    $review($change);
    expect($this->product->facts()->count())->toBe(0)
        ->and($this->product->pricingRules()->sole()->only(['kind', 'amount_minor']))->toBe(['kind' => 'custom', 'amount_minor' => null]);
});

it('does not create a request when nothing changed', function () {
    $this->actingAs($this->editor)->post("/admin/products/{$this->product->id}/data", ['pricing_rules' => [], 'facts' => [], 'editorial' => []])->assertSessionHasNoErrors();
    expect(ProductEditRequest::count())->toBe(0);
});

it('accepts no price or fact without a source, a date and a sensible value', function (array $over, string $field) {
    $this->actingAs($this->editor)->post("/admin/products/{$this->product->id}/data", listingForm($over))->assertSessionHasErrors($field);
    expect(ProductEditRequest::count())->toBe(0);
})->with([
    'price without source' => [['pricing_rules' => [['plan' => 'A', 'kind' => 'free', 'checked_at' => '2026-01-01']]], 'pricing_rules.0.source_url'],
    'price without date' => [['pricing_rules' => [['plan' => 'A', 'kind' => 'free', 'source_url' => 'https://a.example']]], 'pricing_rules.0.checked_at'],
    'date in the future' => [['pricing_rules' => [['plan' => 'A', 'kind' => 'free', 'source_url' => 'https://a.example', 'checked_at' => '2999-01-01']]], 'pricing_rules.0.checked_at'],
    'flat plan without price' => [['pricing_rules' => [['plan' => 'A', 'kind' => 'flat', 'interval' => 'month', 'currency' => 'USD', 'source_url' => 'https://a.example', 'checked_at' => '2026-01-01']]], 'pricing_rules.0.amount'],
    'price of zero' => [['pricing_rules' => [['plan' => 'A', 'kind' => 'flat', 'interval' => 'month', 'currency' => 'USD', 'amount' => '0.00', 'source_url' => 'https://a.example', 'checked_at' => '2026-01-01']]], 'pricing_rules.0.amount'],
    'script as source' => [['facts' => [['key' => 'sso', 'supported' => '1', 'source_url' => 'javascript:alert(1)', 'checked_at' => '2026-01-01']]], 'facts.0.source_url'],
    'unknown fact' => [['facts' => [['key' => 'magic', 'supported' => '1', 'source_url' => 'https://a.example', 'checked_at' => '2026-01-01']]], 'facts.0.key'],
]);

it('lets staff publish an owner\'s name and website change, which waits for review', function () {
    $owner = roleUser('user');
    $this->product->update(['owner_id' => $owner->id]);
    app(UpdateOwnedProduct::class)->handle($owner, $this->product, ['name' => 'Acme Cloud', 'website_url' => 'https://cloud.acme.example']);
    $change = ProductEditRequest::sole();
    expect($this->product->fresh()->name)->toBe('Acme');

    $this->actingAs($this->reviewer)->get('/admin/quality')->assertInertia(fn (Assert $p) => $p
        ->where('changes.data.0.rows', [['label' => 'Name', 'before' => 'Acme', 'after' => 'Acme Cloud'], ['label' => 'Website', 'before' => 'https://acme.example', 'after' => 'https://cloud.acme.example']]));
    $this->post("/admin/quality/changes/{$change->id}/approve")->assertSessionHasNoErrors();

    expect($this->product->fresh()->only(['name', 'website_url', 'website_host', 'slug']))
        ->toBe(['name' => 'Acme Cloud', 'website_url' => 'https://cloud.acme.example', 'website_host' => 'cloud.acme.example', 'slug' => 'acme']);
});

it('is closed to everyone but staff, and only admins can propose', function () {
    $change = ($this->propose)();
    auth()->logout();
    $this->get('/admin/quality')->assertRedirect('/login');

    $this->actingAs(roleUser('user'));
    $this->get('/admin/quality')->assertForbidden();
    $this->post("/admin/quality/changes/{$change->id}/approve")->assertForbidden();
    $this->post("/admin/products/{$this->product->id}/links", ['url' => 'https://acme.example', 'works' => false])->assertForbidden();
    $this->get("/admin/products/{$this->product->id}/data")->assertForbidden();

    $this->actingAs($this->reviewer);
    $this->get("/admin/products/{$this->product->id}/data")->assertForbidden();
    $this->post("/admin/products/{$this->product->id}/data", listingForm())->assertForbidden();
    expect($change->fresh()->status)->toBe('pending');
});
