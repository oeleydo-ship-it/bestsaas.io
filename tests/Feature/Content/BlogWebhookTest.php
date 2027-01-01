<?php

use App\Domain\Content\Jobs\RefreshBlogSitemapJob;
use App\Domain\Content\Models\BlogPost;
use App\Domain\Content\Models\BlogWebhookConnection;
use App\Domain\Content\Models\BlogWebhookDelivery;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Inertia\Testing\AssertableInertia as Page;

beforeEach(function () {
    Queue::fake([RefreshBlogSitemapJob::class]);
    $this->travelTo('2026-12-20 10:00:00');
    $this->token = BlogWebhookConnection::current()->issueToken();
    $this->send = fn (array $body, ?string $token = null) => $this->withToken($token ?? $this->token)->postJson('/webhooks/blog', $body);
});

it('refuses requests without the right token and stores nothing', function () {
    $this->postJson('/webhooks/blog', ['title' => 'A', 'content' => 'B'])->assertUnauthorized();
    ($this->send)(['title' => 'A', 'content' => 'B'], 'bsw_wrong')->assertUnauthorized()->assertJson(['success' => false]);
    BlogWebhookConnection::current()->update(['enabled' => false]);
    ($this->send)(['title' => 'A', 'content' => 'B'])->assertUnauthorized();
    BlogWebhookConnection::current()->update(['enabled' => true, 'token_hash' => null]);
    ($this->send)(['title' => 'A', 'content' => 'B'])->assertUnauthorized();
    expect(BlogPost::query()->count())->toBe(0)->and(BlogWebhookDelivery::query()->count())->toBe(0)->and(BlogWebhookConnection::current()->last_rejected_at)->not->toBeNull();
});

it('answers a connection test without adding an article', function (array $body) {
    ($this->send)($body)->assertOk()->assertJson(['success' => true]);
    expect(BlogPost::query()->count())->toBe(0);
})->with([[[]], [['event' => 'connection.test', 'title' => 'Sample', 'content' => 'x']], [['type' => 'ping']], [['test' => true, 'article' => ['title' => 'x', 'content' => 'y']]]]);

it('answers GET with a valid token only', function () {
    $this->withToken($this->token)->get('/webhooks/blog')->assertOk()->assertJson(['success' => true]);
    $this->withToken('nope')->get('/webhooks/blog')->assertUnauthorized();
});

it('adds a clean draft from HTML', function () {
    $r = ($this->send)([
        'id' => 77, 'title' => 'Choosing a CRM & more', 'content_html' => '<h1>Choosing a CRM &amp; more</h1><h2>Why</h2><p onclick="x()">Text <a href="javascript:alert(1)">bad</a></p><script>alert(1)</script><h1>Second</h1>',
        'meta_title' => 'CRM guide', 'meta_description' => 'About CRMs.', 'featured_image' => ['url' => 'https://img.example/a.jpg', 'alt' => 'A desk'], 'tags' => 'crm, sales', 'category' => ['name' => 'Guides'],
        'faq' => [['question' => 'Why?', 'answer' => 'Because.'], 'junk'],
    ])->assertCreated()->assertJson(['success' => true, 'status' => 'draft']);
    $post = BlogPost::query()->sole();
    expect($r->json('id'))->toBe($post->id)->and($post->title)->toBe('Choosing a CRM & more')->and($post->status)->toBe('draft')->and($post->published_at)->toBeNull()
        ->and($post->content)->not->toContain('script')->not->toContain('onclick')->not->toContain('javascript')->not->toContain('<h1')->toContain('<h2>Second</h2>')->not->toContain('Choosing a CRM')
        ->and($post->cover_image_url)->toBe('https://img.example/a.jpg')->and($post->cover_image_alt)->toBe('A desk')->and($post->tags)->toBe(['crm', 'sales'])->and($post->category)->toBe('Guides')
        ->and($post->faq_schema)->toHaveCount(1)->and($post->reading_time_minutes)->toBeGreaterThan(0);
    $this->get('/blog/'.$post->slug)->assertNotFound();
});

it('publishes when the sender says so, also out of an envelope and in Markdown', function () {
    $r = ($this->send)(['event' => 'article.published', 'data' => ['article' => ['title' => 'Hello there', 'slug' => 'hello', 'content' => "## One\n\nSome **bold** text.\n\n![x](https://img.example/b.png)", 'status' => 'published']]])->assertCreated();
    $post = BlogPost::query()->sole();
    expect($post->status)->toBe('published')->and($post->content)->toContain('<strong>bold</strong>')->toContain('<img')->and($r->json('url'))->toEndWith('/blog/hello');
    $this->get('/blog/hello')->assertOk();
    Queue::assertPushed(RefreshBlogSitemapJob::class);
});

it('schedules a future article', function () {
    ($this->send)(['title' => 'Later', 'content' => 'Text', 'status' => 'publish', 'published_at' => '2026-12-25T09:00:00+04:00'])->assertCreated();
    expect(BlogPost::query()->sole())->status->toBe('scheduled')->and(BlogPost::query()->sole()->published_at->toDateTimeString())->toBe('2026-12-25 05:00:00');
    ($this->send)(['title' => 'Odd', 'content' => 'Text', 'status' => 'publish', 'published_at' => 'not a date'])->assertStatus(422);
    ($this->send)(['title' => 'No date', 'content' => 'Text', 'status' => 'scheduled'])->assertCreated()->assertJson(['status' => 'draft']);
});

it('updates the same article instead of adding it twice', function () {
    $body = ['id' => 'abc', 'title' => 'First', 'content' => '<p>One</p>', 'excerpt' => 'Short', 'status' => 'published'];
    ($this->send)($body)->assertCreated();
    ($this->send)(['title' => 'Better', 'content' => '<p>Two</p>'] + array_diff_key($body, ['excerpt' => 1]))->assertOk()->assertJson(['message' => 'Article updated.']);
    $post = BlogPost::query()->sole();
    expect($post->title)->toBe('Better')->and($post->slug)->toBe('first')->and($post->excerpt)->toBe('Short');

    // Without an id the title decides.
    ($this->send)(['title' => 'No id', 'content' => 'a'])->assertCreated();
    ($this->send)(['title' => 'No id', 'content' => 'b'])->assertOk();
    expect(BlogPost::query()->count())->toBe(2);
});

it('leaves a live article alone when it is sent as a draft', function () {
    ($this->send)(['id' => 1, 'title' => 'Live', 'content' => 'Old', 'status' => 'published'])->assertCreated();
    ($this->send)(['id' => 1, 'title' => 'Live', 'content' => 'New'])->assertStatus(409);
    BlogWebhookConnection::current()->update(['always_draft' => true]);
    ($this->send)(['id' => 1, 'title' => 'Live', 'content' => 'New', 'status' => 'published'])->assertStatus(409);
    expect(BlogPost::query()->sole()->content)->toContain('Old');
    ($this->send)(['id' => 2, 'title' => 'Other', 'content' => 'New', 'status' => 'published'])->assertCreated()->assertJson(['status' => 'draft']);
});

it('adds an article again after it was deleted here', function () {
    ($this->send)(['id' => 5, 'title' => 'Again', 'content' => 'Text'])->assertCreated();
    BlogPost::query()->sole()->delete();
    ($this->send)(['id' => 5, 'title' => 'Again', 'content' => 'Text'])->assertCreated();
    expect(BlogPost::query()->sole()->slug)->toBe('again-2');
});

it('says what is wrong and records the field names, never the values', function () {
    ($this->send)(['headline_text' => 'secret value', 'content' => 'x'])->assertStatus(422)->assertJsonPath('success', false);
    ($this->send)(['title' => 'No text'])->assertStatus(422);
    $this->call('POST', '/webhooks/blog', server: ['HTTP_AUTHORIZATION' => 'Bearer '.$this->token, 'CONTENT_TYPE' => 'application/json'], content: '{"title": ')->assertStatus(400);
    expect(BlogWebhookDelivery::query()->pluck('result')->unique()->all())->toBe(['refused'])->and(BlogWebhookDelivery::query()->first()->fields)->toBe(['headline_text', 'content'])
        ->and(json_encode(DB::table('blog_webhook_deliveries')->get()))->not->toContain('secret value');
});

it('lets only super admins manage the connection and shows a token once', function () {
    foreach (['admin', 'user'] as $role) {
        $this->actingAs(roleUser($role))->get('/admin/blog/webhook')->assertForbidden();
        $this->post('/admin/blog/webhook/token')->assertForbidden();
        $this->put('/admin/blog/webhook', ['enabled' => true, 'always_draft' => false])->assertForbidden();
    }
    $this->actingAs(roleUser('super_admin'))->post('/admin/blog/webhook/token')->assertRedirect('/admin/blog/webhook');
    $token = null;
    $this->get('/admin/blog/webhook')->assertOk()->assertInertia(function (Page $p) use (&$token) {
        $p->component('Admin/Blog/Webhook')->where('path', '/webhooks/blog');
        $token = $p->toArray()['props']['new_token'];
    });
    expect($token)->toStartWith('bsw_')->and(json_encode([DB::table('blog_webhook_connections')->get(), DB::table('audit_logs')->get()]))->not->toContain($token);
    $this->get('/admin/blog/webhook')->assertInertia(fn (Page $p) => $p->where('new_token', null));

    ($this->send)(['title' => 'Old token', 'content' => 'x'])->assertUnauthorized();
    ($this->send)(['title' => 'New token', 'content' => 'x'], $token)->assertCreated();
    $this->put('/admin/blog/webhook', ['enabled' => false, 'always_draft' => true])->assertSessionHasNoErrors();
    expect(BlogWebhookConnection::current())->enabled->toBeFalse()->always_draft->toBeTrue();
});

describe('SoWriter', function () {
    beforeEach(function () {
        // Exactly what SoWriter's custom webhook sends: no excerpt, and "id" is the id we answered with last time.
        $this->article = fn (array $changes = []) => $changes + [
            'id' => null, 'title' => 'What a directory does', 'seo_title' => 'Directories', 'slug' => 'what-a-directory-does', 'meta_description' => 'How directories help buyers.',
            'content_markdown' => "## One\n\nText.", 'content_html' => '<h2>One</h2><p>Text.</p>', 'target_keyword' => 'software directory', 'status' => 'draft',
        ];
    });

    it('uses the meta description as excerpt until an editor writes one', function () {
        $id = ($this->send)(($this->article)())->assertCreated()->json('id');
        expect(BlogPost::query()->sole()->excerpt)->toBe('How directories help buyers.');
        ($this->send)(($this->article)(['id' => (string) $id, 'meta_description' => 'A newer text.']))->assertOk();
        expect(BlogPost::query()->sole()->excerpt)->toBe('A newer text.');
        BlogPost::query()->sole()->update(['excerpt' => 'Written by hand']);
        ($this->send)(($this->article)(['id' => (string) $id, 'meta_description' => 'Newest text.']))->assertOk();
        expect(BlogPost::query()->sole())->excerpt->toBe('Written by hand')->meta_description->toBe('Newest text.');
        BlogPost::query()->sole()->update(['excerpt' => null]);
        ($this->send)(($this->article)(['id' => (string) $id]))->assertOk();
        expect(BlogPost::query()->sole()->excerpt)->toBe('How directories help buyers.');
    });

    it('keeps a draft as a draft and goes live at once when SoWriter publishes it', function () {
        $draft = ($this->send)(($this->article)())->assertCreated()->assertJson(['status' => 'draft']);
        expect($draft->json('edit_url'))->toEndWith('/admin/blog/'.$draft->json('id').'/edit');
        $this->get('/blog/what-a-directory-does')->assertNotFound();

        ($this->send)(($this->article)(['id' => (string) $draft->json('id'), 'status' => 'publish']))->assertOk()->assertJson(['id' => $draft->json('id'), 'status' => 'published']);
        $this->get('/blog/what-a-directory-does')->assertOk();
    });

    it('says why an article that should go live stayed a draft', function () {
        BlogWebhookConnection::current()->update(['always_draft' => true]);
        $r = ($this->send)(($this->article)(['status' => 'publish']))->assertCreated()->assertJson(['status' => 'draft']);
        expect($r->json('message'))->toContain('Always save as draft');
    });

    it('updates the article when our own id comes back, also after a new title or a deletion', function () {
        $id = ($this->send)(($this->article)())->assertCreated()->json('id');
        ($this->send)(($this->article)(['id' => (string) $id, 'title' => 'A new title']))->assertOk()->assertJson(['id' => $id]);
        expect(BlogPost::query()->sole()->title)->toBe('A new title');

        BlogPost::query()->sole()->delete();
        $again = ($this->send)(($this->article)(['id' => (string) $id]))->assertCreated()->json('id');
        ($this->send)(($this->article)(['id' => (string) $again]))->assertOk()->assertJson(['id' => $again]);
        expect(BlogPost::query()->count())->toBe(1);
    });

    it('never takes the id of another tool for one of ours', function () {
        $id = ($this->send)(($this->article)())->assertCreated()->json('id');
        ($this->send)(['id' => $id, 'title' => 'Something else', 'content' => 'Other'])->assertCreated();
        $byHand = BlogPost::query()->create(['title' => 'By hand', 'slug' => 'by-hand', 'content' => '<p>Mine</p>', 'status' => 'draft']);
        ($this->send)(['id' => $byHand->id, 'title' => 'By hand', 'content' => 'Other'])->assertCreated();
        ($this->send)(['id' => '99999999999999999999999', 'title' => 'Long id', 'content' => 'Other'])->assertCreated();
        expect($byHand->fresh()->content)->toBe('<p>Mine</p>')->and(BlogPost::query()->count())->toBe(5);
    });
});
