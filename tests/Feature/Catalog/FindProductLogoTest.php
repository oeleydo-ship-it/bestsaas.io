<?php

use App\Domain\Catalog\Actions\FindProductLogo;
use App\Domain\Catalog\Jobs\FetchProductLogo;
use App\Domain\Catalog\Models\Product;
use App\Support\Security\SafeFetcher;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\Support\Ssrf\FakeDnsResolver;
use Tests\Support\Ssrf\FakeTransport;

beforeEach(function () {
    Cache::flush();
    Storage::fake((string) config('screenshots.disk'));
});

function iconPng(int $width, int $height): string
{
    ob_start();
    imagepng(imagecreatetruecolor($width, $height));

    return (string) ob_get_clean();
}

function answer(string $type, string $body, int $status = 200): array
{
    return ['status' => $status, 'headers' => ['content-type' => $type], 'chunks' => [$body]];
}

/** @param list<array<string, mixed>> $answers */
function findLogo(array $answers, string $ip = '93.184.216.34'): array
{
    $transport = new FakeTransport($answers);
    app()->instance(SafeFetcher::class, new SafeFetcher(new FakeDnsResolver(['acme.test' => [$ip]]), $transport));
    $product = Product::factory()->published()->create(['website_url' => 'https://acme.test/', 'logo_path' => null]);

    return [app(FindProductLogo::class)->handle($product), $product->fresh(), $transport];
}

it('stores the touch icon a website declares and serves it', function () {
    [$found, $product, $transport] = findLogo([
        answer('text/html', '<link rel="icon" href="/small.png" sizes="32x32"><link rel="apple-touch-icon" href="/touch.png">'),
        answer('image/png', iconPng(180, 180)),
    ]);

    expect($found)->toBeTrue()->and($transport->requests)->toHaveCount(2)
        ->and($product->logo_path)->toMatch("#^products/{$product->id}/logo-[a-f0-9]{16}\.webp$#");
    $this->get('/media/'.$product->logo_path)->assertOk()->assertHeader('Content-Type', 'image/webp');
});

it('uses a sanitized SVG icon', function () {
    [$found, $product] = findLogo([
        answer('text/html', '<link rel="icon" type="image/svg+xml" href="/icon.svg">'),
        answer('image/svg+xml', '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 8 8"><script>alert(1)</script><rect width="8" height="8"/></svg>'),
    ]);

    expect($found)->toBeTrue()->and($product->logo_path)->toEndWith('.svg')
        ->and(Storage::disk((string) config('screenshots.disk'))->get($product->logo_path))->toContain('<rect')->not->toContain('script');
});

it('tries the usual icon addresses when the page refuses to answer, and skips banners', function () {
    [$found, $product, $transport] = findLogo([
        answer('text/html', 'no', 403),
        answer('image/png', iconPng(600, 200)),
        answer('image/png', iconPng(32, 32)),
    ]);

    expect($found)->toBeTrue()->and($transport->requests)->toHaveCount(3)->and($product->logo_path)->not->toBeNull();
});

it('keeps the letter when a site has no icon', function () {
    [$found, $product] = findLogo([answer('text/html', '<p>Hi</p>'), answer('text/html', '', 404), answer('text/html', '', 404)]);

    expect($found)->toBeFalse()->and($product->logo_path)->toBeNull();
});

it('never contacts a private address', function () {
    [$found, , $transport] = findLogo([], '10.0.0.5');

    expect($found)->toBeFalse()->and($transport->requests)->toBe([]);
});

it('queues only published products without a logo, once a week', function () {
    Queue::fake();
    $missing = Product::factory()->published()->create(['logo_path' => null, 'website_url' => 'https://a.test']);
    Product::factory()->published()->create(['logo_path' => '/brand-logos/olark.png', 'website_url' => 'https://b.test']);
    Product::factory()->create(['logo_path' => null, 'status' => 'pending', 'website_url' => 'https://c.test']);

    $this->artisan('products:fetch-logos')->assertSuccessful();
    $this->artisan('products:fetch-logos')->assertSuccessful();
    Queue::assertPushed(FetchProductLogo::class, 1);
    Queue::assertPushed(fn (FetchProductLogo $job) => $job->productId === $missing->id);

    $this->artisan('products:fetch-logos --retry')->assertSuccessful();
    Queue::assertPushed(FetchProductLogo::class, 2);
});
