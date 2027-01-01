<?php

use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\Product;
use App\Domain\Discovery\Jobs\SitemapGenerator;
use App\Domain\Discovery\Models\ProductCollection;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

it('generates chunked sitemaps containing only published products, categories, and public collections', function () {
    Storage::fake('local');

    $pub1 = Product::factory()->published()->create(['slug' => 'live-one']);
    $pub2 = Product::factory()->published()->create(['slug' => 'live-two']);
    $draft = Product::factory()->create(['slug' => 'secret-draft']);
    $cat = Category::factory()->create(['slug' => 'ai-agents']);
    $emptyCat = Category::factory()->create(['slug' => 'nothing-here-yet']);
    // Only categories with a published product are listed (empty ones are noindex).
    $pub1->categories()->attach($cat->id);

    $user = User::factory()->create();
    $publicCol = ProductCollection::create(['user_id' => $user->id, 'name' => 'Best Agents', 'slug' => 'best-agents', 'is_public' => true]);
    $privateCol = ProductCollection::create(['user_id' => $user->id, 'name' => 'Private Stack', 'slug' => 'private-stack', 'is_public' => false]);

    // Use chunkSize=1 to verify chunking into products-1.xml and products-2.xml.
    $chunks = (new SitemapGenerator(chunkSize: 1))->handle();
    expect($chunks)->toContain('products-1.xml')
        ->toContain('products-2.xml')
        ->toContain('categories-1.xml')
        ->toContain('collections-1.xml');

    $index = $this->get('/sitemap.xml')->assertOk();
    expect($index->headers->get('Content-Type'))->toContain('application/xml')
        ->and($index->getContent())->toContain('<sitemapindex')
        ->and($index->getContent())->toContain('/sitemaps/products-1.xml')
        ->and($index->getContent())->toContain('/sitemaps/products-2.xml');

    $p1 = $this->get('/sitemaps/products-1.xml')->assertOk()->getContent();
    $p2 = $this->get('/sitemaps/products-2.xml')->assertOk()->getContent();
    $allProductsXml = $p1.$p2;

    expect($allProductsXml)->toContain('/software/live-one')
        ->toContain('/software/live-two')
        ->not->toContain('/software/secret-draft');

    $catsXml = $this->get('/sitemaps/categories-1.xml')->assertOk()->getContent();
    expect($catsXml)->toContain('/categories/ai-agents')
        ->toContain('<changefreq>daily</changefreq>')
        ->not->toContain('/categories/nothing-here-yet');
    expect($chunks)->not->toContain('categories-2.xml');

    $colsXml = $this->get('/sitemaps/collections-1.xml')->assertOk()->getContent();
    expect($colsXml)->toContain('/collections/best-agents')
        ->not->toContain('/collections/private-stack');

    // Invalid / missing chunk returns 404.
    $this->get('/sitemaps/products-99.xml')->assertNotFound();
    $this->get('/sitemaps/../../etc/passwd.xml')->assertNotFound();
});

it('lists only addresses of the domain it is read from, even when it was built through another one', function () {
    Storage::fake('local');
    $product = Product::factory()->published()->create();
    foreach (['https://other.example', 'https://bestsaas.example'] as $site) { // the first visit builds and saves the files
        $locs = function (string $path) use ($site) {
            preg_match_all('#<loc>([^<]+)</loc>#', (string) $this->get($site.$path)->assertOk()->getContent(), $m);

            return $m[1];
        };
        $chunks = $locs('/sitemap.xml');
        expect($chunks)->toContain($site.'/sitemaps/products-1.xml')->and($locs('/sitemap-all.xml'))->toContain("{$site}/software/{$product->slug}")
            ->and($locs('/sitemaps/products-1.xml'))->toBe(["{$site}/software/{$product->slug}"]);
        foreach ([...$chunks, ...$locs('/sitemap-all.xml')] as $loc) {
            expect($loc)->toStartWith($site.'/');
        }
        $this->get($site.'/llms-full.txt')->assertOk()->assertSee("{$site}/software/{$product->slug}", false);
        $this->get($site.'/api/v1/feed.json')->assertOk()->assertJsonPath('url', $site);
    }
});
