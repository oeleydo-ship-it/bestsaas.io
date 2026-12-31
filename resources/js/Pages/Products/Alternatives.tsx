import { ProductCard, ProductCardData } from '@/Components/domain/ProductCard';
import { ToolLinks } from '@/Components/domain/ToolLinks';
import Breadcrumbs, { Crumb } from '@/Components/seo/Breadcrumbs';
import { Button } from '@/Components/ui/Button';
import { EmptyState } from '@/Components/ui/EmptyState';
import PublicLayout from '@/Layouts/PublicLayout';
import { Head, Link } from '@inertiajs/react';
import { ArrowLeftRight, Layers } from 'lucide-react';

type Match = 'editor' | 'maker' | 'grouped' | 'similar';

interface Alternative extends ProductCardData {
    match: Match;
    reason: string | null;
    compare_url: string | null;
}

interface Props {
    tool: { name: string; slug: string };
    /** Null when the tool itself is not listed here. */
    product: { name: string; slug: string } | null;
    alternatives: Alternative[];
    related_tools: { name: string; slug: string }[];
    seo: { title: string; description: string; canonical: string; noindex: boolean; breadcrumbs: Crumb[] };
}

const groups: { match: Match; title: string; note: (name: string) => string }[] = [
    { match: 'editor', title: 'Picked by our editors', note: () => 'Chosen and ordered by hand.' },
    { match: 'maker', title: 'Suggested by their makers', note: (name) => `The makers of these products describe them as an alternative to ${name}. We have not reviewed that claim.` },
    { match: 'grouped', title: 'Same kind of software', note: (name) => `Used for the same job as ${name}. Listed for comparison, not as a recommendation.` },
    { match: 'similar', title: 'Similar software', note: () => 'Matched automatically by category, tags and features. This is not a recommendation.' },
];

export default function Alternatives({ tool, product, alternatives, related_tools, seo }: Props) {
    return (
        <PublicLayout>
            <Head title={seo.title}>
                <meta head-key="description" name="description" content={seo.description} />
                <link head-key="canonical" rel="canonical" href={seo.canonical} />
                {seo.noindex && <meta head-key="robots" name="robots" content="noindex, follow" />}
            </Head>
            <div className="mx-auto w-full max-w-[1280px] px-4 py-10 sm:px-6 lg:px-8">
                <Breadcrumbs items={seo.breadcrumbs} className="mb-3" />
                <header className="flex flex-wrap items-start justify-between gap-4">
                    <div className="max-w-2xl">
                        <h1 className="text-3xl font-bold tracking-tight">{tool.name} alternatives</h1>
                        <p className="mt-2 text-muted-foreground">{seo.description}</p>
                    </div>
                    {product && (
                        <Button asChild variant="secondary">
                            <Link href={`/software/${product.slug}`}>About {product.name}</Link>
                        </Button>
                    )}
                </header>

                {alternatives.length === 0 && (
                    <EmptyState
                        className="mt-8"
                        icon={<Layers className="h-6 w-6" aria-hidden="true" />}
                        title={`No alternatives to ${tool.name} yet`}
                        description="We have not found listed software that is close enough. You can look through the whole catalogue instead."
                        action={
                            <Button asChild variant="secondary">
                                <Link href="/software">Browse software</Link>
                            </Button>
                        }
                    />
                )}
                {groups.map(({ match, title, note }) => {
                    const items = alternatives.filter((a) => a.match === match);
                    if (items.length === 0) return null;
                    return (
                        <section key={match} aria-labelledby={`alt-${match}`} className="mt-10">
                            <h2 id={`alt-${match}`} className="text-xl font-semibold">
                                {title}
                            </h2>
                            <p className="mt-1 text-sm text-muted-foreground">{note(tool.name)}</p>
                            <ul className="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
                                {items.map((alt) => (
                                    <li key={alt.id} className="flex flex-col gap-2">
                                        <div className="flex-1">
                                            <ProductCard product={alt} />
                                        </div>
                                        {alt.reason && <p className="text-sm">{alt.reason}</p>}
                                        {alt.compare_url && (
                                            <Link href={alt.compare_url} rel="nofollow" className="inline-flex min-h-11 items-center gap-1.5 text-sm font-medium text-primary hover:underline">
                                                <ArrowLeftRight className="h-4 w-4" aria-hidden="true" />
                                                Compare {tool.name} and {alt.name}
                                            </Link>
                                        )}
                                    </li>
                                ))}
                            </ul>
                        </section>
                    );
                })}

                {related_tools.length > 0 && (
                    <section aria-labelledby="related-tools" className="mt-12 border-t border-border pt-8">
                        <h2 id="related-tools" className="mb-4 text-xl font-semibold">
                            Other alternatives pages
                        </h2>
                        <ToolLinks tools={related_tools} />
                    </section>
                )}
            </div>
        </PublicLayout>
    );
}
