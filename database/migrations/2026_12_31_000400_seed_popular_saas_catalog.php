<?php

use App\Domain\Catalog\Services\HomeFeed;
use App\Domain\Discovery\Jobs\SitemapGenerator;
use Database\Seeders\CategorySeeder;
use Database\Seeders\PopularSaasSeeder;
use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    /**
     * Adds the reference categories everywhere, and the popular SaaS products in production (LOAD_POPULAR_PRODUCTS), so a
     * normal deploy fills the directory. Listings and descriptions that already exist are never changed.
     */
    public function up(): void
    {
        (new CategorySeeder)->run();

        if (! app()->runningUnitTests() && config('app.load_popular_products')) {
            (new PopularSaasSeeder)->run();
        }

        HomeFeed::forget();
        SitemapGenerator::markStale();
    }

    public function down(): void
    {
        // Seeded listings are kept: they may have been claimed or edited since.
    }
};
