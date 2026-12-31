import { CategoryCard, CategoryCardData } from '@/Components/domain/CategoryCard';
import { ProductCard, ProductCardData } from '@/Components/domain/ProductCard';
import { SearchBox } from '@/Components/domain/SearchBox';
import { SponsoredCard, SponsoredSlot } from '@/Components/domain/SponsoredSlot';
import { Button } from '@/Components/ui/Button';
import { EmptyState } from '@/Components/ui/EmptyState';
import PublicLayout from '@/Layouts/PublicLayout';
import { formatDate } from '@/lib/format';
import { Head, Link } from '@inertiajs/react';
import { ArrowRight, PackageOpen } from 'lucide-react';
import { ReactNode, useId } from 'react';

interface Props {
    feed: { featured: ProductCardData[]; recent: ProductCardData[]; categories: CategoryCardData[] };
    comparisons: { name: string; href: string; summary: string }[];
    alternatives: { name: string; slug: string }[];
    posts: { title: string; slug: string; excerpt: string | null; published_at: string | null }[];
    popularSearches: string[];
    sponsored: SponsoredCard[];
    seo: { title: string; description: string; canonical: string };
}

function Section({ title, link, children }: { title: string; link: { label: string; href: string }; children: ReactNode }) {
    const id = useId();
    return (
        <section aria-labelledby={id} className="mt-16">
            <div className="mb-5 flex flex-wrap items-baseline justify-between gap-x-6 gap-y-1">
                <h2 id={id} className="text-2xl font-bold tracking-tight">
                    {title}
                </h2>
                <Link href={link.href} className="inline-flex min-h-6 items-center gap-1 text-sm font-medium text-primary hover:underline">
                    {link.label}
                    <ArrowRight className="h-4 w-4" aria-hidden="true" />
                </Link>
            </div>
            {children}
        </section>
    );
}

const Products = ({ items }: { items: ProductCardData[] }) => (
    <ul className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
        {items.map((p) => (
            <li key={p.id}>
                <ProductCard product={p} />
            </li>
        ))}
    </ul>
);

export default function Home({ feed, comparisons, alternatives, posts, popularSearches, sponsored, seo }: Props) {
    return (
        <PublicLayout>
            <Head title={seo.title}>
                <meta head-key="description" name="description" content={seo.description} />
                <link head-key="canonical" rel="canonical" href={seo.canonical} />
            </Head>

            <section className="border-b border-border bg-surface-muted">
                <div className="mx-auto w-full max-w-[1280px] px-4 py-14 sm:px-6 sm:py-20 lg:px-8">
                    <h1 className="max-w-3xl text-4xl font-bold tracking-tight sm:text-5xl">Find the Best Software for Your Business</h1>
                    <p className="mt-4 max-w-2xl text-lg text-muted-foreground">
                        Discover, compare, and explore SaaS tools that help you work smarter and grow faster.
                    </p>
                    <SearchBox
                        variant="hero"
                        label="Search software"
                        placeholder="Search CRM, project management, AI tools…"
                        submitLabel="Search"
                        className="mt-8 max-w-2xl"
                    />
                    {popularSearches.length > 0 && (
                        <div className="mt-4 flex flex-wrap items-center gap-x-4 gap-y-1 text-sm">
                            <span className="text-muted-foreground">Popular:</span>
                            {popularSearches.map((term) => (
                                <Link key={term} href={`/search?q=${encodeURIComponent(term)}`} className="inline-flex min-h-6 items-center font-medium text-primary hover:underline">
                                    {term}
                                </Link>
                            ))}
                        </div>
                    )}
                    <p className="mt-6 text-sm">
                        Not sure what you need?{' '}
                        <Link href="/finder" className="font-medium text-primary underline">
                            Match software to your budget, team and needs
                        </Link>
                    </p>
                </div>
            </section>

            <div className="mx-auto w-full max-w-[1280px] px-4 sm:px-6 lg:px-8">
                {feed.categories.length > 0 && (
                    <Section title="Browse by category" link={{ label: 'All categories', href: '/categories' }}>
                        <ul className="grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                            {feed.categories.map((c) => (
                                <li key={c.id}>
                                    <CategoryCard category={c} />
                                </li>
                            ))}
                        </ul>
                    </Section>
                )}

                {feed.featured.length > 0 && (
                    <Section title="Featured software" link={{ label: 'All software', href: '/software' }}>
                        <Products items={feed.featured} />
                    </Section>
                )}
                <SponsoredSlot items={sponsored} className="mt-10" />

                {comparisons.length > 0 && (
                    <Section title="Popular comparisons" link={{ label: 'All comparisons', href: '/compare' }}>
                        <ul className="grid gap-x-8 sm:grid-cols-2">
                            {comparisons.map((c) => (
                                <li key={c.href} className="border-t border-border py-4">
                                    <h3 className="font-semibold">
                                        <Link href={c.href} className="hover:text-primary hover:underline">
                                            {c.name}
                                        </Link>
                                    </h3>
                                    <p className="mt-1 line-clamp-2 text-sm text-muted-foreground">{c.summary}</p>
                                </li>
                            ))}
                        </ul>
                    </Section>
                )}

                {alternatives.length > 0 && (
                    <Section title="Discover alternatives" link={{ label: 'All alternatives', href: '/alternatives' }}>
                        <ul className="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
                            {alternatives.map((a) => (
                                <li key={a.slug}>
                                    <Link
                                        href={`/alternatives/${a.slug}`}
                                        className="flex min-h-12 items-center justify-between gap-2 rounded-lg border border-border bg-surface px-4 py-3 text-sm font-medium hover:border-primary hover:text-primary"
                                    >
                                        {a.name} alternatives
                                        <ArrowRight className="h-4 w-4 shrink-0" aria-hidden="true" />
                                    </Link>
                                </li>
                            ))}
                        </ul>
                    </Section>
                )}

                <Section title="Recently added" link={{ label: 'All software', href: '/software' }}>
                    {feed.recent.length > 0 ? (
                        <Products items={feed.recent.slice(0, 6)} />
                    ) : (
                        <EmptyState
                            icon={<PackageOpen className="h-6 w-6" aria-hidden="true" />}
                            title="No software listed yet"
                            description="New listings appear here once our team has checked them."
                            action={
                                <Button asChild>
                                    <Link href="/submit">Submit Software</Link>
                                </Button>
                            }
                        />
                    )}
                </Section>

                {posts.length > 0 && (
                    <Section title="Guides" link={{ label: 'All guides', href: '/blog' }}>
                        <ul className="grid gap-8 lg:grid-cols-3">
                            {posts.map((p) => (
                                <li key={p.slug} className="border-t border-border pt-4">
                                    <h3 className="text-lg font-semibold leading-snug">
                                        <Link href={`/blog/${p.slug}`} className="hover:text-primary hover:underline">
                                            {p.title}
                                        </Link>
                                    </h3>
                                    {p.excerpt && <p className="mt-2 line-clamp-3 text-sm text-muted-foreground">{p.excerpt}</p>}
                                    {p.published_at && <p className="mt-2 text-sm text-muted-foreground">{formatDate(p.published_at)}</p>}
                                </li>
                            ))}
                        </ul>
                    </Section>
                )}

                <section aria-labelledby="submit-cta" className="mt-16 flex flex-wrap items-center justify-between gap-6 rounded-lg border border-border bg-surface-muted p-6 sm:p-8">
                    <div className="max-w-xl">
                        <h2 id="submit-cta" className="text-2xl font-bold tracking-tight">
                            Do you make software?
                        </h2>
                        <p className="mt-2 text-muted-foreground">Submit it for review. We check every listing before it is published.</p>
                    </div>
                    <Button asChild size="lg">
                        <Link href="/submit">Submit Software</Link>
                    </Button>
                </section>
            </div>
        </PublicLayout>
    );
}
