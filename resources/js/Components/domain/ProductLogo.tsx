import { cn } from '@/lib/utils';

/** Decorative: the product's name is always next to it. */
export function ProductLogo({ name, url, className = 'h-12 w-12 text-lg' }: { name: string; url: string | null; className?: string }) {
    return url ? (
        <img src={url} alt="" loading="lazy" className={cn('shrink-0 rounded-md border border-border object-cover', className)} />
    ) : (
        <span aria-hidden="true" className={cn('flex shrink-0 items-center justify-center rounded-md bg-primary-soft font-semibold text-primary', className)}>
            {name.charAt(0).toUpperCase()}
        </span>
    );
}
