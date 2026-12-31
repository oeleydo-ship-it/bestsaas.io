<?php

namespace App\Domain\Content\Webhook;

use App\Domain\Content\Automation\ArticleHtml;
use App\Domain\Content\Automation\BlogSlug;
use App\Support\Security\HtmlSanitizer;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/** Reads an article out of a webhook body. Writing tools name the same things differently, so each field has several names. */
final class IncomingArticle
{
    private const MAX_CONTENT = 250000;

    private const HTML = ['content_html', 'html_content', 'body_html', 'html'];

    private const MARKDOWN = ['content_markdown', 'markdown_content', 'body_markdown', 'content_md', 'markdown'];

    private const ANY = ['content', 'body', 'article_content', 'text'];

    /** @var array<mixed> the article's own fields */
    private readonly array $fields;

    /** @param  array<mixed>  $payload */
    public function __construct(private readonly array $payload)
    {
        $fields = $payload;
        // {"event": ..., "data": {"article": {...}}} and the like: step into the envelope.
        for ($depth = 0; $depth < 3 && ! self::hasArticle($fields); $depth++) {
            foreach (['article', 'post', 'data', 'payload', 'record'] as $key) {
                if (is_array($fields[$key] ?? null) && ! array_is_list($fields[$key])) {
                    $fields = $fields[$key];
                    continue 2;
                }
            }
            break;
        }
        $this->fields = $fields;
    }

    /** @param  array<mixed>  $fields */
    private static function hasArticle(array $fields): bool
    {
        foreach (['title', 'headline', 'post_title', ...self::HTML, ...self::MARKDOWN] as $key) {
            if (filled($fields[$key] ?? null)) {
                return true;
            }
        }

        return false;
    }

    /** A "does this connection work?" request: nothing in it, or named as a test. */
    public function isTest(): bool
    {
        foreach ([$this->payload, $this->fields] as $source) {
            if (in_array($source['test'] ?? $source['is_test'] ?? false, [true, 1, '1', 'true'], true)) {
                return true;
            }
        }
        $event = $this->payload['event'] ?? $this->payload['type'] ?? $this->payload['action'] ?? $this->payload['event_type'] ?? null;

        return $this->payload === [] || (is_string($event) && preg_match('/(^|[._\-\s])(test|ping|verify|verification)($|[._\-\s])/i', $event) === 1);
    }

    public function title(): string
    {
        return $this->text(['title', 'headline', 'post_title'], 240) ?? '';
    }

    /** Stays the same when an article is sent again. Without an id from the sender, the slug or title decides. */
    public function externalId(): string
    {
        $id = $this->value(['article_id', 'external_id', 'post_id', 'id', 'uuid']);
        if ((is_string($id) || is_int($id)) && filled($id)) {
            return strlen((string) $id) <= 180 ? 'id:'.$id : 'sha:'.hash('sha256', (string) $id);
        }

        return 'sha:'.hash('sha256', Str::slug($this->text(['slug', 'url_slug'], 240) ?? '') ?: mb_strtolower($this->title()));
    }

    /** Some tools (SoWriter) have no id of their own and send back the id we answered with. Only a hint: it may be the sender's own number. */
    public function possiblePostId(): ?int
    {
        $id = $this->value(['article_id', 'external_id', 'post_id', 'id']);

        return (is_int($id) || is_string($id)) && preg_match('/^[1-9]\d{0,17}$/', (string) $id) === 1 ? (int) $id : null;
    }

    /** @return array{slug: ?string, title: string} what an earlier copy of this article would still share with it */
    public function identity(): array
    {
        return ['slug' => Str::slug($this->text(['slug', 'url_slug'], 240) ?? '') ?: null, 'title' => $this->title()];
    }

    /**
     * What the sender said about the article; fields it left out are missing here.
     *
     * @return array<string, mixed>
     */
    public function attributes(): array
    {
        $title = $this->title();
        if ($title === '') {
            throw new WebhookRefused('The article has no title. Send it as "title".');
        }

        return array_filter([
            'title' => $title,
            'content' => $this->content($title),
            'excerpt' => $this->text(['excerpt', 'summary', 'description'], 600),
            'meta_title' => $this->text(['meta_title', 'seo_title', 'seo.title', 'seo.meta_title', 'meta.title'], 160),
            'meta_description' => $this->text(['meta_description', 'seo_description', 'seo.description', 'seo.meta_description', 'meta.description'], 320),
            'focus_keyword' => $this->text(['focus_keyword', 'primary_keyword', 'target_keyword', 'main_keyword', 'keyword', 'seo.focus_keyword'], 120),
            'category' => $this->category(),
            'tags' => $this->tags(),
            'cover_image_url' => $this->cover(),
            'cover_image_alt' => $this->text(['featured_image_alt', 'cover_image_alt', 'image_alt', 'featured_image.alt', 'cover_image.alt', 'image.alt'], 200),
            'faq_schema' => $this->faq(),
        ], fn ($v) => $v !== null && $v !== []);
    }

    public function slug(): string
    {
        return BlogSlug::unique($this->text(['slug', 'url_slug'], 180) ?? $this->title());
    }

    /**
     * Anything unclear is a draft.
     *
     * @return array{status: string, published_at: ?Carbon}
     */
    public function publication(): array
    {
        $draft = ['status' => 'draft', 'published_at' => null];
        $status = $this->value(['status', 'post_status', 'publish_status', 'state']);
        if ($status === null) {
            $flag = $this->value(['published', 'is_published', 'publish']);
            $status = in_array($flag, [true, 1, '1', 'true'], true) ? 'published' : 'draft';
        }
        $status = is_string($status) ? strtolower(trim($status)) : '';
        $live = in_array($status, ['publish', 'published', 'live', 'public'], true);
        if (! $live && ! in_array($status, ['scheduled', 'schedule', 'future'], true)) {
            return $draft;
        }

        $raw = $this->value(['scheduled_at', 'scheduled_for', 'publish_at', 'published_at', 'publish_date']);
        try {
            $at = is_int($raw) ? Carbon::createFromTimestamp($raw) : (is_string($raw) && trim($raw) !== '' ? Carbon::parse($raw)->utc() : null);
        } catch (\Throwable) {
            throw new WebhookRefused('The publication date could not be read. Use a format such as 2027-01-31T09:00:00Z.');
        }
        if ($at?->isFuture()) {
            return ['status' => 'scheduled', 'published_at' => $at];
        }

        return $live || $at !== null ? ['status' => 'published', 'published_at' => now()] : $draft;
    }

    private function content(string $title): string
    {
        $isMarkdown = false;
        $raw = $this->string([...self::HTML, 'content.html', 'content.rendered', 'body.html']);
        if ($raw === null && ($raw = $this->string([...self::MARKDOWN, 'content.markdown', 'body.markdown'])) !== null) {
            $isMarkdown = true;
        }
        $raw ??= $this->string(self::ANY);
        if ($raw === null) {
            throw new WebhookRefused('The article has no text. Send it as "content" (HTML or Markdown).');
        }
        if (strlen($raw) > self::MAX_CONTENT) {
            throw new WebhookRefused('The article is too long (at most '.number_format(self::MAX_CONTENT).' characters).');
        }
        if ($isMarkdown || ! HtmlSanitizer::looksLikeHtml($raw)) {
            $raw = Str::markdown(trim($raw), ['html_input' => $isMarkdown ? 'allow' : 'escape', 'allow_unsafe_links' => false]);
        }
        $html = HtmlSanitizer::sanitize($raw);
        // The page prints the title as its only H1.
        $html = (string) preg_replace_callback('#^\s*<h1\b[^>]*>(.*?)</h1>#is', fn ($m) => mb_strtolower(ArticleHtml::text($m[1])) === mb_strtolower($title) ? '' : $m[0], $html);
        $html = trim((string) preg_replace('#<(/?)h1\b#i', '<$1h2', $html));
        if (ArticleHtml::text($html) === '') {
            throw new WebhookRefused('The article has no readable text.');
        }

        return $html;
    }

    private function category(): ?string
    {
        $value = $this->value(['category', 'category_name', 'categories']);
        $value = is_array($value) && array_is_list($value) ? ($value[0] ?? null) : $value;
        $value = is_array($value) ? ($value['name'] ?? null) : $value;

        return is_string($value) ? $this->clean($value, 80) : null;
    }

    /** @return ?list<string> */
    private function tags(): ?array
    {
        $value = $this->value(['tags', 'keywords']);
        $value = is_string($value) ? explode(',', $value) : $value;

        return is_array($value) ? BlogSlug::tags(array_map(fn ($t) => is_array($t) ? ($t['name'] ?? null) : $t, $value)) : null;
    }

    private function cover(): ?string
    {
        $url = $this->string(['featured_image_url', 'featured_image', 'cover_image_url', 'cover_image', 'image_url', 'image', 'thumbnail_url', 'thumbnail',
            'featured_image.url', 'featured_image.src', 'cover_image.url', 'image.url', 'image.src']);

        // Pages only load images over https.
        return $url !== null && strlen($url) <= 500 && preg_match('#^https://#i', $url) && filter_var($url, FILTER_VALIDATE_URL) ? $url : null;
    }

    /** @return ?list<array{question: string, answer: string}> */
    private function faq(): ?array
    {
        $value = $this->value(['faq', 'faqs', 'faq_schema']);
        if (! is_array($value) || ! array_is_list($value)) {
            return null;
        }
        $out = [];
        foreach ($value as $item) {
            $q = is_string($item['question'] ?? null) ? $this->clean($item['question'], 300) : null;
            $a = is_string($item['answer'] ?? null) ? $this->clean($item['answer'], 1500) : null;
            if ($q !== null && $a !== null) {
                $out[] = ['question' => $q, 'answer' => $a];
            }
        }

        return array_slice($out, 0, 15);
    }

    /** @param  list<string>  $names  the first one that has a value; "a.b" looks inside a */
    private function value(array $names): mixed
    {
        foreach ($names as $name) {
            $value = data_get($this->fields, $name);
            if ($value !== null && $value !== '' && $value !== []) {
                return $value;
            }
        }

        return null;
    }

    /** @param  list<string>  $names */
    private function string(array $names): ?string
    {
        foreach ($names as $name) {
            $value = data_get($this->fields, $name);
            if (is_string($value) && trim($value) !== '') {
                return trim($value);
            }
        }

        return null;
    }

    /** @param  list<string>  $names */
    private function text(array $names, int $max): ?string
    {
        $value = $this->string($names);

        return $value === null ? null : $this->clean($value, $max);
    }

    private function clean(string $value, int $max): ?string
    {
        return trim(mb_substr(ArticleHtml::text($value), 0, $max)) ?: null;
    }
}
