<?php

namespace App\Domain\Catalog\Actions;

use App\Domain\Catalog\Models\Product;
use App\Domain\Catalog\Services\HomeFeed;
use App\Domain\Extraction\Exceptions\ImageRejectedException;
use App\Domain\Extraction\Services\ImageOptimizer;
use App\Domain\Extraction\Services\OptimizeImages;
use App\Domain\Extraction\Support\UrlResolver;
use App\Support\Security\FetchFailedException;
use App\Support\Security\SafeFetcher;
use App\Support\Security\SvgSanitizer;
use App\Support\Security\UnsafeUrlException;
use DOMDocument;
use DOMXPath;
use Illuminate\Support\Facades\Storage;

/**
 * Finds the icon a product's own website declares and stores it as the logo, for listings that ended up without one.
 * Every request goes through SafeFetcher; images are re-encoded and SVGs sanitized, exactly like uploads.
 */
class FindProductLogo
{
    private const MAX_FETCHES = 6;

    private const FETCH_SECONDS = 8;

    /** Sharp enough for a card; smaller icons are only used when nothing better turns up. */
    private const GOOD_SIZE = 64;

    private const MIN_SIZE = 16;

    public function __construct(private readonly SafeFetcher $fetcher, private readonly ImageOptimizer $optimizer) {}

    public function handle(Product $product): bool
    {
        if ($product->logo_path !== null || ! $product->website_url) {
            return false;
        }

        $best = null; // [width, extension, mime, bytes]
        foreach ($this->candidates($product->website_url) as $url) {
            $icon = $this->icon($url);
            if ($icon !== null && ($best === null || $icon[0] > $best[0])) {
                $best = $icon;
            }
            if ($best !== null && $best[0] >= self::GOOD_SIZE) {
                break;
            }
        }
        if ($best === null) {
            return false;
        }

        [, $extension, $mime, $bytes] = $best;
        $path = sprintf('%s/%d/logo-%s.%s', trim((string) config('submission.public_media_prefix', 'products'), '/'),
            $product->id, substr(hash('sha256', $bytes), 0, 16), $extension);
        if (! Storage::disk((string) config('screenshots.disk'))->put($path, $bytes, ['visibility' => 'private', 'mimetype' => $mime])) {
            return false;
        }

        // Someone may have uploaded a logo while the site was being read: theirs wins.
        $product->refresh();
        if ($product->logo_path !== null) {
            return false;
        }
        $product->forceFill(['logo_path' => $path])->save();
        HomeFeed::forget();

        return true;
    }

    /** @return list<string> */
    private function candidates(string $website): array
    {
        $base = $website;
        $declared = [];
        try {
            $page = $this->fetcher->withLimits(totalTimeoutSeconds: self::FETCH_SECONDS)->get($website);
            $base = $page->finalUrl;
            $declared = $this->declaredIcons($page->body, $base);
        } catch (UnsafeUrlException $e) {
            if ($e->reason !== 'bad_content_type') {
                return []; // an address that must not be fetched
            }
        } catch (FetchFailedException) {
            // The page may refuse us while its icon files do not.
        }

        $usual = array_filter([UrlResolver::resolve('/apple-touch-icon.png', $base), UrlResolver::resolve('/favicon.ico', $base)]);

        // Room is kept for the usual places, however many icons the page lists.
        return array_values(array_unique([...array_slice($declared, 0, self::MAX_FETCHES - 2), ...$usual]));
    }

    /** @return list<string> touch icons first, then the others from large to small */
    private function declaredIcons(string $html, string $base): array
    {
        if (trim($html) === '') {
            return [];
        }
        $dom = new DOMDocument;
        @$dom->loadHTML($html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);

        $icons = [];
        foreach ((new DOMXPath($dom))->query('//link[@rel and @href]') ?: [] as $link) {
            $rel = preg_split('/\s+/', strtolower(trim($link->getAttribute('rel')))) ?: [];
            $touch = array_intersect($rel, ['apple-touch-icon', 'apple-touch-icon-precomposed']) !== [];
            if (! $touch && ! in_array('icon', $rel, true)) {
                continue;
            }
            $url = UrlResolver::resolve($link->getAttribute('href'), $base);
            if ($url !== null) {
                $icons[$url] = $touch ? 10_000 : (int) $link->getAttribute('sizes');
            }
        }
        arsort($icons);

        return array_keys($icons);
    }

    /** @return array{int, string, string, string}|null */
    private function icon(string $url): ?array
    {
        try {
            $body = $this->fetcher
                ->withLimits([...OptimizeImages::IMAGE_TYPES, 'image/svg+xml'], 2 * 1024 * 1024, self::FETCH_SECONDS)
                ->get($url)->body;
            if (SvgSanitizer::isSvg($body)) {
                $svg = SvgSanitizer::sanitize($body);

                return $svg === null ? null : [self::GOOD_SIZE, 'svg', 'image/svg+xml', $svg];
            }
            $image = $this->optimizer->optimize($body, 'logo');
        } catch (UnsafeUrlException|FetchFailedException|ImageRejectedException) {
            return null;
        }

        // Banners and tracking pixels are not logos.
        $short = min($image->width, $image->height);

        return $short < self::MIN_SIZE || max($image->width, $image->height) > $short * 1.25
            ? null
            : [$image->width, 'webp', $image->mime, $image->bytes];
    }
}
