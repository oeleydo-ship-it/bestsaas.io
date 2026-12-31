<?php

use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\Product;
use App\Domain\Content\Models\BlogPost;
use App\Domain\Discovery\Jobs\SitemapGenerator;
use App\Domain\Discovery\Models\Comparison;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/*
| What a search engine meets on the public pages: every address in the sitemap must be worth indexing, every list must
| be reachable to its end, and nothing private, unpublished or duplicated may be offered.
*/

beforeEach(function () {
    Cache::flush();
    Storage::fake('local');
    config(['legacy.enabled' => false]);
    $this->category = Category::query()->where('slug', 'crm')->firstOrFail();
    $this->products = Product::factory()->published()->count(26)->sequence(fn ($s) => ['name' => "Tool {$s->index}", 'slug' => "tool-{$s->index}", 'tagline' => "Helps team number {$s->index} sell"])->create();
    $this->category->products()->attach($this->products->pluck('id'));
});

/** @return array{status: int, title: string, description: string, canonical: string, robots: string, html: string} */
function crawl(string $url): array
{
    $res = test()->get($url);
    $html = (string) $res->getContent();
    $tag = fn (string $re) => preg_match($re, $html, $m) ? html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5) : '';

    return [
        'status' => $res->getStatusCode(),
        'title' => $tag('#<title inertia>(.*?)</title>#s'),
        'description' => $tag('#<meta inertia="description" name="description" content="([^"]*)"#'),
        'canonical' => $tag('#<link inertia="canonical" rel="canonical" href="([^"]*)"#'),
        'robots' => $tag('#<meta inertia="robots" name="robots" content="([^"]*)"#'),
        'html' => $html,
    ];
}

/** @return list<string> */
function sitemapUrls(): array
{
    (new SitemapGenerator)->handle();
    preg_match_all('#<loc>([^<]+)</loc>#', (string) Storage::disk('local')->get(SitemapGenerator::DIR.'/sitemap-all.xml'), $m);

    return array_map(html_entity_decode(...), $m[1]);
}

it('offers only pages that answer 200, are indexable, name themselves as canonical and have a title and description of their own', function () {
    [$a, $b, $c] = $this->products->all();
    Comparison::query()->create(['product_a_id' => $a->id, 'product_b_id' => $b->id, 'summary' => 'Tool 0 is simpler; Tool 1 does more.', 'published_at' => now()]);
    DB::table('product_alternatives')->insert(['product_id' => $a->id, 'alternative_product_id' => $c->id, 'position' => 1, 'reason' => 'Cheaper', 'created_at' => now(), 'updated_at' => now()]);
    BlogPost::query()->create(['title' => 'How to choose a CRM', 'slug' => 'choose-crm', 'excerpt' => 'Questions to ask first.', 'content' => '<p>Text</p>', 'status' => 'published', 'published_at' => now()->subDay()]);

    $urls = sitemapUrls();
    foreach (['/', '/software', '/software/tool-0', '/categories/crm', '/alternatives/tool-0', '/compare/tool-0-vs-tool-1', '/blog/choose-crm', '/finder'] as $path) {
        expect($urls)->toContain($path === '/' ? url('/').'/' : url($path));
    }

    $seen = ['title' => [], 'description' => []];
    foreach ($urls as $url) {
        $page = crawl($url);
        expect($page['status'])->toBe(200, $url)
            ->and($page['robots'])->toBe('index, follow', $url)
            ->and($page['canonical'])->toBe(rtrim($url, '/'), $url)
            ->and($page['html'])->toContain('data-server-fallback');
        foreach (['title', 'description'] as $field) {
            expect($page[$field])->not->toBe('', $url);
            $seen[$field][$page[$field]][] = $url;
        }
    }
    expect(array_filter($seen['title'], fn ($u) => count($u) > 1))->toBe([])
        ->and(array_filter($seen['description'], fn ($u) => count($u) > 1))->toBe([]);
});

it('lets crawlers reach the end of each list, and stops there', function (string $path) {
    $first = crawl($path);
    expect($first['html'])->toContain('href="'.url("{$path}?page=2").'"');

    $second = crawl("{$path}?page=2");
    expect($second['status'])->toBe(200)
        ->and($second['robots'])->toBe('index, follow')
        ->and($second['canonical'])->toBe(url("{$path}?page=2"))
        ->and($second['title'])->toContain('Page 2')->not->toBe($first['title'])
        ->and($second['description'])->not->toBe($first['description']);

    $this->get("{$path}?page=3")->assertNotFound();
    expect(crawl("{$path}?page=1")['canonical'])->toBe(url($path));
})->with(['/software', '/categories/crm', '/alternatives']);

it('keeps filtered, sorted and tracked copies out of the index', function () {
    foreach (['/software?free=1', '/software?needs[]=sso', '/software?sort=name', '/software?q=tool&page=2', '/categories/crm?pricing=free', '/finder?budget=50', '/search?q=tool', '/shortlist', '/compare/tool-0-vs-tool-1', '/alternatives/tool-0'] as $path) {
        expect(crawl($path)['robots'])->toBe('noindex, follow', $path);
    }
    foreach (['/software', '/alternatives', '/compare', '/categories', '/about', '/software/tool-0', '/blog'] as $path) {
        expect(crawl("{$path}?utm_source=x&made_up=1")['canonical'])->toBe(url($path), $path);
    }
});

it('leaves out empty categories, unpublished listings, drafts and private pages', function () {
    Category::factory()->create(['slug' => 'empty']);
    Product::factory()->create(['slug' => 'hidden']);
    Comparison::query()->create(['product_a_id' => $this->products[2]->id, 'product_b_id' => $this->products[3]->id, 'summary' => 'Draft', 'published_at' => null]);

    $paths = array_map(fn ($u) => (string) parse_url($u, PHP_URL_PATH), sitemapUrls());
    expect($paths)->not->toContain('/categories/empty', '/software/hidden', '/alternatives/hidden', '/compare/tool-2-vs-tool-3', '/alternatives/tool-1')
        ->and(array_values(preg_grep('#^/(admin|dashboard|owner|login|register|submit|shortlist|search|go|bookmarks|forum|launches)(/|$)#', $paths)))->toBe([]);

    expect(crawl('/categories/empty')['robots'])->toBe('noindex, follow');
    foreach (['/software/hidden', '/software/none', '/categories/none', '/alternatives/hidden', '/compare/hidden-vs-tool-0', '/blog/none'] as $path) {
        $this->get($path)->assertNotFound()->assertSee('content="noindex, follow"', false);
    }
    foreach (['/admin', '/dashboard', '/admin/quality'] as $path) {
        $this->get($path)->assertRedirect('/login');
    }
    expect(crawl('/login')['robots'])->toBe('noindex, follow')
        ->and($this->get('/robots.txt')->getContent())->toContain("Disallow: /admin\n", "Disallow: /go/\n")->not->toContain('Disallow: /software', 'Disallow: /search');
});

it('gives crawlers without JavaScript the sourced prices, facts and editors view', function () {
    $p = $this->products[0];
    $source = ['source_url' => 'https://tool.example/pricing', 'checked_at' => '2026-12-01'];
    $p->pricingRules()->create(['plan' => 'Team', 'kind' => 'per_seat', 'interval' => 'month', 'amount_minor' => 1250, 'currency' => 'USD'] + $source);
    $p->pricingRules()->create(['plan' => 'Rumoured', 'kind' => 'free']);
    $p->facts()->create(['key' => 'sso', 'supported' => true] + $source);
    $p->forceFill(['editorial' => ['best_for' => 'Small <b>sales</b> teams']])->save();

    foreach (['/software/tool-0' => '', '/compare/tool-0-vs-tool-1' => 'Tool 0: '] as $path => $prefix) {
        $html = str(crawl($path)['html'])->after('data-server-fallback')->value();
        expect($html)->toContain("<p>{$prefix}Price: Team, monthly: USD 12.50 per person per month; source https://tool.example/pricing, checked 2026-12-01</p>")
            ->not->toContain('Rumoured', '<b>sales');
    }
    expect(crawl('/software/tool-0')['html'])->toContain('Best for: Small &lt;b&gt;sales&lt;/b&gt; teams');
});
