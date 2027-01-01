<?php

namespace App\Domain\Content\Webhook;

use App\Domain\Content\Jobs\RefreshBlogSitemapJob;
use App\Domain\Content\Models\BlogPost;
use App\Domain\Content\Services\SeoAnalyzer;
use Illuminate\Support\Facades\DB;

/** Saves an article sent by a writing tool as a blog post. */
final class ReceiveArticle
{
    public function handle(IncomingArticle $article, bool $alwaysDraft): BlogPost
    {
        $data = $article->attributes();
        $publication = $alwaysDraft ? ['status' => 'draft', 'published_at' => null] : $article->publication();
        $externalId = $this->knownId($article);

        $post = DB::transaction(function () use ($article, $alwaysDraft, $data, $publication, $externalId) {
            // The same article sent twice at once must not become two posts.
            DB::select('select pg_advisory_xact_lock(hashtextextended(?, 0))', ['blog-webhook:'.$externalId]);
            // A post deleted here lets go of the id: sending the article again adds it anew.
            BlogPost::onlyTrashed()->where('webhook_external_id', $externalId)->toBase()->update(['webhook_external_id' => null]);
            $post = BlogPost::query()->where('webhook_external_id', $externalId)->lockForUpdate()->first();

            if ($post === null) {
                $post = new BlogPost;
                $post->webhook_external_id = $externalId;
                $data += ['slug' => $article->slug()] + $publication;
            } elseif ($post->status === 'published') {
                if ($publication['status'] !== 'published') {
                    throw new WebhookRefused($alwaysDraft
                        ? 'This article is already live and was left unchanged, because "Always save as draft" is on under Admin > Blog > Webhook. Switch it off to let updates through.'
                        : 'This article is already live and was sent as a draft, so it was left unchanged. Send it as published, or edit it in the blog admin.', 409);
                }
            } elseif ($publication['status'] !== 'draft') {
                $data += $publication; // a draft sent again keeps the state an editor gave it here
            } elseif ($post->status === 'scheduled') {
                $data += $publication; // new text that nobody has approved must not go out by itself
            }

            // No excerpt sent: the meta description stands in, but never replaces what an editor wrote.
            if (! isset($data['excerpt']) && isset($data['meta_description']) && (blank($post->excerpt) || $post->excerpt === $post->meta_description)) {
                $data['excerpt'] = $data['meta_description'];
            }
            $post->fill($data);
            $analysis = SeoAnalyzer::analyze($post->attributesToArray());
            $post->fill(['seo_score' => $analysis['score'], 'reading_time_minutes' => $analysis['reading_time_minutes']])->save();

            return $post;
        });
        if ($post->status === 'published') {
            RefreshBlogSitemapJob::dispatch();
        }

        return $post;
    }

    /** The id this article is stored under, also when the sender returns our own post id instead of one of its own. */
    private function knownId(IncomingArticle $article): string
    {
        $externalId = $article->externalId();
        $postId = $article->possiblePostId();
        if ($postId === null || BlogPost::withTrashed()->where('webhook_external_id', $externalId)->exists()) {
            return $externalId;
        }
        ['slug' => $slug, 'title' => $title] = $article->identity();
        // The number alone proves nothing, so the slug or title has to match too, and only posts that came in here count.
        $known = BlogPost::withTrashed()->whereKey($postId)->whereNotNull('webhook_external_id')
            ->where(fn ($q) => $q->where('title', $title)->when($slug, fn ($q) => $q->orWhere('slug', $slug)->orWhere('webhook_external_id', 'sha:'.hash('sha256', $slug))))
            ->value('webhook_external_id');

        return $known ?? $externalId;
    }
}
