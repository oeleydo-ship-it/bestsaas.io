import { Button } from '@/Components/ui/Button';
import { Link, router } from '@inertiajs/react';
import { FormEvent, useState } from 'react';

export interface DirectoryFilters {
    q?: string;
    category?: string;
    tag?: string;
    pricing?: string;
    min_rating?: number;
    type?: string;
    badge?: string;
    free?: number;
    needs?: string[];
}

export interface DirectoryOptions {
    pricing: string[];
    types: string[];
    sorts: string[];
    badges?: { key: string; label: string }[];
    /** Features with a sourced answer; only the software directory filters by them. */
    need_groups?: { group: string; needs: { key: string; label: string }[] }[];
}

const labels: Record<string, string> = {
    free: 'Free',
    freemium: 'Freemium',
    paid: 'Paid',
    lifetime_deal: 'Lifetime deal',
    contact: 'Contact for pricing',
    unknown: 'Unknown',
    saas: 'SaaS',
    app: 'App',
    website: 'Website',
    ai_tool: 'AI tool',
    plugin: 'Plugin',
    other: 'Other',
    relevance: 'Best match',
    recent: 'Recently added',
    popular: 'Most popular',
    rated: 'Highest rated',
    trending: 'Trending',
    updated: 'Recently updated',
    name: 'Name, A to Z',
};
export const label = (v: string) => labels[v] ?? v;

const field = 'h-10 w-full rounded-md border border-border bg-surface px-3 text-sm text-foreground';

/** GET-form filters. `categories` is omitted on category pages (the category is fixed there). */
export function FilterSidebar({
    action,
    filters,
    sort,
    options,
    categories,
    defaultSort = 'recent',
    showSearch = true,
}: {
    action: string;
    filters: DirectoryFilters;
    sort: string;
    options: DirectoryOptions;
    categories?: { name: string; slug: string }[];
    /** Sort omitted from the URL when it equals this (search defaults to 'relevance'). */
    defaultSort?: string;
    /** Hide the text field when a dedicated search box already owns `q` (it is still submitted). */
    showSearch?: boolean;
}) {
    const [values, setValues] = useState({
        q: filters.q ?? '',
        category: filters.category ?? '',
        pricing: filters.pricing ?? '',
        type: filters.type ?? '',
        badge: filters.badge ?? '',
        min_rating: filters.min_rating ? String(filters.min_rating) : '',
        free: filters.free ? '1' : '',
        sort,
    });
    const [needs, setNeeds] = useState<string[]>(filters.needs ?? []);

    const submit = (next = values) => {
        const data: Record<string, string | string[]> = {};
        Object.entries(next).forEach(([k, v]) => {
            if (v !== '' && !(k === 'sort' && v === defaultSort)) data[k] = v;
        });
        if (needs.length > 0) data.needs = needs;
        if (filters.tag) data.tag = filters.tag;
        router.get(action, data, {
            preserveScroll: true,
            onFinish: () => document.getElementById('results-heading')?.focus(),
        });
    };
    // No navigation on change (WCAG 3.2.2): only Apply / Enter submits.
    const set = (key: keyof typeof values) => (e: { target: { value: string } }) => setValues({ ...values, [key]: e.target.value });
    const onSubmit = (e: FormEvent) => {
        e.preventDefault();
        submit();
    };

    return (
        <form onSubmit={onSubmit} role="search" aria-label="Filter products" className="space-y-4">
            {showSearch && (
                <div>
                    <label htmlFor="f-q" className="mb-1 block text-sm font-medium">
                        Search
                    </label>
                    <input id="f-q" type="search" value={values.q} onChange={set('q')} placeholder="Name or tagline" className={field} maxLength={100} />
                </div>
            )}
            <div>
                <label htmlFor="f-sort" className="mb-1 block text-sm font-medium">
                    Sort by
                </label>
                <select id="f-sort" value={values.sort} onChange={set('sort')} className={field}>
                    {options.sorts.map((s) => (
                        <option key={s} value={s}>
                            {label(s)}
                        </option>
                    ))}
                </select>
            </div>
            {categories && (
                <div>
                    <label htmlFor="f-category" className="mb-1 block text-sm font-medium">
                        Category
                    </label>
                    <select id="f-category" value={values.category} onChange={set('category')} className={field}>
                        <option value="">All categories</option>
                        {values.category !== '' && !categories.some((c) => c.slug === values.category) && (
                            <option value={values.category}>{values.category}</option>
                        )}
                        {categories.map((c) => (
                            <option key={c.slug} value={c.slug}>
                                {c.name}
                            </option>
                        ))}
                    </select>
                </div>
            )}
            <div>
                <label htmlFor="f-pricing" className="mb-1 block text-sm font-medium">
                    Pricing
                </label>
                <select id="f-pricing" value={values.pricing} onChange={set('pricing')} className={field}>
                    <option value="">Any pricing</option>
                    {options.pricing.map((p) => (
                        <option key={p} value={p}>
                            {label(p)}
                        </option>
                    ))}
                </select>
            </div>
            {options.need_groups && (
                <label className="flex min-h-11 items-center gap-3 text-sm font-medium">
                    <input
                        type="checkbox"
                        checked={values.free === '1'}
                        onChange={(e) => setValues({ ...values, free: e.target.checked ? '1' : '' })}
                        className="h-5 w-5 rounded border-border text-primary"
                    />
                    Has a free plan
                </label>
            )}
            <div>
                <label htmlFor="f-rating" className="mb-1 block text-sm font-medium">
                    Minimum rating
                </label>
                <select id="f-rating" value={values.min_rating} onChange={set('min_rating')} className={field}>
                    <option value="">Any rating</option>
                    {[4, 3, 2, 1].map((n) => (
                        <option key={n} value={n}>
                            {n}+ stars
                        </option>
                    ))}
                </select>
            </div>
            {(options.badges?.length ?? 0) > 0 && (
                <div>
                    <label htmlFor="f-badge" className="mb-1 block text-sm font-medium">
                        Founder status
                    </label>
                    <select id="f-badge" value={values.badge} onChange={set('badge')} className={field}>
                        <option value="">Any status</option>
                        {(options.badges ?? []).map((b) => (
                            <option key={b.key} value={b.key}>
                                {b.label}
                            </option>
                        ))}
                    </select>
                </div>
            )}
            {options.need_groups?.map((g) => (
                <fieldset key={g.group}>
                    <legend className="text-sm font-medium">{g.group}</legend>
                    {g.needs.map((n) => (
                        <label key={n.key} className="flex min-h-11 items-center gap-3 text-sm lg:min-h-9">
                            <input
                                type="checkbox"
                                checked={needs.includes(n.key)}
                                onChange={(e) => setNeeds(e.target.checked ? [...needs, n.key] : needs.filter((k) => k !== n.key))}
                                className="h-5 w-5 rounded border-border text-primary"
                            />
                            {n.label}
                        </label>
                    ))}
                </fieldset>
            ))}
            {options.need_groups && (
                <p className="text-sm text-muted-foreground">
                    Only software with a confirmed answer is shown. The <Link href="/finder" className="text-primary underline">finder</Link> also lists what is not known.
                </p>
            )}
            {filters.tag && <p className="text-sm text-muted-foreground">Tag: {filters.tag}</p>}
            <div className="flex gap-2">
                <Button type="submit" size="sm">
                    Apply
                </Button>
                <Button type="button" variant="secondary" size="sm" onClick={() => router.get(action, values.q && !showSearch ? { q: values.q } : {})}>
                    Clear
                </Button>
            </div>
        </form>
    );
}
