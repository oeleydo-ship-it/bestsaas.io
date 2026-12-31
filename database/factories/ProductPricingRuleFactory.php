<?php

namespace Database\Factories;

use App\Domain\Catalog\Models\Product;
use App\Domain\Catalog\Models\ProductPricingRule;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<ProductPricingRule> */
class ProductPricingRuleFactory extends Factory
{
    protected $model = ProductPricingRule::class;

    public function definition(): array
    {
        return [
            'product_id' => Product::factory(),
            'plan' => 'Team',
            'kind' => 'per_seat',
            'interval' => 'month',
            'amount_minor' => 1200,
            'currency' => 'USD',
            'source_url' => 'https://vendor.example/pricing',
            'checked_at' => now()->subDays(10)->toDateString(),
        ];
    }
}
