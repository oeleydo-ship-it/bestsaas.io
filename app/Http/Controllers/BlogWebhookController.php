<?php

namespace App\Http\Controllers;

use App\Domain\Content\Models\BlogWebhookConnection;
use App\Domain\Content\Models\BlogWebhookDelivery;
use App\Domain\Content\Webhook\IncomingArticle;
use App\Domain\Content\Webhook\ReceiveArticle;
use App\Domain\Content\Webhook\WebhookRefused;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Receives articles from writing tools (docs/BLOG_WEBHOOK.md). CSRF-exempt; the bearer token is the only key. */
class BlogWebhookController extends Controller
{
    public function __invoke(Request $request, ReceiveArticle $receive): JsonResponse
    {
        $connection = BlogWebhookConnection::current();
        if (! $connection->accepts($request->bearerToken())) {
            if ($connection->last_rejected_at === null || $connection->last_rejected_at->lt(now()->subMinute())) {
                $connection->update(['last_rejected_at' => now()]);
            }

            return $this->refuse('The bearer token is missing or wrong, or the connection is switched off.', 401);
        }
        if (! $request->isMethod('POST')) {
            return $this->connected();
        }

        // Read by hand: some senders leave out the JSON content type, and broken JSON must not pass for an empty test.
        $body = trim((string) $request->getContent());
        $payload = json_decode($body, true);
        if (! is_array($payload)) {
            $payload = $request->request->all();
            if ($payload === [] && $body !== '') {
                BlogWebhookDelivery::log('refused', [], 'The request was not valid JSON.');

                return $this->refuse('The request was not valid JSON.', 400);
            }
        }

        $article = new IncomingArticle($payload);
        if ($article->isTest()) {
            BlogWebhookDelivery::log('test', $payload, 'Connection test. No article was added.');

            return $this->connected();
        }

        try {
            $post = $receive->handle($article, $connection->always_draft);
        } catch (WebhookRefused $e) {
            BlogWebhookDelivery::log('refused', $payload, $e->getMessage(), title: $article->title());

            return $this->refuse($e->getMessage(), $e->status);
        }
        $created = $post->wasRecentlyCreated;
        BlogWebhookDelivery::log($created ? 'created' : 'updated', $payload, post: $post);

        return response()->json([
            'success' => true, 'id' => $post->id, 'status' => $post->status, 'url' => url('/blog/'.$post->slug),
            'edit_url' => route('admin.blog.edit', $post),
            'message' => $connection->always_draft && $article->publication()['status'] !== 'draft'
                ? 'Saved as a draft, because "Always save as draft" is on under Admin > Blog > Webhook.'
                : ($created ? 'Article added.' : 'Article updated.'),
        ], $created ? 201 : 200);
    }

    private function connected(): JsonResponse
    {
        return response()->json(['success' => true, 'message' => 'Connected to the '.config('app.name').' blog.']);
    }

    private function refuse(string $message, int $status): JsonResponse
    {
        return response()->json(['success' => false, 'message' => $message], $status);
    }
}
