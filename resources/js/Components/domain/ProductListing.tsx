import { Crumb } from '@/Components/seo/Breadcrumbs';
import { DirectoryFilters, DirectoryOptions, FilterSidebar } from '@/Components/domain/FilterSidebar';
import { ProductCard, ProductCardData } from '@/Components/domain/ProductCard';
import { Button } from '@/Components/ui/Button';
import { Dialog, DialogContent, DialogDescription, DialogTitle, DialogTrigger } from '@/Components/ui/Dialog';
import { EmptyState } from '@/Components/ui/EmptyState';
import { Pagination, PaginationLink } from '@/Components/ui/Pagination';
import { Head, Link } from '@inertiajs/react';
import { ArrowLeftRight, SearchX, SlidersHorizontal } from 'lucide-react';
import { useState } from 'react';

export interface Paginated<T> {
    data: T[];
    links: PaginationLink[];
    total: number;
    current_page: number;
    last_page: number;
}

export interface Seo {
    canonical: string;
    noindex: boolean;
    title: string;
    breadcrumbs?: Crumb[];
}

/** Same as discovery.compare.max (config/discovery.php). */
const MAX_COMPARE = 4;

/** Shared listing body for /software and /categories/{slug}. */
export function ProductListing({
    products,
    filters,
    sort,
    options,
    seo,
    action,
    categories,
}: {
    products: Paginated<ProductCardData>;
    filters: DirectoryFilters;
    sort: string;
    options: DirectoryOptions;
    seo: Seo;
    action: string;
    categories?: { name: string; slug: string }[];
}) {
    const [compareIds, setCompareIds] = useState<number[]>([]);
    const [filtersOpen, setFiltersOpen] = useState(false);
    const active = Object.entries(filters).reduce((n, [key, v]) => n + (key === 'needs' ? (v as string[]).length : 1), 0);
    const sidebar = <FilterSidebar key={JSON.stringify([filters, sort])} action={action} filters={filters} sort={sort} options={options} categories={categories} />;

    const toggleCompare = (id: number) => {
        setCompareIds((prev) => {
            if (prev.includes(id)) return prev.filter((x) => x !== id);
            if (prev.length >= MAX_COMPARE) return prev;
            return [...prev, id];
        });
    };

    return (
        <>
            <Head>
                <link head-key="canonical" rel="canonical" href={seo.canonical} />
                {seo.noindex && <meta head-key="robots" name="robots" content="noindex, follow" />}
            </Head>
            <div className="grid gap-8 lg:grid-cols-[16rem_1fr]">
                <aside aria-label="Filters" className="hidden lg:block">
                    {sidebar}
                </aside>
                <Dialog key={JSON.stringify([filters, sort])} open={filtersOpen} onOpenChange={setFiltersOpen}>
                    <DialogTrigger asChild>
                        <Button variant="secondary" className="h-11 w-full lg:hidden">
                            <SlidersHorizontal className="h-4 w-4" aria-hidden="true" />
                            Filter and sort{active > 0 && ` (${active})`}
                        </Button>
                    </DialogTrigger>
                    <DialogContent className="bottom-0 left-auto right-0 top-0 max-w-sm translate-x-0 translate-y-0 overflow-y-auto rounded-none">
                        <DialogTitle className="mb-4">Filter and sort</DialogTitle>
                        <DialogDescription className="sr-only">Choose filters, then press Apply.</DialogDescription>
                        {sidebar}
                    </DialogContent>
                </Dialog>
                <section aria-label="Results">
                    <h2 id="results-heading" tabIndex={-1} className="sr-only">
                        Results
                    </h2>
                    <p className="mb-4 text-sm text-muted-foreground" aria-live="polite">
                        {products.total} {products.total === 1 ? 'product' : 'products'} found
                    </p>
                    {products.data.length === 0 ? (
                        <EmptyState
                            icon={<SearchX className="h-6 w-6" aria-hidden="true" />}
                            title={sort === 'rated' ? 'No top-rated products yet' : 'No products found'}
                            description={
                                sort === 'rated'
                                    ? 'Products appear here once they have enough reviews to be ranked fairly.'
                                    : 'Try removing a filter or searching for something else.'
                            }
                        />
                    ) : (
                        <ul className="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                            {products.data.map((p) => {
                                const checked = compareIds.includes(p.id);
                                return (
                                    <li key={p.id} className="flex flex-col">
                                        <div className="flex-1">
                                            <ProductCard product={p} />
                                        </div>
                                        <label className="inline-flex min-h-11 cursor-pointer items-center gap-2 self-start px-1 text-sm text-muted-foreground hover:text-foreground">
                                            <input
                                                type="checkbox"
                                                checked={checked}
                                                disabled={!checked && compareIds.length >= MAX_COMPARE}
                                                onChange={() => toggleCompare(p.id)}
                                                className="h-4 w-4 rounded border-border text-primary"
                                            />
                                            Compare<span className="sr-only"> {p.name}</span>
                                        </label>
                                    </li>
                                );
                            })}
                        </ul>
                    )}
                    <Pagination links={products.links} className="mt-8" />
                </section>
            </div>

            {compareIds.length > 0 && (
                <div role="region" aria-label="Comparison" className="fixed inset-x-4 bottom-4 z-30 mx-auto flex max-w-md items-center justify-between gap-3 rounded-lg border border-border bg-surface px-4 py-3 shadow-pop">
                    <span className="text-sm font-semibold text-foreground">
                        Compare ({compareIds.length}/{MAX_COMPARE})
                    </span>
                    {compareIds.length >= 2 ? (
                        <Button asChild size="sm">
                            <Link href={`/compare?ids=${compareIds.join(',')}`}>
                                <ArrowLeftRight className="mr-1.5 h-3.5 w-3.5" />
                                Compare now
                            </Link>
                        </Button>
                    ) : (
                        <span className="text-sm text-muted-foreground">Select 1 more product</span>
                    )}
                    <button
                        type="button"
                        onClick={() => setCompareIds([])}
                        className="text-sm text-muted-foreground hover:text-foreground"
                    >
                        Clear
                    </button>
                </div>
            )}
        </>
    );
}
