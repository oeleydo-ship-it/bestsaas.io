import { cn } from '@/lib/utils';
import { Check, CircleHelp, X } from 'lucide-react';

export type EvidenceStatus = 'yes' | 'no' | 'unknown';

const looks = {
    yes: { icon: Check, text: 'Yes', color: 'text-success' },
    no: { icon: X, text: 'No', color: 'text-destructive' },
    unknown: { icon: CircleHelp, text: 'Not known', color: 'text-muted-foreground' },
};

export const formatDate = (date: string) =>
    new Date(`${date}T00:00:00Z`).toLocaleDateString('en-GB', { day: 'numeric', month: 'short', year: 'numeric', timeZone: 'UTC' });

/** "Source, checked 3 Dec 2026", linked when the source is a web address. */
export function SourceNote({ url, checkedAt, subject }: { url: string | null; checkedAt: string | null; subject: string }) {
    if (!url && !checkedAt) return null;
    return (
        <span className="block text-xs text-muted-foreground">
            {url && (
                <a href={url} target="_blank" rel="noopener noreferrer nofollow" className="underline hover:text-foreground">
                    Source<span className="sr-only"> for {subject} (opens in a new tab)</span>
                </a>
            )}
            {url && checkedAt && ', '}
            {checkedAt && `checked ${formatDate(checkedAt)}`}
        </span>
    );
}

/** One checked answer. The word is always shown: colour and icon never carry the meaning alone. */
export function Evidence({ status, label, detail, sourceUrl = null, checkedAt = null, subject }: {
    status: EvidenceStatus;
    /** Shown instead of Yes / No / Not known. */
    label?: string;
    detail?: string | null;
    sourceUrl?: string | null;
    checkedAt?: string | null;
    /** What the source is about, for screen readers. */
    subject: string;
}) {
    const { icon: Icon, text, color } = looks[status];
    return (
        <span className="flex items-start gap-2 text-sm">
            <Icon className={cn('mt-0.5 h-4 w-4 shrink-0', color)} aria-hidden="true" />
            <span>
                <span className="font-medium">
                    {label ? `${label}: ${text.toLowerCase()}` : text}
                </span>
                {detail && <span className="block text-muted-foreground">{detail}</span>}
                <SourceNote url={sourceUrl} checkedAt={checkedAt} subject={subject} />
            </span>
        </span>
    );
}
