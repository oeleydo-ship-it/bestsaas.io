export interface ChangeRow {
    label: string;
    before: string | null;
    after: string | null;
}

const Value = ({ text }: { text: string | null }) =>
    text === null ? <span className="text-muted-foreground">Nothing</span> : <span className="whitespace-pre-line break-words">{text}</span>;

/** What a proposed change would replace, value by value. */
export function ChangeTable({ rows, caption }: { rows: ChangeRow[]; caption: string }) {
    if (rows.length === 0) return <p className="text-sm text-muted-foreground">Same as the live listing.</p>;
    return (
        <div role="region" aria-label={caption} tabIndex={0} className="relative overflow-x-auto rounded-md border border-border">
            <table className="w-full min-w-[36rem] text-left text-sm">
                <caption className="sr-only">{caption}</caption>
                <thead className="bg-muted">
                    <tr>
                        <th scope="col" className="w-1/4 px-3 py-2 font-medium">Detail</th>
                        <th scope="col" className="px-3 py-2 font-medium">Before</th>
                        <th scope="col" className="px-3 py-2 font-medium">Proposed</th>
                    </tr>
                </thead>
                <tbody className="divide-y divide-border">
                    {rows.map((r) => (
                        <tr key={r.label} className="align-top">
                            <th scope="row" className="px-3 py-2 font-medium">{r.label}</th>
                            <td className="px-3 py-2"><Value text={r.before} /></td>
                            <td className="px-3 py-2"><Value text={r.after} /></td>
                        </tr>
                    ))}
                </tbody>
            </table>
        </div>
    );
}

export interface Change {
    id: number;
    status: 'pending' | 'approved' | 'rejected';
    product: { id: number; name: string; slug: string | null };
    rows: ChangeRow[];
    reason: string | null;
    proposed_by: string | null;
    proposed_at: string;
    reviewed_by: string | null;
    reviewed_at: string | null;
    review_notes: string | null;
}

export function ChangeMeta({ change }: { change: Change }) {
    return (
        <div className="space-y-1 text-sm">
            <p className="text-muted-foreground">
                Proposed by {change.proposed_by ?? 'a deleted account'} on {change.proposed_at}.
                {change.reviewed_at && ` ${change.status === 'approved' ? 'Approved' : 'Rejected'} by ${change.reviewed_by ?? 'a deleted account'} on ${change.reviewed_at}.`}
            </p>
            {change.reason && <p><span className="font-medium">Why:</span> {change.reason}</p>}
            {change.review_notes && <p><span className="font-medium">Review notes:</span> {change.review_notes}</p>}
        </div>
    );
}
