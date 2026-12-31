<?php

use App\Domain\Catalog\Models\ProductPricingRule;
use App\Domain\Discovery\Services\MonthlyCost;
use Illuminate\Support\Carbon;

$fixture = json_decode((string) file_get_contents(__DIR__.'/../../fixtures/monthly-cost.json'), true);

it('agrees with the cost estimator', function (array $case) use ($fixture) {
    $rules = array_map(fn ($over) => new ProductPricingRule($over + [
        'plan' => 'Team', 'kind' => 'per_seat', 'interval' => 'month', 'amount_minor' => 1200, 'currency' => 'USD',
        'source_url' => 'https://novaflow.example/pricing', 'checked_at' => '2026-12-01',
    ]), $case['rules']);

    expect(MonthlyCost::lowest($rules, $case['team'], Carbon::parse($fixture['today']))['amount_minor'] ?? null)->toBe($case['expected']);
})->with(array_combine(array_column($fixture['cases'], 'name'), array_map(fn ($c) => [$c], $fixture['cases'])));
