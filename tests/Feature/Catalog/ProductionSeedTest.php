<?php

use App\Domain\Catalog\Enums\ProductStatus;
use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\Product;
use Database\Seeders\CategorySeeder;
use Database\Seeders\PopularSaasSeeder;
use Database\Seeders\ProductionSeeder;
use Illuminate\Support\Facades\DB;

beforeEach(fn () => config(['app.load_popular_products' => true]));

it('loads no real companies unless asked to', function () {
    config(['app.load_popular_products' => false]);
    $this->seed(ProductionSeeder::class);

    expect(\App\Domain\Catalog\Models\Product::query()->count())->toBe(0);
});

it('seeds described categories and the popular SaaS catalog in production, idempotently', function () {
    $this->seed(ProductionSeeder::class);
    $counts = [Category::count(), Product::count(), DB::table('product_alternatives')->count()];
    $this->seed(ProductionSeeder::class);

    expect([Category::count(), Product::count(), DB::table('product_alternatives')->count()])->toBe($counts)
        ->and(Category::count())->toBe(count(CategorySeeder::CATEGORIES))
        ->and(Category::query()->whereNull('description')->orWhere('description', '')->count())->toBe(0)
        ->and(Product::count())->toBe(count(PopularSaasSeeder::slugs()));

    $hubspot = Product::query()->where('slug', 'hubspot-crm')->with('categories', 'links')->sole();
    expect($hubspot->status)->toBe(ProductStatus::Published)
        ->and($hubspot->website_url)->toBe('https://www.hubspot.com')
        ->and($hubspot->links->pluck('url')->all())->toBe(['https://www.hubspot.com'])
        ->and($hubspot->categories->pluck('name')->all())->toContain('CRM')
        // Shown as the maker's own claim, so never filled in for them.
        ->and($hubspot->alternatives_to)->toBeEmpty();
    expect(DB::table('product_alternatives')->where('product_id', $hubspot->id)->count())->toBeGreaterThan(0);
});

it('never overwrites an existing listing or an admin-written category description', function () {
    $category = Category::query()->updateOrCreate(['slug' => 'crm'], ['name' => 'CRM', 'description' => 'Written by our editor.']);
    $existing = Product::factory()->create(['slug' => 'salesforce', 'name' => 'Salesforce', 'tagline' => 'Edited by the owner']);

    $this->seed(ProductionSeeder::class);

    expect($category->fresh()->description)->toBe('Written by our editor.')
        ->and($existing->fresh()->tagline)->toBe('Edited by the owner')
        ->and(Product::where('slug', 'salesforce')->count())->toBe(1);
});

it('gives every category enough products to be indexed and listed in the sitemap', function () {
    $this->seed(ProductionSeeder::class);
    DB::statement('ANALYZE'); // a server does this by itself; without it the page queries are planned badly

    $counts = Category::query()->withCount('products')->pluck('products_count', 'name');
    expect($counts)->toHaveCount(41)->and($counts->min())->toBeGreaterThanOrEqual(5)
        ->and(Product::query()->whereDoesntHave('categories')->pluck('name')->all())->toBe([])
        ->and(Product::count())->toBeGreaterThan(300)
        // Nobody has checked these listings.
        ->and(Product::query()->whereNotNull('last_verified_at')->count())->toBe(0);

    $descriptions = Category::query()->pluck('description');
    expect($descriptions->unique())->toHaveCount(41);

    foreach (array_slice(array_keys(CategorySeeder::CATEGORIES), -20) as $name) {
        $slug = \Illuminate\Support\Str::slug($name);
        $html = $this->get("/categories/{$slug}")->assertOk()->getContent();
        expect($html)->toContain('rel="canonical" href="'.url("/categories/{$slug}").'"', e($name))
            ->not->toContain('name="robots" content="noindex');
    }

    // Grouped products are not presented as picked by an editor or a maker.
    $this->get('/software/workable')->assertInertia(fn ($p) => $p->where('similar.0.is_curated', false));
    $this->get('/alternatives/workable')->assertInertia(fn ($p) => $p->where('alternatives.0.match', 'grouped')->where('seo.noindex', false));
});

it('ships a logo for every popular product', function () {
    expect(array_values(array_filter(PopularSaasSeeder::slugs(), fn ($slug) => PopularSaasSeeder::brandLogo($slug) === null)))->toBe([]);
});

it('adds bundled logos to listings that went live without one, and to nothing else', function () {
    $make = fn (string $slug, string $url, ?string $logo = null) => Product::factory()->create(['slug' => $slug, 'website_url' => $url, 'logo_path' => $logo]);
    $live = $make('olark', 'https://www.olark.com');
    $uploaded = $make('tidio', 'https://www.tidio.com', 'products/1/logo-aaaaaaaaaaaaaaaa.webp');
    $namesake = $make('drift', 'https://drift.example');

    expect(PopularSaasSeeder::addMissingLogos())->toBe(1)
        ->and($live->fresh()->logo_path)->toBe('/brand-logos/olark.png')
        ->and($uploaded->fresh()->logo_path)->toBe('products/1/logo-aaaaaaaaaaaaaaaa.webp')
        ->and($namesake->fresh()->logo_path)->toBeNull();
});

it('names only categories that exist', function () {
    $used = collect(PopularSaasSeeder::catalog())->flatten(1)->pluck(5)->flatten()->unique();

    expect($used->diff(array_keys(CategorySeeder::CATEGORIES))->values()->all())->toBe([]);
});
