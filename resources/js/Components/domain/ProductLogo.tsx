import { cn } from '@/lib/utils';
import { useState } from 'react';

/** Decorative: the product's name is always next to it. */
export function ProductLogo({ name, url, className = 'h-12 w-12 text-lg' }: { name: string; url: string | null; className?: string }) {
    const [broken, setBroken] = useState<string | null>(null);

    return url && url !== broken ? (
        <img
            src={url}
            alt=""
            loading="lazy"
            // The ref covers an image that failed before React took over the server-rendered page.
            ref={(img) => {
                if (img?.complete && img.naturalWidth === 0 && img.currentSrc) setBroken(url);
            }}
            onError={() => setBroken(url)}
            className={cn('shrink-0 rounded-md border border-border object-cover', className)}
        />
    ) : (
        <span aria-hidden="true" className={cn('flex shrink-0 items-center justify-center rounded-md bg-primary-soft font-semibold text-primary', className)}>
            {name.charAt(0).toUpperCase()}
        </span>
    );
}
