<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Admin\Models\AuditLog;
use App\Domain\Content\Models\BlogWebhookConnection;
use App\Domain\Content\Models\BlogWebhookDelivery;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/** Connects a writing tool to the blog. Super Admin only: the token can publish. */
class BlogWebhookController extends Controller
{
    public function show(Request $request): Response
    {
        $connection = BlogWebhookConnection::current();

        return Inertia::render('Admin/Blog/Webhook', [
            'connection' => [
                'enabled' => $connection->enabled,
                'always_draft' => $connection->always_draft,
                'token_hint' => $connection->token_hint,
                'token_created_at' => $connection->token_created_at?->toIso8601String(),
                'last_rejected_at' => $connection->last_rejected_at?->toIso8601String(),
            ],
            'path' => route('webhooks.blog', absolute: false),
            'new_token' => $request->session()->get('blog_webhook_token'), // flashed: on this one page only
            'deliveries' => BlogWebhookDelivery::query()->with('post:id,title')->latest('id')->limit(20)->get()->map(fn (BlogWebhookDelivery $d) => [
                'id' => $d->id, 'result' => $d->result, 'title' => $d->title, 'message' => $d->message, 'fields' => $d->fields ?? [],
                'post_id' => $d->post?->id, 'created_at' => $d->created_at?->toIso8601String(),
            ])->all(),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate(['enabled' => ['required', 'boolean'], 'always_draft' => ['required', 'boolean']]);
        $connection = BlogWebhookConnection::current();
        $connection->update($data);
        AuditLog::record($request->user(), 'blog.webhook_updated', $connection, $data);

        return back()->with('toast', BlogAutomationController::toast('Connection saved.'));
    }

    public function token(Request $request): RedirectResponse
    {
        $connection = BlogWebhookConnection::current();
        $token = $connection->issueToken();
        AuditLog::record($request->user(), 'blog.webhook_token_created', $connection);

        return redirect()->route('admin.blog.webhook')->with('blog_webhook_token', $token)
            ->with('toast', BlogAutomationController::toast('New token created. Copy it now.'));
    }
}
