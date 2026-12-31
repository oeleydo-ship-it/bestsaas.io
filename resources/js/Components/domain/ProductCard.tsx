import { BookmarkButton } from '@/Components/domain/BookmarkButton';
import { PricingBadge } from '@/Components/domain/PricingBadge';
import { ProductLogo } from '@/Components/domain/ProductLogo';
import { Highlight, HighlightRange } from '@/Components/domain/Highlight';
import { Badge } from '@/Components/ui/Badge';
import { Card } from '@/Components/ui/Card';
import { Link } from '@inertiajs/react';
import { Star } from 'lucide-react';

export interface ProductCardData {
    id: number;
    name: string;
    slug: string;
    tagline: string | null;
    logo_url: string | null;
    pricing_model: string | null;
    starting_price?: string | null;
    affiliate_commission?: string | null;
    last_verified_at?: string | null;
    backlink_verified_at?: string | null;
    dofollow_enabled?: boolean;
    votes_count: number;
    views_count?: number;
    outbound_clicks_count?: number;
    ranking_score?: number;
    viewer_voted?: boolean;
    viewer_bookmarked?: boolean;
    rating_avg: number | null;
    reviews_count: number;
    is_featured: boolean;
    status_badges?: string[];
    indie_tags?: string[];
    alternatives_to?: string[];
    category: { name: string; slug: string } | null;
    website_url?: string | null;
    tags?: { name: string; slug: string }[];
}

export function ProductCard({ product, highlight }: { product: ProductCardData; highlight?: { name?: HighlightRange[]; tagline?: HighlightRange[] } }) {
    return (
        <Card className="relative flex h-full flex-col p-5 transition-colors hover:border-primary">
            <div className="flex items-start gap-3">
                <ProductLogo name={product.name} url={product.logo_url} />
                <div className="min-w-0 flex-1">
                    <h3 className="text-base font-semibold leading-snug">
                        <Link href={`/software/${product.slug}`} className="break-words after:absolute after:inset-0 hover:underline">
                            <Highlight text={product.name} ranges={highlight?.name} />
                        </Link>
                    </h3>
                    {product.category && <p className="mt-0.5 text-sm text-muted-foreground">{product.category.name}</p>}
                </div>
                <BookmarkButton slug={product.slug} name={product.name} bookmarked={product.viewer_bookmarked} />
            </div>
            {product.tagline && (
                <p className="mb-4 mt-3 line-clamp-2 text-sm text-foreground">
                    <Highlight text={product.tagline} ranges={highlight?.tagline} />
                </p>
            )}
            <div className="mt-auto flex flex-wrap items-center gap-2 text-sm text-muted-foreground">
                <PricingBadge model={product.pricing_model} startingPrice={product.starting_price} />
                {product.is_featured && <Badge variant="primary">Featured</Badge>}
                {product.rating_avg !== null && product.reviews_count > 0 && (
                    <span className="ml-auto inline-flex items-center gap-1">
                        <Star className="h-4 w-4" aria-hidden="true" />
                        <span className="sr-only">Rated </span>
                        {product.rating_avg.toFixed(1)}
                        <span className="sr-only"> out of 5, </span> ({product.reviews_count}
                        <span className="sr-only"> reviews</span>)
                    </span>
                )}
            </div>
        </Card>
    );
}
