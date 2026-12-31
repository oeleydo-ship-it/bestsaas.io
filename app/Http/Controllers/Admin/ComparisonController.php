<?php

namespace App\Http\Controllers\Admin;

use App\Domain\Admin\Models\AuditLog;
use App\Domain\Catalog\Enums\ProductStatus;
use App\Domain\Catalog\Models\Product;
use App\Domain\Discovery\Models\Comparison;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/** Written comparisons. A published one is linked, listed in the sitemap and indexable; other pairs are not. */
class ComparisonController extends AdminController
{
    /** A published page needs text of its own. */
    private const MIN_SUMMARY = 120;

    public function index(): Response
    {
        return Inertia::render('Admin/Comparisons/Index', [
            'min_summary' => self::MIN_SUMMARY,
            'comparisons' => Comparison::query()->with(['productA:id,name,slug,status', 'productB:id,name,slug,status'])->latest('updated_at')->latest('id')->paginate(25)
                ->through(fn (Comparison $c) => [
                    'id' => $c->id,
                    'products' => [$c->productA?->only(['name', 'slug']), $c->productB?->only(['name', 'slug'])],
                    'summary' => $c->summary,
                    'published' => $c->published_at !== null,
                    // A published comparison is hidden while one of its products is.
                    'visible' => $c->published_at !== null && $c->productA?->status === ProductStatus::Published && $c->productB?->status === ProductStatus::Published,
                    'path' => $c->productA && $c->productB ? $c->path() : null,
                ]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $slug = ['required', 'string', Rule::exists('products', 'slug')->where('status', ProductStatus::Published->value)->whereNull('deleted_at')];
        $slugs = $request->validate(['a' => $slug, 'b' => [...$slug, 'different:a']], [
            'exists' => 'No published product has this address.', 'b.different' => 'Choose two different products.',
        ]);
        $data = $this->validated($request);
        $ids = Product::query()->whereIn('slug', $slugs)->orderBy('id')->pluck('id');
        if (Comparison::query()->where('product_a_id', $ids[0])->where('product_b_id', $ids[1])->exists()) {
            throw ValidationException::withMessages(['a' => 'These two already have a comparison. Edit it below.']);
        }
        $this->save($request, new Comparison(['product_a_id' => $ids[0], 'product_b_id' => $ids[1]]), $data, 'comparison.created');

        return $this->toast(back(), 'Comparison saved.');
    }

    public function update(Request $request, Comparison $comparison): RedirectResponse
    {
        $this->save($request, $comparison, $this->validated($request), 'comparison.updated');

        return $this->toast(back(), 'Comparison saved.');
    }

    public function destroy(Request $request, Comparison $comparison): RedirectResponse
    {
        DB::transaction(function () use ($request, $comparison) {
            AuditLog::record($request->user(), 'comparison.deleted', $comparison, $comparison->only(['product_a_id', 'product_b_id', 'summary']));
            $comparison->delete();
        });

        return $this->toast(back(), 'Comparison deleted.');
    }

    /** @return array{summary: string, published: bool} */
    private function validated(Request $request): array
    {
        return $request->validate([
            'published' => ['required', 'boolean'],
            'summary' => ['required', 'string', 'max:5000', ...($request->boolean('published') ? ['min:'.self::MIN_SUMMARY] : [])],
        ], ['summary.min' => 'Write at least :min characters before publishing: who each product suits, and why.']);
    }

    /** @param  array{summary: string, published: bool}  $data */
    private function save(Request $request, Comparison $comparison, array $data, string $action): void
    {
        DB::transaction(function () use ($request, $comparison, $data, $action) {
            $comparison->fill([
                'summary' => $data['summary'],
                'published_at' => $data['published'] ? $comparison->published_at ?? now() : null,
                'reviewed_by' => $request->user()->id,
            ])->save();
            AuditLog::record($request->user(), $action, $comparison, ['published' => (bool) $data['published']]);
        });
    }
}
