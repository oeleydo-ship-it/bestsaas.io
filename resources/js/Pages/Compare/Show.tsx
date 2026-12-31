import { CostEstimator } from '@/Components/domain/CostEstimator';
import { Evidence, formatDate } from '@/Components/domain/Evidence';
import { ProductLogo } from '@/Components/domain/ProductLogo';
import { BookmarkButton } from '@/Components/domain/BookmarkButton';
import { Badge } from '@/Components/ui/Badge';
import { Button } from '@/Components/ui/Button';
import { label } from '@/Components/domain/FilterSidebar';
import PublicLayout from '@/Layouts/PublicLayout';
import { PricingRule } from '@/lib/costEstimate';
import { Head, Link } from '@inertiajs/react';
import { ExternalLink } from 'lucide-react';
import { ReactNode } from 'react';

interface Fact {
    supported: boolean;
    note: string | null;
    source_url: string | null;
    checked_at: string;
}

interface ComparedProduct {
    id: number;
    name: string;
    slug: string;
    tagline: string | null;
    logo_url: string | null;
    website_url: string | null;
    pricing_model: string;
    starting_price: string | null;
    pricing_rules?: PricingRule[];
    facts: Record<string, Fact>;
    has_free_tier: boolean;
    product_type: string;
    rating_avg: number | null;
    reviews_count: number;
    viewer_bookmarked?: boolean;
    categories: { name: string; slug: string }[];
    features: { id: number; title: string }[];
}

interface Props {
    products: ComparedProduct[];
    need_groups: { group: string; needs: { key: string; label: string }[] }[];
    review: { summary: string; updated_at: string } | null;
    seo: { title: string; canonical: string; noindex: boolean };
}

const Unknown = () => <span className="text-muted-foreground">Not known</span>;

function Section({ title, columns, children }: { title: string; columns: number; children: ReactNode }) {
    return (
        <tbody className="divide-y divide-border border-t border-border">
            <tr className="bg-surface-muted">
                <th scope="colgroup" colSpan={columns + 1} className="px-4 py-2.5 text-sm font-semibold text-foreground">
                    <span className="sticky left-4">{title}</span>
                </th>
            </tr>
            {children}
        </tbody>
    );
}

export default function CompareShow({ products, need_groups, review, seo }: Props) {
    const title = products.map((p) => p.name).join(' vs ');
    const row = (name: string, cell: (p: ComparedProduct) => ReactNode) => (
        <tr key={name}>
            <th scope="row" className="sticky left-0 z-10 w-28 min-w-28 bg-surface px-4 py-3.5 align-top font-medium text-muted-foreground sm:w-48 sm:min-w-48">
                {name}
            </th>
            {products.map((p) => (
                <td key={p.id} className="min-w-48 px-4 py-3.5 align-top">
                    {cell(p)}
                </td>
            ))}
        </tr>
    );

    return (
        <PublicLayout>
            <Head title={seo.title}>
                <link head-key="canonical" rel="canonical" href={seo.canonical} />
                {seo.noindex && <meta head-key="robots" name="robots" content="noindex, follow" />}
            </Head>
            <div className="mx-auto w-full max-w-[1280px] px-4 py-10 sm:px-6 lg:px-8">
                <header className="mb-8 flex flex-wrap items-start justify-between gap-4">
                    <div className="max-w-3xl">
                        <h1 className="text-3xl font-bold tracking-tight">{title}</h1>
                        {review ? (
                            <>
                                <p className="mt-3 whitespace-pre-line text-foreground">{review.summary}</p>
                                <p className="mt-2 text-sm text-muted-foreground">Written by our editors, updated {formatDate(review.updated_at)}.</p>
                            </>
                        ) : (
                            <p className="mt-2 text-muted-foreground">
                                The recorded facts side by side. Our editors have not reviewed this pair, so there is no recommendation here.
                            </p>
                        )}
                    </div>
                    <Button asChild variant="secondary">
                        <Link href="/compare">Compare other software</Link>
                    </Button>
                </header>

                <div role="region" aria-label={`${title} comparison table`} tabIndex={0} className="relative overflow-x-auto rounded-lg border border-border bg-surface">
                    <table className="w-full border-collapse text-left text-sm">
                        <caption className="sr-only">{title}: pricing, needs and features</caption>
                        <thead>
                            <tr>
                                <td className="sticky left-0 z-10 bg-surface" />
                                {products.map((p) => (
                                    <th key={p.id} scope="col" className="min-w-48 p-4 align-top font-normal">
                                        <ProductLogo name={p.name} url={p.logo_url} />
                                        <Link href={`/software/${p.slug}`} className="mt-3 block text-lg font-semibold hover:underline">
                                            {p.name}
                                        </Link>
                                        {p.tagline && <span className="mt-1 block text-muted-foreground">{p.tagline}</span>}
                                        <span className="mt-3 flex flex-wrap items-center gap-3">
                                            <BookmarkButton slug={p.slug} name={p.name} bookmarked={p.viewer_bookmarked} />
                                            {p.website_url && (
                                                <a
                                                    href={`/go/${encodeURIComponent(p.slug)}`}
                                                    target="_blank"
                                                    rel="noopener noreferrer nofollow"
                                                    className="inline-flex items-center gap-1 font-medium text-primary hover:underline"
                                                >
                                                    Visit website
                                                    <ExternalLink className="h-3.5 w-3.5" aria-hidden="true" />
                                                    <span className="sr-only">
                                                        {' '}
                                                        of {p.name} (opens in a new tab)
                                                    </span>
                                                </a>
                                            )}
                                        </span>
                                    </th>
                                ))}
                            </tr>
                        </thead>
                        <Section title="Pricing" columns={products.length}>
                            {row('Pricing model', (p) => (p.pricing_model === 'Unknown' ? <Unknown /> : label(p.pricing_model)))}
                            {row('Listed price', (p) =>
                                p.starting_price ? (
                                    <>
                                        {p.starting_price}
                                        <span className="block text-xs text-muted-foreground">Confirm it on the official website.</span>
                                    </>
                                ) : (
                                    <span className="text-muted-foreground">
                                        {p.pricing_rules?.some((r) => r.kind === 'free' || r.amount_minor !== null) ? 'See the plans below.' : 'Visit official website for pricing.'}
                                    </span>
                                ),
                            )}
                            {row('Free plan', (p) => (p.has_free_tier ? 'Yes' : p.pricing_model === 'Unknown' ? <Unknown /> : 'None listed'))}
                        </Section>
                        {need_groups.map((group) => (
                            <Section key={group.group} title={group.group} columns={products.length}>
                                {group.needs.map((need) =>
                                    row(need.label, (p) => {
                                        const fact = p.facts[need.key];
                                        return (
                                            <Evidence
                                                status={fact ? (fact.supported ? 'yes' : 'no') : 'unknown'}
                                                detail={fact?.note}
                                                sourceUrl={fact?.source_url}
                                                checkedAt={fact?.checked_at}
                                                subject={`${p.name}: ${need.label}`}
                                            />
                                        );
                                    }),
                                )}
                            </Section>
                        ))}
                        <Section title="About" columns={products.length}>
                            {row('Categories', (p) =>
                                p.categories.length > 0 ? (
                                    <span className="flex flex-wrap gap-1.5">
                                        {p.categories.map((c) => (
                                            <Badge key={c.slug}>{c.name}</Badge>
                                        ))}
                                    </span>
                                ) : (
                                    <Unknown />
                                ),
                            )}
                            {row('Features', (p) =>
                                p.features.length > 0 ? (
                                    <ul className="list-disc space-y-1 pl-4">
                                        {p.features.map((f) => (
                                            <li key={f.id}>{f.title}</li>
                                        ))}
                                    </ul>
                                ) : (
                                    <Unknown />
                                ),
                            )}
                            {row('User reviews', (p) =>
                                p.rating_avg !== null ? (
                                    `${p.rating_avg.toFixed(1)} out of 5 (${p.reviews_count} ${p.reviews_count === 1 ? 'review' : 'reviews'})`
                                ) : (
                                    <span className="text-muted-foreground">No reviews yet</span>
                                ),
                            )}
                        </Section>
                    </table>
                </div>
                <p className="mt-3 text-sm text-muted-foreground">
                    &ldquo;Not known&rdquo; means we have not confirmed an answer. It does not mean the product lacks it.
                </p>

                <CostEstimator products={products} className="mt-8" />
            </div>
        </PublicLayout>
    );
}
