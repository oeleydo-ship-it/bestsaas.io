<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

/**
 * Safe production seeder: system roles/permissions, baseline categories (with descriptions) and, if switched on, the catalog of
 * well-known, real SaaS products (PopularSaasSeeder: official names and links only).
 * Never creates demo accounts or invented products.
 */
class ProductionSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            CategorySeeder::class,
            // On by default in production (LOAD_POPULAR_PRODUCTS).
            ...(config('app.load_popular_products') ? [PopularSaasSeeder::class] : []),
        ]);
    }
}
