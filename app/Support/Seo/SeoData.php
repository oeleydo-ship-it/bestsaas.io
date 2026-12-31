<?php

namespace App\Support\Seo;

use App\Domain\Catalog\Models\Product;
use App\Domain\Catalog\Presenters\ProductCardPresenter;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

/**
 * Standardized SEO & OpenGraph metadata payload shared with Inertia pages.
 */
final class SeoData
{
    /** @return array<string, mixed> */
    public static function forProduct(Product $product, string $canonical): array
    {
        // The bare name says little in search results: add the tagline, or what the page holds.
        $category = $product->categories->first()?->name;
        $contents = $category ? "{$category} software: pricing, features and reviews" : 'Pricing, features and reviews';
        $title = PageTitle::describe($product->name, trim((string) $product->tagline) ?: $contents);
        $title = PageTitle::extend($title, $contents);
        $description = trim((string) ($product->tagline ?: mb_strimwidth((string) ($product->description ?? ''), 0, 160, '…')));
        if ($description === '') {
            $description = "Discover {$product->name} on BestSaaS.";
        }

        $logo = ProductCardPresenter::logoUrl($product->logo_path);
        $image = $logo ? url($logo) : null;

        return [
            'title' => $title,
            'description' => $description,
            'canonical' => $canonical,
            'noindex' => false,
            'robots' => 'index,follow',
            'og' => array_filter([
                'title' => $title,
                'description' => $description,
                'url' => $canonical,
                'type' => 'website',
                'image' => $image,
            ], fn ($v) => $v !== null),
        ];
    }

    /**
     * Page 2 and later of a list: its own address, title and description, so search engines can reach every item. A page
     * past the end does not exist. Filtered views (noindex) are left as they are.
     *
     * @param  array<string, mixed>  $seo
     * @return array<string, mixed>
     */
    public static function page(array $seo, LengthAwarePaginator $list): array
    {
        $n = $list->currentPage();
        if ($n === 1 || ($seo['noindex'] ?? false)) {
            return $seo;
        }
        abort_if($n > $list->lastPage(), 404);
        $suffix = " — Page {$n}";

        return [
            'title' => PageTitle::fit($seo['title'], PageTitle::MAX - mb_strlen($suffix)).$suffix,
            'description' => "Page {$n}. {$seo['description']}",
            'canonical' => $seo['canonical'].(str_contains($seo['canonical'], '?') ? '&' : '?')."page={$n}",
            'complete_list' => true,
        ] + $seo;
    }

    /** @return array<string, mixed> */
    public static function forDirectory(string $title, string $description, string $baseCanonical, bool $noindex): array
    {
        return [
            'title' => $title,
            'description' => $description,
            'canonical' => $baseCanonical,
            'noindex' => $noindex,
            'robots' => $noindex ? 'noindex,follow' : 'index,follow',
            'og' => [
                'title' => $title,
                'description' => $description,
                'url' => $baseCanonical,
                'type' => 'website',
            ],
        ];
    }
}
