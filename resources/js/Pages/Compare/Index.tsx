import { ProductLogo } from '@/Components/domain/ProductLogo';
import { Button } from '@/Components/ui/Button';
import { EmptyState } from '@/Components/ui/EmptyState';
import PublicLayout from '@/Layouts/PublicLayout';
import { cn } from '@/lib/utils';
import { Head, Link } from '@inertiajs/react';
import { ArrowLeftRight } from 'lucide-react';
import { useState } from 'react';

interface ProductOption {
    id: number;
    name: string;
    slug: string;
    tagline: string | null;
    logo_url: string | null;
}

interface Props {
    products: ProductOption[];
    max_products: number;
    comparisons: { name: string; href: string; summary: string }[];
}

export default function CompareIndex({ products, max_products, comparisons }: Props) {
    const [selected, setSelected] = useState<string[]>([]);
    const [filter, setFilter] = useState('');
    const needle = filter.trim().toLowerCase();
    // A chosen product stays in view whatever is typed, so the form always submits what is ticked.
    const shown = products.filter((p) => selected.includes(p.slug) || p.name.toLowerCase().includes(needle));
    const full = selected.length >= max_products;

    return (
        <PublicLayout>
            <Head title="Compare Software Side by Side" />
            <div className="mx-auto w-full max-w-[1280px] px-4 py-10 sm:px-6 lg:px-8">
                <h1 className="text-3xl font-bold tracking-tight">Compare software</h1>
                <p className="mt-2 max-w-2xl text-muted-foreground">
                    Put 2 to {max_products} products side by side: pricing, platforms, security and integrations, with the source of each answer.
                </p>

                {comparisons.length > 0 && (
                    <section aria-labelledby="reviewed" className="mt-8">
                        <h2 id="reviewed" className="text-xl font-semibold">
                            Reviewed by our editors
                        </h2>
                        <ul className="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                            {comparisons.map((c) => (
                                <li key={c.href} className="relative rounded-lg border border-border bg-surface p-4 hover:border-primary">
                                    <h3 className="font-semibold">
                                        <Link href={c.href} className="after:absolute after:inset-0 hover:underline">
                                            {c.name}
                                        </Link>
                                    </h3>
                                    <p className="mt-1 line-clamp-2 text-sm text-muted-foreground">{c.summary}</p>
                                </li>
                            ))}
                        </ul>
                    </section>
                )}

                <section aria-labelledby="pick" className="mt-10">
                    <h2 id="pick" className="text-xl font-semibold">
                        Choose what to compare
                    </h2>
                    {products.length < 2 ? (
                        <EmptyState
                            className="mt-4"
                            icon={<ArrowLeftRight className="h-6 w-6" aria-hidden="true" />}
                            title="Not enough software to compare yet"
                            description="Comparisons need at least two published listings."
                        />
                    ) : (
                        <form action="/compare" method="get" className="mt-4">
                            <label htmlFor="compare-filter" className="mb-1 block text-sm font-medium">
                                Filter by name
                            </label>
                            <input
                                id="compare-filter"
                                type="search"
                                value={filter}
                                onChange={(e) => setFilter(e.target.value)}
                                onKeyDown={(e) => e.key === 'Enter' && e.preventDefault()}
                                className="h-10 w-full max-w-md rounded-md border border-border bg-surface px-3 text-sm"
                            />
                            <fieldset className="mt-4">
                                <legend className="sr-only">Software to compare</legend>
                                {shown.length === 0 && (
                                    <p className="rounded-lg border border-dashed border-border px-4 py-6 text-sm text-muted-foreground">
                                        No match in this list.{' '}
                                        <Link href={`/search?q=${encodeURIComponent(filter)}`} className="font-medium text-primary underline">
                                            Search all software
                                        </Link>
                                    </p>
                                )}
                                <ul className="grid gap-3 sm:grid-cols-2 lg:grid-cols-3">
                                    {shown.map((p) => {
                                        const checked = selected.includes(p.slug);
                                        return (
                                            <li key={p.id}>
                                                <label
                                                    className={cn(
                                                        'flex h-full cursor-pointer items-start gap-3 rounded-lg border border-border bg-surface p-4 focus-within:ring-2 focus-within:ring-ring',
                                                        checked && 'border-primary bg-primary-soft',
                                                        !checked && full && 'cursor-not-allowed opacity-60',
                                                    )}
                                                >
                                                    <input
                                                        type="checkbox"
                                                        name="slugs[]"
                                                        value={p.slug}
                                                        checked={checked}
                                                        disabled={!checked && full}
                                                        onChange={() => setSelected((s) => (checked ? s.filter((x) => x !== p.slug) : [...s, p.slug]))}
                                                        className="mt-1 h-4 w-4 rounded border-border text-primary"
                                                    />
                                                    <ProductLogo name={p.name} url={p.logo_url} className="h-9 w-9 text-sm" />
                                                    <span className="min-w-0">
                                                        <span className="block font-semibold">{p.name}</span>
                                                        {p.tagline && <span className="mt-0.5 line-clamp-2 text-sm text-muted-foreground">{p.tagline}</span>}
                                                    </span>
                                                </label>
                                            </li>
                                        );
                                    })}
                                </ul>
                            </fieldset>
                            <div className="sticky bottom-0 mt-6 flex flex-wrap items-center gap-4 border-t border-border bg-background py-4">
                                <Button type="submit" disabled={selected.length < 2}>
                                    <ArrowLeftRight className="mr-1.5 h-4 w-4" aria-hidden="true" />
                                    Compare
                                </Button>
                                <p role="status" className="text-sm text-muted-foreground">
                                    {selected.length} of {max_products} chosen
                                    {selected.length < 2 ? '. Choose at least 2.' : full ? '. That is the most you can compare.' : '.'}
                                </p>
                            </div>
                        </form>
                    )}
                </section>
            </div>
        </PublicLayout>
    );
}
