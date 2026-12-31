<?php

namespace App\Domain\Catalog\Jobs;

use App\Domain\Catalog\Actions\FindProductLogo;
use App\Domain\Catalog\Models\Product;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;

class FetchProductLogo implements ShouldQueue
{
    use Queueable;

    public int $tries = 1; // products:fetch-logos tries again a week later

    public int $timeout = 90;

    public function __construct(public readonly int $productId) {}

    public function handle(FindProductLogo $find): void
    {
        if ($product = Product::query()->find($this->productId)) {
            $find->handle($product);
        }
    }
}
