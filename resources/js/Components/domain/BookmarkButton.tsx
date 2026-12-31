import { useToast } from '@/Components/ui/Toast';
import { cn } from '@/lib/utils';
import { Bookmark } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';

function xsrfToken(): string {
    const match = typeof document !== 'undefined' ? document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]*)/) : null;
    return match ? decodeURIComponent(match[1]) : '';
}

async function sendBookmark(slug: string, bookmarked: boolean): Promise<boolean> {
    const response = await fetch(`/software/${encodeURIComponent(slug)}/bookmark`, {
        method: bookmarked ? 'POST' : 'DELETE',
        credentials: 'same-origin',
        headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest', 'X-XSRF-TOKEN': xsrfToken() },
    });
    if (!response.ok) {
        // The server explains a full guest list (422) in words meant for the visitor.
        const body = response.status === 422 ? ((await response.json()) as { message?: string }) : {};
        throw Object.assign(new Error(`Bookmark failed (${response.status})`), { status: response.status, explanation: body.message });
    }
    return ((await response.json()) as { bookmarked: boolean }).bookmarked;
}

/** Tells the header count about a change without reloading the page. */
export const SHORTLIST_EVENT = 'shortlist:change';

/**
 * Saves a product to the visitor's private shortlist (optimistic, rolled back with a toast on failure). Guests can
 * use it too: their list lives in the session until they sign in.
 * `onChange` lets a list (the dashboard) refresh after a change. The size `lg` shows a text label, `sm` is icon only.
 */
export function BookmarkButton({
    slug,
    name,
    bookmarked: initial = false,
    size = 'sm',
    className,
    onChange,
}: {
    slug: string;
    /** Tells screen-reader users which product each button is for. */
    name: string;
    bookmarked?: boolean;
    size?: 'sm' | 'lg';
    className?: string;
    onChange?: (bookmarked: boolean) => void;
}) {
    const { toast } = useToast();
    const [saved, setSaved] = useState(initial);
    const [pending, setPending] = useState(false);
    const inFlight = useRef(false);

    useEffect(() => {
        if (!inFlight.current) setSaved(initial);
    }, [initial]);

    async function onClick() {
        if (inFlight.current) return;

        const previous = saved;
        inFlight.current = true;
        setPending(true);
        setSaved(!previous);

        try {
            const result = await sendBookmark(slug, !previous);
            setSaved(result);
            if (result !== previous) window.dispatchEvent(new CustomEvent(SHORTLIST_EVENT, { detail: result ? 1 : -1 }));
            onChange?.(result);
        } catch (error) {
            setSaved(previous);
            const { status, explanation } = error as { status?: number; explanation?: string };
            toast({
                variant: 'destructive',
                title: 'Could not update your shortlist',
                description: explanation ?? (status === 429 ? 'Too many requests. Please try again in a minute.' : 'Please try again.'),
            });
        } finally {
            inFlight.current = false;
            setPending(false);
        }
    }

    return (
        <button
            type="button"
            onClick={onClick}
            aria-pressed={saved}
            aria-busy={pending}
            aria-label={`Save ${name} to shortlist`}
            title={saved ? 'Remove from shortlist' : 'Save to shortlist'}
            className={cn(
                'relative z-10 inline-flex items-center gap-1 rounded-md border font-medium transition-colors focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary',
                size === 'lg' ? 'h-11 px-4 text-base' : 'h-8 px-2 text-xs',
                saved ? 'border-primary bg-primary-soft text-primary' : 'border-border bg-surface text-muted-foreground hover:bg-muted hover:text-foreground',
                className,
            )}
        >
            <Bookmark className={size === 'lg' ? 'h-5 w-5' : 'h-4 w-4'} fill={saved ? 'currentColor' : 'none'} aria-hidden="true" />
            {size === 'lg' && <span aria-hidden="true">{saved ? 'Saved' : 'Save'}</span>}
        </button>
    );
}
