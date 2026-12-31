import { BookmarkButton } from '@/Components/domain/BookmarkButton';
import { ProductCardData } from '@/Components/domain/ProductCard';
import { ProductLogo } from '@/Components/domain/ProductLogo';
import { Button } from '@/Components/ui/Button';
import { Card } from '@/Components/ui/Card';
import PublicLayout from '@/Layouts/PublicLayout';
import { PageProps } from '@/types';
import { Head, Link, router, usePage } from '@inertiajs/react';
import { FormEvent, useState } from 'react';

export default function ShortlistIndex({ products, max_compare, seo }: { products: ProductCardData[]; max_compare: number; seo: { title: string } }) {
    const guest = !usePage<PageProps>().props.auth?.user;
    const [picked, setPicked] = useState<string[]>([]);
    const selected = picked.filter((slug) => products.some((p) => p.slug === slug));

    const toggle = (slug: string) => setPicked(selected.includes(slug) ? selected.filter((s) => s !== slug) : [...selected, slug]);
    const onSubmit = (e: FormEvent) => {
        e.preventDefault();
        if (selected.length >= 2) router.visit(`/compare/${[...selected].sort().join('-vs-')}`);
    };

    return (
        <PublicLayout>
            <Head title={seo.title} />
            <div className="mx-auto w-full max-w-[960px] px-4 py-10 sm:px-6 lg:px-8">
                <h1 className="text-3xl font-semibold tracking-tight">Your shortlist</h1>
                {products.length === 0 ? (
                    <Card className="mt-6 p-8">
                        <h2 className="text-lg font-semibold">Nothing saved yet</h2>
                        <p className="mt-2 text-muted-foreground">Save products while you browse, then compare them here. You do not need an account.</p>
                        <div className="mt-5 flex flex-wrap gap-3">
                            <Button asChild><Link href="/finder">Find software</Link></Button>
                            <Button asChild variant="secondary"><Link href="/software">Browse all software</Link></Button>
                        </div>
                    </Card>
                ) : (
                    <form action="/compare" method="get" onSubmit={onSubmit}>
                        <p className="mt-2 text-muted-foreground">Choose 2 to {max_compare} products to compare.</p>
                        {guest && (
                            <p className="mt-1 text-sm text-muted-foreground">
                                This list stays in this browser. <Link href="/login" className="text-primary underline">Sign in</Link> to keep it in your account.
                            </p>
                        )}
                        <ul className="mt-6 space-y-3">
                            {products.map((p) => (
                                <li key={p.id}>
                                    <Card className="flex items-center gap-3 p-4">
                                        <input
                                            type="checkbox"
                                            id={`pick-${p.id}`}
                                            name="slugs[]"
                                            value={p.slug}
                                            checked={selected.includes(p.slug)}
                                            disabled={selected.length >= max_compare && !selected.includes(p.slug)}
                                            onChange={() => toggle(p.slug)}
                                            aria-label={`Compare ${p.name}`}
                                            className="h-5 w-5 rounded border-border text-primary disabled:opacity-40"
                                        />
                                        <ProductLogo name={p.name} url={p.logo_url} />
                                        <div className="min-w-0 flex-1">
                                            <h2 className="font-semibold"><Link href={`/software/${p.slug}`} className="hover:underline">{p.name}</Link></h2>
                                            {p.tagline && <p className="line-clamp-2 text-sm text-muted-foreground">{p.tagline}</p>}
                                        </div>
                                        <BookmarkButton slug={p.slug} name={p.name} bookmarked onChange={() => router.reload({ only: ['products', 'shortlist_count'] })} />
                                    </Card>
                                </li>
                            ))}
                        </ul>
                        <div className="mt-6 flex flex-wrap items-center gap-4">
                            <Button type="submit" className="h-11" disabled={selected.length < 2}>Compare selected</Button>
                            <p role="status" className="text-sm text-muted-foreground">
                                {selected.length} of {max_compare} selected{selected.length === 1 && '. Choose one more.'}
                            </p>
                        </div>
                    </form>
                )}
            </div>
        </PublicLayout>
    );
}
