<?php

namespace App\Console\Commands;

use App\Domain\Catalog\Enums\ProductStatus;
use App\Domain\Catalog\Jobs\FetchProductLogo;
use App\Domain\Catalog\Models\Product;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

class FetchProductLogosCommand extends Command
{
    protected $signature = 'products:fetch-logos {--limit=20 : Most products to look up in one run} {--retry : Also try products that were tried in the last week}';

    protected $description = 'Look for a logo on the website of published products that have none (scheduled)';

    public function handle(): int
    {
        $queued = 0;
        $ids = Product::query()->where('status', ProductStatus::Published->value)
            ->whereNull('logo_path')->whereNotNull('website_url')->orderByDesc('id')->pluck('id');
        foreach ($ids as $id) {
            if ($queued >= (int) $this->option('limit')) {
                break;
            }
            // One attempt a week, so a site without an icon is not asked again and again.
            if (Cache::add("product-logo-tried:{$id}", true, now()->addWeek()) || $this->option('retry')) {
                FetchProductLogo::dispatch($id);
                $queued++;
            }
        }
        $this->info("Looking for the logo of {$queued} product(s).");

        return self::SUCCESS;
    }
}
