<?php

use App\Domain\Catalog\Models\Product;
use App\Domain\Catalog\Models\Redirect;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

beforeEach(fn () => Cache::flush());

function mkRedirect(string $from, string $to, int $code = 301): void
{
    DB::table('redirects')->insert(['from_path' => $from, 'to_path' => $to, 'status_code' => $code, 'created_at' => now()]);
}

it('redirects a 404 GET to the stored target', function () {
    $keep = Product::factory()->published()->create(['slug' => 'keep']);
    mkRedirect('/software/old-slug', '/software/keep');

    $this->get('/software/old-slug')->assertStatus(301)->assertRedirect('/software/keep');
    $this->get('/software/keep')->assertOk();
});

it('preserves the query string', function () {
    mkRedirect('/software/old', '/software/new');
    $this->get('/software/old?ref=x')->assertRedirect('/software/new?ref=x');
});

it('leaves unmatched 404s alone and caches the miss', function () {
    $this->get('/software/nothing-here')->assertNotFound();
    expect(Cache::get(Redirect::cacheKey('/software/nothing-here')))->toBe('miss');
});

it('only applies to GET requests', function () {
    mkRedirect('/software/old', '/software/new');
    $this->post('/software/old')->assertStatus(405);
});

it('does not consult the database for successful responses', function () {
    Product::factory()->published()->create(['slug' => 'fine']);
    DB::enableQueryLog();
    $this->get('/software/fine')->assertOk();
    expect(collect(DB::getQueryLog())->pluck('query')->filter(fn ($q) => str_contains($q, 'redirects')))->toHaveCount(0);
});

it('follows chains up to 3 hops', function () {
    mkRedirect('/software/a', '/software/b');
    mkRedirect('/software/b', '/software/c');
    mkRedirect('/software/c', '/software/final');
    Product::factory()->published()->create(['slug' => 'final']);

    $this->get('/software/a')->assertRedirect('/software/final');
});

it('gives up on chains longer than 3 hops (stays a 404)', function () {
    mkRedirect('/software/a', '/software/b');
    mkRedirect('/software/b', '/software/c');
    mkRedirect('/software/c', '/software/d');
    mkRedirect('/software/d', '/software/e');

    $this->get('/software/a')->assertNotFound();
});

it('detects loops and serves the 404', function () {
    mkRedirect('/software/loop-a', '/software/loop-b');
    mkRedirect('/software/loop-b', '/software/loop-a');
    mkRedirect('/software/self', '/software/self');

    $this->get('/software/loop-a')->assertNotFound();
    $this->get('/software/self')->assertNotFound();
});

it('refuses off-site and protocol-relative targets', function (string $to) {
    mkRedirect('/software/evil', $to);
    $this->get('/software/evil')->assertNotFound();
})->with(['https://evil.example.com', '//evil.example.com', '/\\evil.example.com', 'javascript:alert(1)', "/ok\r\nLocation: https://evil.example.com", 'evil']);

it('refuses to store an off-site target through the model', function (string $to) {
    expect(fn () => Redirect::record('/software/x', $to))->toThrow(InvalidArgumentException::class);
})->with(['https://evil.example.com', '//evil.example.com', '/\\x']);

it('stores and finds local redirects through Redirect::record and invalidates the cache', function () {
    Cache::put(Redirect::cacheKey('/software/x'), 'miss', 300);
    Redirect::record('/software/x', '/software/y');
    expect(Cache::has(Redirect::cacheKey('/software/x')))->toBeFalse();

    $this->get('/software/x')->assertRedirect('/software/y');
});

it('only honours 301 and 302', function () {
    mkRedirect('/software/odd', '/software/y', 307);
    expect(Redirect::resolve('/software/odd'))->toBe(['to' => '/software/y', 'status' => 301]);
});

it('does zero redirect queries and no cache writes for unrelated 404s', function () {
    DB::enableQueryLog();
    $this->get('/totally/unrelated/path')->assertNotFound();
    expect(collect(DB::getQueryLog())->pluck('query')->filter(fn ($q) => str_contains($q, 'redirects')))->toHaveCount(0)
        ->and(Cache::has(Redirect::cacheKey('/totally/unrelated/path')))->toBeFalse();
});

it('skips over-long paths even under a configured prefix', function () {
    $path = '/software/'.str_repeat('x', 300);
    DB::enableQueryLog();
    $this->get($path)->assertNotFound();
    expect(collect(DB::getQueryLog())->pluck('query')->filter(fn ($q) => str_contains($q, 'redirects')))->toHaveCount(0);
});

it('looks up configured prefixes and caps the negative cache at 60 seconds', function () {
    mkRedirect('/categories/old-cat', '/categories/new-cat');
    $this->get('/categories/old-cat')->assertRedirect('/categories/new-cat');

    $this->get('/software/never-existed')->assertNotFound();
    expect(Cache::get(Redirect::cacheKey('/software/never-existed')))->toBe('miss')
        ->and(config('redirects.miss_ttl'))->toBeLessThanOrEqual(60);
});

it('flattens: repointing existing redirects to the new target, no self loops', function () {
    mkRedirect('/software/a', '/software/old');
    mkRedirect('/software/b', '/software/new');
    Redirect::point('/software/old', '/software/new');
    expect(Redirect::where('from_path', '/software/a')->value('to_path'))->toBe('/software/new')
        ->and(Redirect::where('from_path', '/software/old')->value('to_path'))->toBe('/software/new');

    // pointing back at a path that already redirects to it removes the would-be loop
    Redirect::point('/software/new', '/software/a');
    expect(Redirect::where('from_path', '/software/a')->exists())->toBeFalse()
        ->and(Redirect::where('from_path', '/software/new')->value('to_path'))->toBe('/software/a')
        ->and(Redirect::point('/software/z', '/software/z'))->toBeNull()
        ->and(Redirect::where('from_path', '/software/z')->exists())->toBeFalse();
});
