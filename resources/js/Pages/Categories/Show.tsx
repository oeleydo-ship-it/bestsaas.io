import { DirectoryFilters, DirectoryOptions } from '@/Components/domain/FilterSidebar';
import { ProductCardData } from '@/Components/domain/ProductCard';
import { Paginated, ProductListing, Seo } from '@/Components/domain/ProductListing';
import Breadcrumbs from '@/Components/seo/Breadcrumbs';
import PublicLayout from '@/Layouts/PublicLayout';
import { Head, Link } from '@inertiajs/react';
import { Fragment } from 'react';

export default function Show({
    category,
    ...props
}: {
    category: {
        name: string;
        slug: string;
        description: string | null;
        icon: string | null;
        top_products?: { name: string; slug: string }[];
        products_count?: number;
    };
    products: Paginated<ProductCardData>;
    filters: DirectoryFilters;
    sort: string;
    options: DirectoryOptions;
    seo: Seo;
}) {
    return (
        <PublicLayout>
            <Head title={props.seo.title}>
                {category.description && <meta head-key="description" name="description" content={category.description} />}
            </Head>
            <div className="mx-auto w-full max-w-[1280px] px-4 py-10 sm:px-6 lg:px-8">
                <Breadcrumbs items={props.seo.breadcrumbs} className="mb-3" />
                <h1 className="text-3xl font-bold tracking-tight">{category.name}</h1>
                {category.description && <p className="mt-2 max-w-3xl text-muted-foreground">{category.description}</p>}
                {(category.top_products?.length ?? 0) > 0 && (
                    <p className="mt-2 max-w-3xl text-muted-foreground">
                        We list {category.products_count} {category.name} {category.products_count === 1 ? 'product' : 'products'}. Among them
                        are{' '}
                        {category.top_products!.map((p, i, all) => (
                            <Fragment key={p.slug}>
                                {i > 0 && (i === all.length - 1 ? ' and ' : ', ')}
                                <Link href={`/software/${p.slug}`} className="font-semibold text-foreground hover:underline">
                                    {p.name}
                                </Link>
                            </Fragment>
                        ))}
                        .
                    </p>
                )}
                <div className="mt-6">
                    <ProductListing {...props} action={`/categories/${category.slug}`} />
                </div>
            </div>
        </PublicLayout>
    );
}
