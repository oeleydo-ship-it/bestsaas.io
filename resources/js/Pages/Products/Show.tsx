import { BookmarkButton } from '@/Components/domain/BookmarkButton';
import { CostEstimator } from '@/Components/domain/CostEstimator';
import { Evidence, formatDate } from '@/Components/domain/Evidence';
import { label } from '@/Components/domain/FilterSidebar';
import { PricingBadge } from '@/Components/domain/PricingBadge';
import { ProductCard, ProductCardData } from '@/Components/domain/ProductCard';
import { ProductLogo } from '@/Components/domain/ProductLogo';
import { RecentlyViewed } from '@/Components/domain/RecentlyViewed';
import Breadcrumbs, { Crumb } from '@/Components/seo/Breadcrumbs';
import { Badge } from '@/Components/ui/Badge';
import { Button } from '@/Components/ui/Button';
import { Dialog, DialogContent, DialogDescription, DialogTitle, DialogTrigger } from '@/Components/ui/Dialog';
import PublicLayout from '@/Layouts/PublicLayout';
import { PricingRule } from '@/lib/costEstimate';
import { recordProductView } from '@/lib/recentlyViewed';
import { Head, Link } from '@inertiajs/react';
import { ArrowLeftRight, ExternalLink } from 'lucide-react';
import { ReactNode, useEffect } from 'react';
import { Reviews, ReviewsProps } from './partials/Reviews';

interface Fact {
    supported: boolean;
    note: string | null;
    source_url: string | null;
    checked_at: string;
}

interface Editorial {
    best_for?: string | null;
    pros?: string[];
    cons?: string[];
    faq?: { question: string; answer: string }[];
    reviewed_at?: string | null;
}

interface ProductDetail extends ProductCardData {
    description: string | null;
    product_type: string;
    categories: { name: string; slug: string }[];
    tags: { name: string; slug: string }[];
    alternative_links?: { name: string; slug: string }[];
    pricing_rules?: PricingRule[];
    facts: Record<string, Fact>;
    editorial: Editorial | null;
    features: { id: number; title: string; description: string | null }[];
    images: { id: number; url: string | null; alt: string | null }[];
    links: { id: number; label: string; url: string; type: string | null }[];
    owner: { username: string; name: string } | null;
}

interface Alternative extends ProductCardData {
    is_curated: boolean;
    reason: string | null;
    compare_url: string;
}

interface Props {
    product: ProductDetail;
    need_groups: { group: string; needs: { key: string; label: string }[] }[];
    similar: Alternative[];
    seo: { title?: string; description?: string; canonical: string; breadcrumbs?: Crumb[] };
    reviews: ReviewsProps['reviews'];
    my_review: ReviewsProps['myReview'];
    review_summary: ReviewsProps['summary'];
    review_viewer: ReviewsProps['viewer'];
}

function Section({ id, title, note, children }: { id: string; title: string; note?: string; children: ReactNode }) {
    return (
        <section id={id} aria-labelledby={`${id}-title`} className="scroll-mt-24 border-t border-border pt-8">
            <h2 id={`${id}-title`} className="text-xl font-semibold">
                {title}
            </h2>
            {note && <p className="mt-1 text-sm text-muted-foreground">{note}</p>}
            <div className="mt-4">{children}</div>
        </section>
    );
}

const PointList = ({ title, items }: { title: string; items: string[] }) => (
    <div>
        <h3 className="font-semibold">{title}</h3>
        <ul className="mt-2 list-disc space-y-1 pl-5">
            {items.map((i) => (
                <li key={i}>{i}</li>
            ))}
        </ul>
    </div>
);

export default function Show({ product, need_groups, similar, seo, reviews, my_review, review_summary, review_viewer }: Props) {
    useEffect(() => {
        recordProductView(product);
        // Re-record only when navigating to a different product.
        // eslint-disable-next-line react-hooks/exhaustive-deps
    }, [product.slug]);

    const images = product.images.filter((i): i is { id: number; url: string; alt: string | null } => Boolean(i.url));
    const view = product.editorial;
    const hasView = Boolean(view && (view.best_for || view.pros?.length || view.cons?.length));
    const hasPrices = product.pricing_rules?.some((r) => r.kind === 'free' || r.amount_minor !== null) ?? false;
    const faq = view?.faq ?? [];
    const known = need_groups.map((g) => ({ ...g, needs: g.needs.filter((n) => product.facts[n.key]) })).filter((g) => g.needs.length > 0);
    const unknown = need_groups.flatMap((g) => g.needs).filter((n) => !product.facts[n.key]);
    const nav = [
        { id: 'overview', label: 'Overview' },
        ...(product.features.length > 0 ? [{ id: 'features', label: 'Features' }] : []),
        { id: 'pricing', label: 'Pricing' },
        { id: 'details', label: 'Platforms and security' },
        ...(images.length > 0 ? [{ id: 'screenshots', label: 'Screenshots' }] : []),
        ...(hasView ? [{ id: 'editors', label: 'Our view' }] : []),
        { id: 'reviews', label: 'Reviews' },
        ...(faq.length > 0 ? [{ id: 'faq', label: 'FAQ' }] : []),
        ...(similar.length > 0 ? [{ id: 'alternatives', label: 'Alternatives' }] : []),
    ];

    return (
        <PublicLayout>
            <Head title={seo.title ?? product.name}>
                <link head-key="canonical" rel="canonical" href={seo.canonical} />
                {seo.description && <meta head-key="description" name="description" content={seo.description} />}
            </Head>

            <div className="mx-auto w-full max-w-[1280px] px-4 py-8 sm:px-6 lg:px-8">
                <Breadcrumbs items={seo.breadcrumbs} />
                <header className="mt-5 flex flex-col gap-5 md:flex-row md:items-start">
                    <ProductLogo name={product.name} url={product.logo_url} className="h-16 w-16 text-2xl" />
                    <div className="min-w-0 flex-1">
                        <h1 className="break-words text-3xl font-bold tracking-tight">{product.name}</h1>
                        {product.tagline && <p className="mt-1 text-lg text-muted-foreground">{product.tagline}</p>}
                        <div className="mt-3 flex flex-wrap items-center gap-2">
                            {product.categories.map((c) => (
                                <Link key={c.slug} href={`/categories/${c.slug}`} className="inline-flex min-h-6 items-center text-sm font-medium text-primary hover:underline">
                                    {c.name}
                                </Link>
                            ))}
                            <PricingBadge model={product.pricing_model} startingPrice={product.starting_price} />
                            {product.is_featured && <Badge variant="primary">Featured</Badge>}
                        </div>
                    </div>
                    <div className="flex flex-wrap gap-2">
                        <BookmarkButton slug={product.slug} name={product.name} bookmarked={product.viewer_bookmarked} size="lg" />
                        {product.website_url && (
                            <Button asChild size="lg">
                                <a href={`/go/${encodeURIComponent(product.slug)}`} target="_blank" rel="noopener noreferrer nofollow">
                                    Visit website
                                    <ExternalLink className="h-4 w-4" aria-hidden="true" />
                                    <span className="sr-only"> (opens in a new tab)</span>
                                </a>
                            </Button>
                        )}
                    </div>
                </header>

                <div className="mt-8 grid gap-10 lg:grid-cols-[200px_minmax(0,1fr)]">
                    <nav aria-label="On this page" className="overflow-x-auto border-b border-border lg:sticky lg:top-24 lg:self-start lg:overflow-visible lg:border-0">
                        <ul className="flex gap-1 whitespace-nowrap lg:flex-col">
                            {nav.map((n) => (
                                <li key={n.id}>
                                    <a href={`#${n.id}`} className="inline-flex min-h-11 items-center px-2 text-sm font-medium text-muted-foreground hover:text-foreground lg:min-h-9 lg:px-0">
                                        {n.label}
                                    </a>
                                </li>
                            ))}
                        </ul>
                    </nav>

                    <div className="min-w-0 space-y-10">
                        <section id="overview" aria-labelledby="overview-title" className="scroll-mt-24">
                            <h2 id="overview-title" className="text-xl font-semibold">
                                Overview
                            </h2>
                            {product.description ? (
                                <p className="mt-4 max-w-prose whitespace-pre-line leading-relaxed">{product.description}</p>
                            ) : (
                                <p className="mt-4 text-muted-foreground">No description has been added yet.</p>
                            )}
                            {(product.alternative_links?.length ?? 0) > 0 && (
                                <p className="mt-4 text-sm">
                                    <span className="text-muted-foreground">Its maker describes it as an alternative to </span>
                                    {product.alternative_links!.map((t, i) => (
                                        <span key={t.slug}>
                                            {i > 0 && ', '}
                                            <Link href={`/alternatives/${t.slug}`} className="font-medium text-primary hover:underline">
                                                {t.name}
                                            </Link>
                                        </span>
                                    ))}
                                    .
                                </p>
                            )}
                            {product.tags.length > 0 && (
                                <p className="mt-4 flex flex-wrap items-center gap-x-3 gap-y-1 text-sm">
                                    <span className="text-muted-foreground">Tags:</span>
                                    {product.tags.map((t) => (
                                        <Link key={t.slug} href={`/software?tag=${encodeURIComponent(t.slug)}`} rel="nofollow" className="inline-flex min-h-6 items-center text-primary hover:underline">
                                            {t.name}
                                        </Link>
                                    ))}
                                </p>
                            )}
                            <p className="mt-4 text-sm text-muted-foreground">
                                {product.owner ? (
                                    'This listing is managed by its maker.'
                                ) : (
                                    <>
                                        Do you make {product.name}?{' '}
                                        <Link href={`/software/${product.slug}/claim`} rel="nofollow" className="font-medium text-primary underline">
                                            Claim this listing
                                        </Link>
                                    </>
                                )}
                            </p>
                        </section>

                        {product.features.length > 0 && (
                            <Section id="features" title="Features">
                                <ul className="grid gap-x-8 gap-y-5 sm:grid-cols-2">
                                    {product.features.map((f) => (
                                        <li key={f.id}>
                                            <h3 className="font-semibold">{f.title}</h3>
                                            {f.description && <p className="mt-1 text-sm text-muted-foreground">{f.description}</p>}
                                        </li>
                                    ))}
                                </ul>
                            </Section>
                        )}

                        <Section id="pricing" title="Pricing">
                            <p>
                                {product.pricing_model && product.pricing_model !== 'unknown' ? `Pricing model: ${label(product.pricing_model)}. ` : ''}
                                {product.starting_price
                                    ? `Listed price: ${product.starting_price}. Confirm it on the official website.`
                                    : hasPrices
                                      ? 'The prices below show their source.'
                                      : 'Visit official website for pricing.'}
                            </p>
                            <CostEstimator products={[product]} className="mt-5" />
                        </Section>

                        <Section id="details" title="Platforms and security" note="Each answer links to its source and shows when it was checked.">
                            {known.length > 0 && (
                                <div className="grid gap-8 sm:grid-cols-2">
                                    {known.map((g) => (
                                        <div key={g.group}>
                                            <h3 className="font-semibold">{g.group}</h3>
                                            <dl className="mt-3 space-y-4">
                                                {g.needs.map((n) => {
                                                    const f = product.facts[n.key];
                                                    return (
                                                        <div key={n.key}>
                                                            <dt className="text-sm text-muted-foreground">{n.label}</dt>
                                                            <dd className="mt-1">
                                                                <Evidence status={f.supported ? 'yes' : 'no'} detail={f.note} sourceUrl={f.source_url} checkedAt={f.checked_at} subject={n.label} />
                                                            </dd>
                                                        </div>
                                                    );
                                                })}
                                            </dl>
                                        </div>
                                    ))}
                                </div>
                            )}
                            {unknown.length > 0 && (
                                <p className={known.length > 0 ? 'mt-6 text-sm' : 'text-sm'}>
                                    <span className="font-medium">Not known:</span> <span className="text-muted-foreground">{unknown.map((n) => n.label).join(', ')}. Ask the vendor.</span>
                                </p>
                            )}
                        </Section>

                        {images.length > 0 && (
                            <Section id="screenshots" title="Screenshots">
                                <ul className="grid gap-4 sm:grid-cols-2">
                                    {images.map((img, i) => {
                                        const alt = img.alt || `${product.name} screenshot ${i + 1}`;
                                        return (
                                            <li key={img.id}>
                                                <Dialog>
                                                    <DialogTrigger aria-label={`Enlarge: ${alt}`} className="block w-full overflow-hidden rounded-lg border border-border">
                                                        <img src={img.url} alt={alt} loading="lazy" className="aspect-[16/10] w-full object-cover" />
                                                    </DialogTrigger>
                                                    <DialogContent className="max-w-5xl">
                                                        <DialogTitle className="pr-8">{alt}</DialogTitle>
                                                        <DialogDescription className="sr-only">Full-size screenshot</DialogDescription>
                                                        <img src={img.url} alt={alt} className="mt-4 max-h-[75vh] w-full object-contain" />
                                                    </DialogContent>
                                                </Dialog>
                                            </li>
                                        );
                                    })}
                                </ul>
                            </Section>
                        )}

                        {hasView && view && (
                            <Section id="editors" title="Our view" note={`Opinion of our editors${view.reviewed_at ? `, reviewed ${formatDate(view.reviewed_at)}` : ''}.`}>
                                {view.best_for && (
                                    <p>
                                        <span className="font-semibold">Best for:</span> {view.best_for}
                                    </p>
                                )}
                                <div className="mt-4 grid gap-6 sm:grid-cols-2">
                                    {(view.pros?.length ?? 0) > 0 && <PointList title="Pros" items={view.pros!} />}
                                    {(view.cons?.length ?? 0) > 0 && <PointList title="Cons" items={view.cons!} />}
                                </div>
                            </Section>
                        )}

                        <Section id="reviews" title="User reviews" note="Opinions of people with a BestSaaS account.">
                            <Reviews slug={product.slug} reviews={reviews} myReview={my_review} summary={review_summary} viewer={review_viewer} />
                        </Section>

                        {faq.length > 0 && (
                            <Section id="faq" title="Frequently asked questions">
                                <dl className="space-y-5">
                                    {faq.map((q) => (
                                        <div key={q.question}>
                                            <dt className="font-semibold">{q.question}</dt>
                                            <dd className="mt-1 whitespace-pre-line text-muted-foreground">{q.answer}</dd>
                                        </div>
                                    ))}
                                </dl>
                            </Section>
                        )}

                        {similar.length > 0 && (
                            <Section id="alternatives" title={`${product.name} alternatives`} note="Editors' picks are marked. The rest do a similar job and are not recommendations.">
                                <ul className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                                    {similar.map((p) => (
                                        <li key={p.id} className="flex flex-col gap-1">
                                            <div className="flex-1">
                                                <ProductCard product={p} />
                                            </div>
                                            {p.is_curated && (
                                                <p className="mt-1 text-sm">
                                                    <span className="font-semibold">Editors&apos; pick.</span> {p.reason}
                                                </p>
                                            )}
                                            <Link href={p.compare_url} rel="nofollow" className="inline-flex min-h-11 items-center gap-1.5 text-sm font-medium text-primary hover:underline">
                                                <ArrowLeftRight className="h-4 w-4" aria-hidden="true" />
                                                Compare with {p.name}
                                            </Link>
                                        </li>
                                    ))}
                                </ul>
                                <Button asChild variant="secondary" className="mt-6">
                                    <Link href={`/alternatives/${product.slug}`}>See all alternatives</Link>
                                </Button>
                            </Section>
                        )}
                    </div>
                </div>

                <RecentlyViewed excludeSlug={product.slug} className="mt-12 border-t border-border pt-8" />
            </div>
        </PublicLayout>
    );
}
