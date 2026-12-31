<?php

use App\Domain\Catalog\Enums\ProductStatus;
use App\Domain\Catalog\Models\Product;
use Illuminate\Support\Facades\Cache;

it('serves /llms.txt and /llms-full.txt Markdown, /api/v1/feed.json, /random redirect, /compare?ids=, and /deals', function () {
    Cache::forget('discovery:llms_full_txt:v1');
    Cache::forget('discovery:json_feed:v1');

    $p1 = Product::factory()->create([
        'name' => 'DealSpark',
        'tagline' => 'Automated micro-SaaS billing',
        'pricing_model' => 'freemium',
        'starting_price' => '$12/mo',
        'tech_stack' => ['Laravel', 'React'],
        'promo_code' => 'LAUNCH30',
        'promo_description' => '30% off for 6 months',
        'status' => ProductStatus::Published,
    ]);

    $p2 = Product::factory()->create([
        'name' => 'MetricFlow',
        'tagline' => 'Simple analytics for solo founders',
        'pricing_model' => 'paid',
        'starting_price' => '$9/mo',
        'tech_stack' => ['Next.js', 'PostgreSQL'],
        'status' => ProductStatus::Published,
    ]);

    // 1. /llms.txt
    $llms = $this->get('/llms.txt')->assertOk();
    expect($llms->headers->get('Content-Type'))->toContain('text/markdown');
    expect($llms->getContent())->toBe(file_get_contents(resource_path('llms.txt')))->toStartWith('# BestSaaS');
    // Every page it names exists.
    preg_match_all('#https://bestsaas\.io(/[^)\s]*)#', $llms->getContent(), $m);
    expect(count($m[1]))->toBeGreaterThan(8);
    foreach ($m[1] as $path) {
        $this->get($path)->assertOk();
    }

    $full = $this->get('/llms-full.txt')->assertOk();
    expect($full->headers->get('Content-Type'))->toContain('text/markdown');
    expect($full->getContent())->toContain('DealSpark')->toContain('MetricFlow');

    // 2. /api/v1/feed.json
    $this->getJson('/api/v1/feed.json')
        ->assertOk()
        ->assertJsonStructure(['name', 'url', 'generated_at', 'total_products', 'categories'])
        ->assertSee('DealSpark');

    // 3. /random redirects to a published product
    $rand = $this->get('/random')->assertRedirect();
    expect((string) $rand->headers->get('Location'))->toContain('/software/');

    // 4. /compare?ids=1,2 leads to the side-by-side comparison
    $this->followingRedirects()->get("/compare?ids={$p1->id},{$p2->id}")
        ->assertOk()
        ->assertSee('DealSpark')
        ->assertSee('MetricFlow');

    // 5. /deals lists only products with promo_code / promo_description
    $this->get('/deals')
        ->assertOk()
        ->assertSee('DealSpark')
        ->assertSee('LAUNCH30')
        ->assertDontSee('MetricFlow');
});
