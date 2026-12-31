<?php

use App\Domain\Catalog\Models\Product;
use App\Domain\Content\Automation\ArticleBrief;
use App\Domain\Content\Automation\ArticleHtml;
use App\Domain\Content\Automation\GenerationRuns;
use App\Domain\Content\Automation\InternalLinks;
use App\Domain\Content\Automation\ListedProducts;
use App\Domain\Content\Automation\StockPhrases;
use App\Domain\Content\Automation\TopicBacklog;
use App\Domain\Content\Enums\BlogScheduleStatus as S;
use App\Domain\Content\Models\BlogAutomationSettings;
use App\Domain\Content\Models\BlogGenerationSchedule;
use App\Domain\Content\Models\BlogPost;
use App\Domain\Content\Models\BlogTopic;
use App\Support\Security\SafeFetcher;
use Illuminate\Support\Facades\Storage;
use Tests\Support\FakeBlogAi;
use Tests\Support\Ssrf\FakeDnsResolver;
use Tests\Support\Ssrf\FakeTransport;

beforeEach(function () {
    Storage::fake('local');
    $this->travelTo('2026-12-20 10:00:00');
});

function sitePage(string $html, int $status = 200): array
{
    return ['status' => $status, 'headers' => ['content-type' => 'text/html'], 'chunks' => [$html]];
}

function writeList(string $title, array $options = []): BlogGenerationSchedule
{
    $topic = app(TopicBacklog::class)->add(['title' => $title, 'primary_keyword' => 'open source crm'], 'manual');
    $entry = BlogGenerationSchedule::query()->create(['slot_key' => 'manual:'.uniqid(), 'origin' => 'manual', 'status' => S::Planned, 'blog_topic_id' => $topic->id, 'generate_at' => now(), 'timezone' => 'UTC', 'options' => $options]);
    app(GenerationRuns::class)->start($entry);

    return $entry->refresh();
}

it('tells lists of products from other topics', function (string $title, bool $list) {
    expect(ArticleBrief::asksForList($title))->toBe($list);
})->with([
    ['Best free open source CRM', true], ['list of saas crm', true], ['Top 10 invoicing tools', true], ['7 best help desk apps', true], ['HubSpot alternatives', true], ['The best CRM for small teams', true], ['a list of best free open source crm', true],
    ['How to choose the best CRM for small teams', false], ['Best practices for onboarding', false], ['7 mistakes founders make', false], ['Invoice reminders for freelancers', false], ['What is the best CRM', false],
]);

it('writes a list in which every product links to its confirmed website', function () {
    $known = Product::factory()->published()->create(['name' => 'Alphadesk', 'tagline' => 'Open source CRM', 'website_url' => 'https://alphadesk.test/']);
    app()->instance(SafeFetcher::class, new SafeFetcher(new FakeDnsResolver(['bravocrm.test' => ['93.184.216.34'], 'parked.test' => ['93.184.216.34'], 'other.test' => ['93.184.216.34'], 'charlie.test' => ['93.184.216.34']]), new FakeTransport([
        sitePage('<title>Bravo CRM</title><meta name="description" content="Open source customer records.">'),
        sitePage('<title>Parkedcrm</title><p>This domain is for sale</p>'),
        sitePage('<title>Something else</title>'),
        sitePage('<title>Charlie: the CRM</title>'),
    ])));
    $ai = FakeBlogAi::install(['enabled' => false, 'mode' => 'immediate']);
    $ai->override['products'] = fn () => ['products' => [
        ['name' => 'Alphadesk', 'website' => 'https://wrong-address.test'], // the directory knows better
        ['name' => 'Bravo CRM', 'website' => 'https://bravocrm.test/?ref=ai'],
        ['name' => 'Parkedcrm', 'website' => 'https://parked.test'],
        ['name' => 'Deltacrm', 'website' => 'https://other.test'],
        ['name' => 'Nowhere', 'website' => 'not an address'],
        ['name' => 'Charlie', 'website' => 'https://charlie.test'],
    ]];
    $entry = writeList('Best free open source CRM');

    $post = BlogPost::query()->sole();
    expect(array_column($entry->options['products']['items'], 'url'))->toBe(['https://alphadesk.test/', 'https://bravocrm.test/', 'https://charlie.test/']);
    expect(ArticleHtml::hrefs($post->content))->toContain('https://alphadesk.test/', 'https://bravocrm.test/', 'https://charlie.test/')->not->toContain('https://parked.test/');
    expect(array_column(ArticleHtml::headings($post->content), 'text'))->toContain('Alphadesk', 'Bravo CRM', 'Charlie');
    expect(collect($post->validation['checks'])->firstWhere('key', 'products')['status'])->toBe('pass')->and($post->status)->toBe('published');
    expect(app(InternalLinks::class)->exists('/software/'.$known->slug))->toBeTrue();
});

it('stops with a clear message when too few products can be confirmed', function () {
    $ai = FakeBlogAi::install(['enabled' => false]);
    $ai->override['products'] = fn () => ['products' => [['name' => 'Nowhere', 'website' => 'x']]];
    $entry = writeList('Best open source CRM');
    expect($entry->status)->toBe(S::Failed)->and($entry->error_code)->toBe('no_products')->and($ai->count('write'))->toBe(0)->and(BlogPost::query()->count())->toBe(0);
});

it('adds a forgotten website link once', function () {
    $products = [['name' => 'Bravo CRM', 'url' => 'https://www.bravo.test/', 'page' => null, 'about' => '']];
    $html = ListedProducts::ensureLinks('<p>Intro</p><h2>1. Bravo CRM</h2><p>Text</p><h2>End</h2><p>x</p>', $products);
    expect($html)->toContain('<p>Text</p><p>Website: <a href="https://www.bravo.test/"')->toContain('>bravo.test</a></p><h2>End</h2>')
        ->and(ListedProducts::ensureLinks($html, $products))->toBe($html)->and(ListedProducts::missing($html, $products))->toBe([])->and(ListedProducts::missing('<h2>Other</h2>', $products))->toBe(['Bravo CRM']);
});

it('uses the number in the topic and links only to sections that are switched on', function () {
    foreach (['Top 7 invoicing tools' => 7, 'Best invoicing tools' => 10, 'Best tools for Office 365' => 10, '2 best chat apps' => 10] as $title => $length) {
        $entry = new BlogGenerationSchedule;
        $entry->setRelation('topic', new BlogTopic(['title' => $title, 'source' => 'manual', 'format' => 'guide']));
        $brief = ArticleBrief::for(BlogAutomationSettings::current(), $entry);
        expect($brief->isList())->toBeTrue()->and($brief->listLength())->toBe($length);
    }
    config(['legacy.enabled' => false]);
    $links = app(InternalLinks::class);
    expect($links->exists('/launches'))->toBeFalse()->and($links->exists('/software'))->toBeTrue()->and(array_column($links->candidates('crm'), 'url'))->not->toContain('/launches');
});

it('notices stock phrases', function () {
    expect(StockPhrases::in('Moreover, this seamless tool is a game-changer. It’s worth noting that it works.'))->toHaveCount(4)->and(StockPhrases::in('It keeps your contacts in one place.'))->toBe([]);
});

it('sends an article full of stock phrases to an editor', function () {
    $ai = FakeBlogAi::install(['enabled' => false, 'mode' => 'immediate']);
    $bad = FakeBlogAi::article()."\n\nMoreover, it is seamless. Furthermore, it is a game-changer.";
    $ai->override['write'] = $ai->override['revise'] = fn () => ['markdown' => $bad];
    writeList('Notes on open source CRM');
    $post = BlogPost::query()->sole();
    expect($post->status)->toBe('review')->and(collect($post->validation['checks'])->firstWhere('key', 'natural')['status'])->toBe('fail');
});
