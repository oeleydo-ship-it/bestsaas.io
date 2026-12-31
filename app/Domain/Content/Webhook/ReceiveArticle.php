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
        $externalId = $article->externalId();

        $post = DB::transaction(function () use ($article, $data, $publication, $externalId) {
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
                    throw new WebhookRefused('This article is already live and was sent as a draft, so it was left unchanged. Send it as published, or edit it in the blog admin.', 409);
                }
            } elseif ($publication['status'] !== 'draft') {
                $data += $publication; // a draft sent again keeps the state an editor gave it here
            } elseif ($post->status === 'scheduled') {
                $data += $publication; // new text that nobody has approved must not go out by itself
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
}
