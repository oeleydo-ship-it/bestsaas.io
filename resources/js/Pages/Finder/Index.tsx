import { BookmarkButton } from '@/Components/domain/BookmarkButton';
import { Evidence, EvidenceStatus } from '@/Components/domain/Evidence';
import { ProductCardData } from '@/Components/domain/ProductCard';
import { ProductLogo } from '@/Components/domain/ProductLogo';
import { Button } from '@/Components/ui/Button';
import { Card } from '@/Components/ui/Card';
import PublicLayout from '@/Layouts/PublicLayout';
import { Head, Link, router } from '@inertiajs/react';
import { FormEvent, useEffect, useRef, useState } from 'react';

interface Row {
    product: ProductCardData;
    checks: { label: string; status: EvidenceStatus; detail: string; source_url: string | null; checked_at: string | null }[];
}

interface Props {
    criteria: { category: string | null; team: number | null; budget: number | null; currency: string; needs: string[] };
    problems: { team?: string; budget?: string };
    results: { fits: Row[]; check: Row[]; fits_count: number; check_count: number; excluded_count: number } | null;
    categories: { name: string; slug: string }[];
    need_groups: { group: string; needs: { key: string; label: string }[] }[];
    currencies: string[];
    seo: { title: string };
}

const field = 'h-11 w-full rounded-md border border-border bg-surface px-3 text-base text-foreground aria-[invalid=true]:border-destructive';
const legend = 'text-lg font-semibold';

function NumberField({ name, label, hint, value, error }: { name: string; label: string; hint: string; value: number | null; error?: string }) {
    return (
        <div>
            <label htmlFor={name} className="mb-1 block text-sm font-medium">{label}</label>
            <input
                id={name}
                name={name}
                inputMode="numeric"
                autoComplete="off"
                defaultValue={value ?? ''}
                aria-invalid={error ? true : undefined}
                aria-describedby={`${name}-hint`}
                className={field}
            />
            <p id={`${name}-hint`} className={error ? 'mt-1 text-sm text-destructive' : 'mt-1 text-sm text-muted-foreground'}>{error ?? hint}</p>
        </div>
    );
}

function Results({ rows, count }: { rows: Row[]; count: number }) {
    return (
        <>
            <ul className="mt-4 space-y-3">
                {rows.map(({ product, checks }) => (
                    <li key={product.id}>
                        <Card className="p-4 sm:p-5">
                            <div className="flex items-start gap-3">
                                <ProductLogo name={product.name} url={product.logo_url} />
                                <div className="min-w-0 flex-1">
                                    <h3 className="font-semibold">
                                        <Link href={`/software/${product.slug}`} className="hover:underline">{product.name}</Link>
                                    </h3>
                                    {product.tagline && <p className="text-sm text-muted-foreground">{product.tagline}</p>}
                                </div>
                                <BookmarkButton slug={product.slug} name={product.name} bookmarked={product.viewer_bookmarked} />
                            </div>
                            <ul className="mt-4 grid gap-3 sm:grid-cols-2" aria-label={`How ${product.name} matches`}>
                                {checks.map((c) => (
                                    <li key={c.label}>
                                        <Evidence status={c.status} label={c.label} detail={c.detail} sourceUrl={c.source_url} checkedAt={c.checked_at} subject={`${product.name}, ${c.label}`} />
                                    </li>
                                ))}
                            </ul>
                        </Card>
                    </li>
                ))}
            </ul>
            {count > rows.length && (
                <p className="mt-3 text-sm text-muted-foreground">Showing the first {rows.length} of {count}. Choose a category or add a need to narrow the list.</p>
            )}
        </>
    );
}

export default function FinderIndex({ criteria, problems, results, categories, need_groups, currencies, seo }: Props) {
    const [incomplete, setIncomplete] = useState(false);
    const heading = useRef<HTMLHeadingElement>(null);
    const submitted = useRef(false);

    useEffect(() => {
        if (submitted.current && results) heading.current?.focus();
        submitted.current = false;
    }, [results]);

    const onSubmit = (e: FormEvent<HTMLFormElement>) => {
        e.preventDefault();
        const query = new URLSearchParams();
        new FormData(e.currentTarget).forEach((value, key) => {
            if (String(value).trim() !== '') query.append(key, String(value).trim());
        });
        const asked = query.has('budget') || query.has('needs[]');
        setIncomplete(!asked);
        if (!asked) return;
        submitted.current = true;
        router.get(`/finder?${query}`, {}, { preserveScroll: true, preserveState: true });
    };

    return (
        <PublicLayout>
            <Head title={seo.title} />
            <div className="mx-auto w-full max-w-[1280px] px-4 py-10 sm:px-6 lg:px-8">
                <h1 className="text-3xl font-semibold tracking-tight">Find software that fits</h1>
                <p className="mt-2 max-w-2xl text-muted-foreground">
                    Tell us your budget, team size and needs. Each answer shows its source and the date it was checked. When we do not know something, we say so.
                </p>

                <div className="mt-8 grid gap-10 lg:grid-cols-[360px_minmax(0,1fr)]">
                    <form action="/finder" method="get" onSubmit={onSubmit} noValidate className="space-y-8 lg:self-start">
                        <fieldset className="space-y-4">
                            <legend className={legend}>1. Budget</legend>
                            <div className="grid grid-cols-[minmax(0,1fr)_100px] gap-3">
                                <NumberField name="budget" label="Most you can pay per month" hint="For the whole team. Use 0 for free only." value={criteria.budget} error={problems.budget} />
                                <div>
                                    <label htmlFor="currency" className="mb-1 block text-sm font-medium">Currency</label>
                                    <select id="currency" name="currency" defaultValue={criteria.currency} className={field}>
                                        {currencies.map((c) => <option key={c}>{c}</option>)}
                                    </select>
                                </div>
                            </div>
                        </fieldset>
                        <fieldset>
                            <legend className={`${legend} mb-4`}>2. Team</legend>
                            <NumberField name="team" label="Number of people" hint="Used to work out per-person prices. Left empty, it counts as 1." value={criteria.team} error={problems.team} />
                        </fieldset>
                        <fieldset className="space-y-4">
                            <legend className={legend}>3. Needs</legend>
                            <div>
                                <label htmlFor="category" className="mb-1 block text-sm font-medium">Category</label>
                                <select id="category" name="category" defaultValue={criteria.category ?? ''} className={field}>
                                    <option value="">Any category</option>
                                    {categories.map((c) => <option key={c.slug} value={c.slug}>{c.name}</option>)}
                                </select>
                            </div>
                            {need_groups.map((g) => (
                                <div key={g.group} role="group" aria-label={g.group}>
                                    <p className="text-sm font-medium">{g.group}</p>
                                    {g.needs.map((n) => (
                                        <label key={n.key} className="flex min-h-[44px] items-center gap-3 text-sm sm:min-h-[36px]">
                                            <input type="checkbox" name="needs[]" value={n.key} defaultChecked={criteria.needs.includes(n.key)} className="h-5 w-5 rounded border-border text-primary" />
                                            {n.label}
                                        </label>
                                    ))}
                                </div>
                            ))}
                        </fieldset>
                        <div>
                            <Button type="submit" className="h-11 w-full">Show matching software</Button>
                            <p role="status" className="mt-2 text-sm text-destructive">{incomplete && 'Enter a budget or tick at least one need.'}</p>
                        </div>
                    </form>

                    <section aria-label="Results">
                        {!results && (
                            <Card className="p-8">
                                <h2 className="text-lg font-semibold">Your matches will appear here</h2>
                                <p className="mt-2 text-muted-foreground">Enter a budget or tick at least one need to start.</p>
                            </Card>
                        )}
                        {results && (
                            <>
                                <h2 ref={heading} tabIndex={-1} className="text-xl font-semibold outline-none">
                                    {results.fits_count === 0 ? 'Nothing is confirmed to meet every need' : `${results.fits_count} ${results.fits_count === 1 ? 'product meets' : 'products meet'} every need`}
                                </h2>
                                {results.fits_count === 0 && (
                                    <p className="mt-2 text-muted-foreground">Try a higher budget or fewer needs{results.check_count > 0 && ', or check the open questions below'}.</p>
                                )}
                                <Results rows={results.fits} count={results.fits_count} />

                                {results.check_count > 0 && (
                                    <div className="mt-10">
                                        <h2 className="text-xl font-semibold">{results.check_count} with something not known</h2>
                                        <p className="mt-1 text-sm text-muted-foreground">Nothing here rules these out. Ask the vendor about the points marked not known.</p>
                                        <Results rows={results.check} count={results.check_count} />
                                    </div>
                                )}
                                {results.excluded_count > 0 && (
                                    <p className="mt-8 text-sm text-muted-foreground">
                                        {results.excluded_count} {results.excluded_count === 1 ? 'product is' : 'products are'} left out because a price or an answer does not match.
                                    </p>
                                )}
                            </>
                        )}
                    </section>
                </div>
            </div>
        </PublicLayout>
    );
}
