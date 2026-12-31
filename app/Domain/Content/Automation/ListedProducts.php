<?php

namespace App\Domain\Content\Automation;

use App\Domain\Catalog\Enums\ProductStatus;
use App\Domain\Catalog\Models\Product;
use App\Domain\Content\Automation\Ai\AiException;
use App\Domain\Content\Models\BlogGenerationRun;
use App\Domain\Submission\HostKey;
use App\Support\Security\FetchFailedException;
use App\Support\Security\SafeFetcher;
use App\Support\Security\UnsafeUrlException;
use Illuminate\Support\Str;

/**
 * The products of a list article ("best free open source CRM"), each with its own website. The directory's addresses are
 * used where it has the product. Any other address comes from the model, so it counts only after the site itself has
 * answered and names the product.
 */
class ListedProducts
{
    public const MINIMUM = 3;

    private const SPARE = 6;

    /** Seconds for all website checks together; the job has its own, longer limit. */
    private const CHECK_BUDGET = 120;

    public function __construct(private readonly ArticleWriter $writer, private readonly SafeFetcher $fetcher) {}

    /** @return list<array{name: string, url: string, page: ?string, about: string}> */
    public function collect(BlogGenerationRun $run, ArticleBrief $brief): array
    {
        $wanted = $brief->listLength();
        $catalogue = $this->catalogue($brief->topic.' '.$brief->primaryKeyword);
        $proposed = $this->writer->products($run, $brief, $wanted + self::SPARE, array_map(
            fn (Product $p) => "{$p->name} ({$p->website_url}): {$p->tagline} Tags: ".$p->tags->pluck('name')->implode(', '), $catalogue));

        $hosts = HostKey::make();
        $out = $seen = [];
        $started = time();
        foreach ($proposed as $item) {
            $name = trim(Str::limit(strip_tags((string) ($item['name'] ?? '')), 80, ''));
            $url = self::address((string) ($item['website'] ?? ''));
            $key = self::plain($name);
            if ($key === '' || isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $known = $this->known($name, $url === null ? null : $hosts->fromUrl($url));
            if ($known !== null) {
                $out[] = ['name' => $known->name, 'url' => (string) $known->website_url, 'page' => '/software/'.$known->slug, 'about' => trim($known->tagline.' '.Str::limit(ArticleHtml::text((string) $known->description), 400))];
                $seen[self::plain($known->name)] = true;
            } elseif ($url !== null && time() - $started < self::CHECK_BUDGET && ($about = $this->confirm($name, $url)) !== null) {
                $out[] = ['name' => $name, 'url' => $url, 'page' => null, 'about' => $about];
            }
            if (count($out) >= $wanted) {
                break;
            }
        }
        if (count($out) < self::MINIMUM) {
            throw AiException::permanent('no_products', 'Only '.count($out).' products with a confirmed website were found for this list; at least '.self::MINIMUM.' are needed. Add products to the directory or choose a wider topic.');
        }

        return $out;
    }

    /** Give every listed product a link to its website, also when the model forgot it. */
    public static function ensureLinks(string $html, array $products): string
    {
        $parts = preg_split('/(?=<h[23]\b)/i', $html) ?: [$html];
        foreach ($products as $product) {
            foreach ($parts as $i => $part) {
                if (! self::isAbout($part, $product['name'])) {
                    continue;
                }
                if (! self::linksTo($part, $product['url'])) {
                    $host = preg_replace('/^www\./', '', (string) parse_url($product['url'], PHP_URL_HOST));
                    $parts[$i] = rtrim($part).'<p>Website: <a href="'.e($product['url']).'" target="_blank" rel="nofollow noopener noreferrer">'.e($host).'</a></p>';
                }
                break;
            }
        }

        return implode('', $parts);
    }

    /** @return list<string> names of the products without a section that links to their website */
    public static function missing(string $html, array $products): array
    {
        $parts = preg_split('/(?=<h[23]\b)/i', $html) ?: [];

        return array_values(array_column(array_filter($products, function (array $p) use ($parts) {
            foreach ($parts as $part) {
                if (self::isAbout($part, $p['name']) && self::linksTo($part, $p['url'])) {
                    return false;
                }
            }

            return true;
        }), 'name'));
    }

    private static function isAbout(string $part, string $name): bool
    {
        return preg_match('#^<h[23]\b[^>]*>(.*?)</h[23]>#is', $part, $m) === 1 && ArticleBrief::occurrences($name, ArticleHtml::text($m[1])) > 0;
    }

    private static function linksTo(string $part, string $url): bool
    {
        return in_array(rtrim($url, '/'), array_map(fn ($h) => rtrim($h, '/'), ArticleHtml::hrefs($part)), true);
    }

    /** @return list<Product> products of the directory that share words with the topic, closest first */
    private function catalogue(string $topic): array
    {
        $words = TextSimilarity::tokens($topic);
        $scored = [];
        Product::query()->where('status', ProductStatus::Published->value)->whereNotNull('website_url')->with(['categories:id,name', 'tags:id,name'])
            ->select(['id', 'name', 'slug', 'tagline', 'website_url'])->lazyById(200)
            ->each(function (Product $p) use ($words, &$scored) {
                $text = $p->name.' '.$p->tagline.' '.$p->categories->pluck('name')->implode(' ').' '.$p->tags->pluck('name')->implode(' ');
                $score = count(array_intersect($words, TextSimilarity::tokens($text)));
                if ($score > 0) {
                    $scored[] = ['score' => $score, 'product' => $p];
                }
            });
        usort($scored, fn ($a, $b) => $b['score'] <=> $a['score']);

        return array_column(array_slice($scored, 0, 40), 'product');
    }

    private function known(string $name, ?string $host): ?Product
    {
        $query = fn () => Product::query()->where('status', ProductStatus::Published->value)->whereNotNull('website_url');

        return $query()->whereRaw('lower(name) = ?', [mb_strtolower($name)])->first()
            // One company can have several products on one address: the names must be related too.
            ?? ($host === null ? null : $query()->where('website_host', $host)->get()
                ->first(fn (Product $p) => str_contains(self::plain($p->name), self::plain($name)) || str_contains(self::plain($name), self::plain($p->name))));
    }

    /** What the website says about itself, or null when it does not answer or does not name the product. */
    private function confirm(string $name, string $url): ?string
    {
        try {
            $body = mb_scrub($this->fetcher->withLimits(totalTimeoutSeconds: 8)->get($url)->body);
        } catch (UnsafeUrlException|FetchFailedException) {
            return null;
        }
        $title = preg_match('#<title[^>]*>(.*?)</title>#is', $body, $m) ? ArticleHtml::text($m[1]) : '';
        $description = '';
        foreach (preg_match_all('#<meta\b[^>]*>#i', $body, $tags) ? $tags[0] : [] as $tag) {
            if (preg_match('/\b(?:name|property)\s*=\s*["\'](?:og:)?description["\']/i', $tag) && preg_match('/\bcontent\s*=\s*(["\'])(.*?)\1/is', $tag, $m)) {
                $description = ArticleHtml::text($m[2]);
                break;
            }
        }
        $text = ArticleHtml::text((string) preg_replace('#<(script|style|noscript|svg)\b.*?</\1>#is', ' ', $body));
        $all = $title.' '.$description.' '.$text;
        if (! str_contains(self::plain($all), self::plain($name)) || preg_match('/\b(?:domain (?:name )?(?:is|may be) (?:available )?for sale|buy this domain|parked (?:free|domain))\b/i', $all)) {
            return null;
        }

        return Str::limit(trim($title.'. '.$description.' '.Str::limit($text, 500)), 900);
    }

    /** The address without tracking parameters; https only. */
    private static function address(string $url): ?string
    {
        $url = trim($url);
        $parts = parse_url(preg_match('#^https?://#i', $url) ? $url : 'https://'.$url);
        if (! is_array($parts) || ! str_contains($parts['host'] ?? '', '.') || isset($parts['user']) || isset($parts['port'])) {
            return null;
        }

        return 'https://'.strtolower($parts['host']).($parts['path'] ?? '/');
    }

    private static function plain(string $text): string
    {
        return (string) preg_replace('/[^\p{L}\p{N}]+/u', '', mb_strtolower($text));
    }
}
