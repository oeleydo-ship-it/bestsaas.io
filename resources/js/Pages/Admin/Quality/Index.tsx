import { Change, ChangeMeta, ChangeTable } from '@/Components/admin/ChangeTable';
import { StatusBadge } from '@/Components/admin/StatusBadge';
import { Badge } from '@/Components/ui/Badge';
import { Button } from '@/Components/ui/Button';
import { EmptyState } from '@/Components/ui/EmptyState';
import { FieldError, Label, Textarea } from '@/Components/ui/Input';
import { Pagination, PaginationLink } from '@/Components/ui/Pagination';
import AdminLayout from '@/Layouts/AdminLayout';
import { cn } from '@/lib/utils';
import { Head, Link, router, useForm, usePage } from '@inertiajs/react';
import { ClipboardCheck } from 'lucide-react';

interface Listing {
    id: number;
    name: string;
    slug: string;
    issues: string[];
    broken_links: { url: string; used_for: string }[];
    duplicates: { id: number; name: string; slug: string; status: string }[];
}

interface Page<T> {
    data: T[];
    links: PaginationLink[];
}

interface Props {
    tab: 'changes' | 'issues' | 'history';
    issue: string | null;
    pending_count: number;
    issue_types: { key: string; label: string; count: number }[];
    changes: Page<Change & { can_decide: boolean }> | null;
    listings: Page<Listing> | null;
}

function Decision({ change }: { change: Change }) {
    const form = useForm<{ notes: string; decision?: string }>({ notes: '' });
    const send = (what: 'approve' | 'reject') => form.post(`/admin/quality/changes/${change.id}/${what}`, { preserveScroll: true });
    const id = `notes-${change.id}`;
    return (
        <div className="space-y-3">
            <div>
                <Label htmlFor={id}>Review notes (needed to reject)</Label>
                <Textarea id={id} rows={2} value={form.data.notes} onChange={(e) => form.setData('notes', e.target.value)} aria-describedby={`${id}-error`} aria-invalid={form.errors.notes ? true : undefined} />
                <FieldError id={`${id}-error`} message={form.errors.notes ?? form.errors.decision} />
            </div>
            <div className="flex gap-2">
                <Button disabled={form.processing} onClick={() => send('approve')}>
                    Approve and publish<span className="sr-only"> changes to {change.product.name}</span>
                </Button>
                <Button variant="secondary" disabled={form.processing} onClick={() => send('reject')}>
                    Reject<span className="sr-only"> changes to {change.product.name}</span>
                </Button>
            </div>
        </div>
    );
}

export default function QualityIndex({ tab, issue, pending_count, issue_types, changes, listings }: Props) {
    const { auth } = usePage().props as unknown as { auth: { is_admin?: boolean } };
    const labels = Object.fromEntries(issue_types.map((t) => [t.key, t.label]));
    const tabs = [
        { key: 'changes', label: `To review (${pending_count})` },
        { key: 'issues', label: 'Needs attention' },
        { key: 'history', label: 'History' },
    ];
    const pill = (active: boolean) =>
        cn('inline-flex min-h-9 items-center rounded-md border px-3 text-sm font-medium', active ? 'border-primary bg-primary-soft text-primary' : 'border-border hover:bg-muted');

    return (
        <AdminLayout>
            <Head title="Data quality" />
            <h1 className="text-2xl font-semibold tracking-tight">Data quality</h1>
            <p className="mb-5 mt-1 text-sm text-muted-foreground">Proposed changes stay off the site until someone other than the proposer approves them. Super admins can also approve their own.</p>

            <nav aria-label="Data quality" className="mb-6 flex flex-wrap gap-2">
                {tabs.map((t) => (
                    <Link key={t.key} href={`/admin/quality?tab=${t.key}`} aria-current={tab === t.key ? 'page' : undefined} className={pill(tab === t.key)}>
                        {t.label}
                    </Link>
                ))}
            </nav>

            {changes && (
                <>
                    {changes.data.length === 0 && (
                        <EmptyState
                            icon={<ClipboardCheck className="h-6 w-6" aria-hidden="true" />}
                            title={tab === 'changes' ? 'Nothing to review' : 'No decisions yet'}
                            description={tab === 'changes' ? 'Proposed changes will wait here for approval.' : 'Approved and rejected changes will be listed here.'}
                        />
                    )}
                    <ul className="space-y-6">
                        {changes.data.map((c) => (
                            <li key={c.id} className="space-y-4 rounded-lg border border-border p-5">
                                <div className="flex flex-wrap items-center gap-3">
                                    <h2 className="text-lg font-semibold">
                                        {c.product.slug ? (
                                            <Link href={`/software/${c.product.slug}`} className="hover:underline">{c.product.name}</Link>
                                        ) : (
                                            c.product.name
                                        )}
                                    </h2>
                                    <StatusBadge status={c.status} />
                                </div>
                                <ChangeMeta change={c} />
                                <ChangeTable rows={c.rows} caption={`Proposed changes to ${c.product.name}`} />
                                {c.status === 'pending' &&
                                    (c.can_decide ? <Decision change={c} /> : <p className="text-sm font-medium">You proposed this, so someone else has to review it.</p>)}
                            </li>
                        ))}
                    </ul>
                    <Pagination links={changes.links} className="mt-6" />
                </>
            )}

            {listings && (
                <>
                    <nav aria-label="Issues" className="mb-5 flex flex-wrap gap-2">
                        <Link href="/admin/quality?tab=issues" aria-current={issue === null ? 'page' : undefined} className={pill(issue === null)}>All</Link>
                        {issue_types.map((t) => (
                            <Link key={t.key} href={`/admin/quality?tab=issues&issue=${t.key}`} aria-current={issue === t.key ? 'page' : undefined} className={pill(issue === t.key)}>
                                {t.label} ({t.count})
                            </Link>
                        ))}
                    </nav>
                    {listings.data.length === 0 && (
                        <EmptyState icon={<ClipboardCheck className="h-6 w-6" aria-hidden="true" />} title="Nothing found" description="No published listing has this problem right now." />
                    )}
                    <ul className="divide-y divide-border border-y border-border">
                        {listings.data.map((l) => (
                            <li key={l.id} className="space-y-3 py-4">
                                <div className="flex flex-wrap items-center gap-x-4 gap-y-2">
                                    <h2 className="font-semibold">
                                        <Link href={`/software/${l.slug}`} className="hover:underline">{l.name}</Link>
                                    </h2>
                                    <span className="flex flex-wrap gap-1.5">
                                        {l.issues.map((i) => <Badge key={i} variant="warning">{labels[i]}</Badge>)}
                                    </span>
                                    {auth.is_admin && (
                                        <Link href={`/admin/products/${l.id}/data`} className="ml-auto text-sm font-medium text-primary hover:underline">
                                            Correct<span className="sr-only"> {l.name}</span>
                                        </Link>
                                    )}
                                </div>
                                {l.broken_links.map((b) => (
                                    <p key={b.url} className="flex flex-wrap items-center gap-x-4 gap-y-1 text-sm">
                                        <span className="break-all">{b.used_for}: {b.url}</span>
                                        <Button size="sm" variant="secondary" onClick={() => router.post(`/admin/products/${l.id}/links`, { url: b.url, works: true }, { preserveScroll: true })}>
                                            It works now<span className="sr-only">: {b.url}</span>
                                        </Button>
                                    </p>
                                ))}
                                {l.duplicates.map((d) => (
                                    <p key={d.id} className="flex flex-wrap items-center gap-x-4 gap-y-1 text-sm">
                                        <span>
                                            Looks like {d.status === 'published' ? <Link href={`/software/${d.slug}`} className="font-medium text-primary hover:underline">{d.name}</Link> : <span className="font-medium">{d.name}</span>} ({d.status}, {d.slug}). Merge them from the products list.
                                        </span>
                                        <Button size="sm" variant="secondary" onClick={() => router.post(`/admin/products/${l.id}/duplicates/${d.id}/dismiss`, {}, { preserveScroll: true })}>
                                            Different products<span className="sr-only">: {l.name} and {d.name}</span>
                                        </Button>
                                    </p>
                                ))}
                            </li>
                        ))}
                    </ul>
                    <Pagination links={listings.links} className="mt-6" />
                </>
            )}
        </AdminLayout>
    );
}
