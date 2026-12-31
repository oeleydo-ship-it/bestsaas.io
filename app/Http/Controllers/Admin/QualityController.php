<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Admin\Models\AuditLog;
use App\Domain\Catalog\Models\Product;
use App\Domain\Catalog\Support\Needs;
use App\Domain\Owner\Models\ProductEditRequest;
use App\Domain\Quality\DecideListingChange;
use App\Domain\Quality\ListingData;
use App\Domain\Quality\ProposeListingChange;
use App\Domain\Quality\QualityIssues;
use App\Http\Requests\Admin\ListingDataRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Data quality: listings that need attention, changes waiting for a second person, and what was decided before. */
class QualityController extends AdminController
{
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', ProductEditRequest::class);
        $tab = in_array($request->query('tab'), ['issues', 'history'], true) ? $request->query('tab') : 'changes';
        $issue = array_key_exists((string) $request->query('issue'), QualityIssues::LABELS) ? (string) $request->query('issue') : null;

        return Inertia::render('Admin/Quality/Index', [
            'tab' => $tab,
            'issue' => $issue,
            'pending_count' => ProductEditRequest::query()->where('status', 'pending')->count(),
            'issue_types' => collect(QualityIssues::counts())->map(fn (int $n, string $key) => ['key' => $key, 'label' => QualityIssues::LABELS[$key], 'count' => $n])->values()->all(),
            'changes' => $tab === 'issues' ? null : ProductEditRequest::query()->with(['product' => fn ($q) => $q->withTrashed(), 'user:id,name', 'reviewer:id,name'])
                ->when($tab === 'changes', fn ($q) => $q->where('status', 'pending')->oldest('id'), fn ($q) => $q->where('status', '<>', 'pending')->latest('reviewed_at')->latest('id'))
                ->paginate(20)->withQueryString()->through(fn (ProductEditRequest $r) => self::present($r) + ['can_decide' => $request->user()->can('decide', $r)]),
            'listings' => $tab !== 'issues' ? null : QualityIssues::query($issue)->paginate(25)->withQueryString()->through(fn (Product $p) => [
                'id' => $p->id,
                'name' => $p->name,
                'slug' => $p->slug,
                'issues' => QualityIssues::of($p),
                'broken_links' => $p->link_broken ? array_values(array_filter(QualityIssues::links($p), fn (array $l) => $l['works'] === false)) : [],
                'duplicates' => $p->duplicate ? QualityIssues::duplicatesOf($p)->map(fn (Product $o) => ['id' => $o->id, 'name' => $o->name, 'slug' => $o->slug, 'status' => $o->status->value])->all() : [],
            ]),
        ]);
    }

    public function edit(Request $request, Product $product): Response
    {
        $this->authorize('update', $product);
        $data = ListingData::of($product);

        return Inertia::render('Admin/Products/Data', [
            'product' => ['id' => $product->id, 'name' => $product->name, 'slug' => $product->slug, 'status' => $product->status->value, 'website_url' => $product->website_url],
            'data' => ['facts' => (object) $data['facts']] + $data,
            'need_groups' => Needs::groups(),
            'currencies' => config('quality.currencies'),
            'links' => QualityIssues::links($product),
            'history' => ProductEditRequest::query()->with(['product', 'user:id,name', 'reviewer:id,name'])->where('product_id', $product->id)->latest('id')->limit(20)->get()->map(self::present(...))->all(),
            'alternatives' => DB::table('product_alternatives as pa')->join('products as p', 'p.id', '=', 'pa.alternative_product_id')->where('pa.product_id', $product->id)
                ->orderBy('pa.position')->orderBy('p.name')->get(['p.id', 'p.name', 'p.slug', 'pa.position', 'pa.reason'])->all(),
        ]);
    }

    public function propose(ListingDataRequest $request, Product $product, ProposeListingChange $propose): RedirectResponse
    {
        $change = $propose->handle($request->user(), $product, $request->sections(), $request->validated('reason'));

        return $change
            ? $this->toast(redirect()->route('admin.quality.index'), "Changes to \"{$product->name}\" sent for review.")
            : $this->toast(back(), 'Nothing has changed.', 'default');
    }

    public function approve(Request $request, ProductEditRequest $change, DecideListingChange $decide): RedirectResponse
    {
        $this->authorize('decide', $change);
        $decide->approve($request->user(), $change, $request->validate(['notes' => ['nullable', 'string', 'max:1000']])['notes'] ?? null);

        return $this->toast(back(), 'Change approved and published.');
    }

    public function reject(Request $request, ProductEditRequest $change, DecideListingChange $decide): RedirectResponse
    {
        $this->authorize('decide', $change);
        $decide->reject($request->user(), $change, $request->validate(['notes' => ['required', 'string', 'max:1000']], ['notes.required' => 'Say why, so the person who proposed it can correct it.'])['notes']);

        return $this->toast(back(), 'Change rejected. The listing stays as it was.');
    }

    /** Records what a person saw when they opened the link. */
    public function checkLink(Request $request, Product $product): RedirectResponse
    {
        $this->authorize('viewAny', ProductEditRequest::class);
        $data = $request->validate([
            'url' => ['required', 'string', Rule::in(array_column(QualityIssues::links($product), 'url'))],
            'works' => ['required', 'boolean'],
        ]);
        DB::transaction(function () use ($request, $product, $data) {
            DB::table('product_link_checks')->insert(['product_id' => $product->id, 'url' => $data['url'], 'works' => (bool) $data['works'], 'checked_by' => $request->user()->id, 'created_at' => now()]);
            AuditLog::record($request->user(), 'product.link_checked', $product, ['url' => $data['url'], 'works' => (bool) $data['works']]);
        });

        return $this->toast(back(), $data['works'] ? 'Link marked as working.' : 'Link marked as broken.');
    }

    public function dismissDuplicate(Request $request, Product $product, Product $other): RedirectResponse
    {
        $this->authorize('viewAny', ProductEditRequest::class);
        if ($product->is($other)) {
            throw ValidationException::withMessages(['duplicate' => 'Choose two different products.']);
        }
        DB::transaction(function () use ($request, $product, $other) {
            DB::table('product_duplicate_dismissals')->insertOrIgnore(['product_a_id' => min($product->id, $other->id), 'product_b_id' => max($product->id, $other->id), 'dismissed_by' => $request->user()->id, 'created_at' => now()]);
            AuditLog::record($request->user(), 'product.duplicate_dismissed', $product, ['other_id' => $other->id]);
        });

        return $this->toast(back(), 'Marked as two different products.');
    }

    /** @return array<string, mixed> */
    private static function present(ProductEditRequest $r): array
    {
        return [
            'id' => $r->id,
            'status' => $r->status,
            'product' => ['id' => $r->product_id, 'name' => $r->product?->name ?? 'Deleted listing', 'slug' => $r->product?->trashed() ? null : $r->product?->slug],
            // Requests stored before "before" existed are compared with the live listing.
            'rows' => ListingData::diff($r->before ?? ($r->product ? ListingData::of($r->product) : []), $r->proposed_changes),
            'reason' => $r->reason,
            'proposed_by' => $r->user?->name,
            'proposed_at' => $r->created_at->toDateString(),
            'reviewed_by' => $r->reviewer?->name,
            'reviewed_at' => $r->reviewed_at?->toDateString(),
            'review_notes' => $r->review_notes,
        ];
    }
}
