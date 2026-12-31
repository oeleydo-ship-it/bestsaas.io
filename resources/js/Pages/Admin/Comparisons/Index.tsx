import { Badge } from '@/Components/ui/Badge';
import { Button } from '@/Components/ui/Button';
import { EmptyState } from '@/Components/ui/EmptyState';
import { FieldError, Input, Label, Textarea } from '@/Components/ui/Input';
import { Pagination, PaginationLink } from '@/Components/ui/Pagination';
import AdminLayout from '@/Layouts/AdminLayout';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { ArrowLeftRight } from 'lucide-react';
import { FormEvent, useState } from 'react';

interface Row {
    id: number;
    products: ({ name: string; slug: string } | null)[];
    summary: string;
    published: boolean;
    visible: boolean;
    path: string | null;
}

interface Props {
    min_summary: number;
    comparisons: { data: Row[]; links: PaginationLink[] };
}

/** Creates a comparison, or edits the text of an existing one. */
function ComparisonForm({ row, min, onSaved }: { row?: Row; min: number; onSaved?: () => void }) {
    const form = useForm({ a: '', b: '', summary: row?.summary ?? '', published: row?.published ?? false });
    const id = row ? `c${row.id}` : 'new';
    const submit = (e: FormEvent) => {
        e.preventDefault();
        const opts = {
            preserveScroll: true,
            onSuccess: () => {
                if (!row) form.reset();
                onSaved?.();
            },
        };
        if (row) form.put(`/admin/comparisons/${row.id}`, opts);
        else form.post('/admin/comparisons', opts);
    };
    return (
        <form onSubmit={submit} className="space-y-4">
            {!row && (
                <div className="grid gap-4 sm:grid-cols-2">
                    {(['a', 'b'] as const).map((k) => (
                        <div key={k}>
                            <Label htmlFor={`${id}-${k}`}>{k === 'a' ? 'First' : 'Second'} product: its page address, such as acme-crm</Label>
                            <Input id={`${id}-${k}`} required value={form.data[k]} onChange={(e) => form.setData(k, e.target.value.trim())} aria-describedby={`${id}-${k}-error`} aria-invalid={form.errors[k] ? true : undefined} />
                            <FieldError id={`${id}-${k}-error`} message={form.errors[k]} />
                        </div>
                    ))}
                </div>
            )}
            <div>
                <Label htmlFor={`${id}-summary`}>Who each product suits, and why (at least {min} characters to publish; {form.data.summary.length} now)</Label>
                <Textarea id={`${id}-summary`} rows={5} required value={form.data.summary} onChange={(e) => form.setData('summary', e.target.value)} aria-describedby={`${id}-summary-error`} aria-invalid={form.errors.summary ? true : undefined} />
                <FieldError id={`${id}-summary-error`} message={form.errors.summary} />
            </div>
            <label className="flex items-center gap-3 text-sm">
                <input type="checkbox" checked={form.data.published} onChange={(e) => form.setData('published', e.target.checked)} className="h-5 w-5 rounded border-border text-primary" />
                Publish: link to it, and let search engines list it
            </label>
            <Button type="submit" disabled={form.processing}>{row ? 'Save comparison' : 'Add comparison'}</Button>
        </form>
    );
}

function Item({ row, min }: { row: Row; min: number }) {
    const [mode, setMode] = useState<'view' | 'edit' | 'delete'>('view');
    const name = row.products.map((p) => p?.name ?? 'Deleted product').join(' and ');
    return (
        <li className="space-y-3 py-5">
            <div className="flex flex-wrap items-center gap-3">
                <h3 className="font-semibold">{row.path ? <Link href={row.path} className="hover:underline">{name}</Link> : name}</h3>
                <Badge variant={row.visible ? 'success' : 'default'}>{row.visible ? 'Published' : row.published ? 'Hidden: a product is not published' : 'Draft'}</Badge>
                <span className="ml-auto flex gap-2">
                    <Button size="sm" variant="secondary" aria-expanded={mode === 'edit'} onClick={() => setMode(mode === 'edit' ? 'view' : 'edit')}>{mode === 'edit' ? 'Close' : 'Edit'}<span className="sr-only"> {name}</span></Button>
                    {mode === 'delete' ? (
                        <>
                            <Button size="sm" variant="destructive" onClick={() => router.delete(`/admin/comparisons/${row.id}`, { preserveScroll: true })}>Delete for good<span className="sr-only">: {name}</span></Button>
                            <Button size="sm" variant="secondary" onClick={() => setMode('view')}>Keep</Button>
                        </>
                    ) : (
                        <Button size="sm" variant="secondary" onClick={() => setMode('delete')}>Delete<span className="sr-only"> {name}</span></Button>
                    )}
                </span>
            </div>
            {mode === 'edit' ? <ComparisonForm row={row} min={min} onSaved={() => setMode('view')} /> : <p className="line-clamp-2 text-sm text-muted-foreground">{row.summary}</p>}
        </li>
    );
}

export default function ComparisonsIndex({ comparisons, min_summary }: Props) {
    return (
        <AdminLayout>
            <Head title="Comparisons" />
            <h1 className="text-2xl font-semibold tracking-tight">Comparisons</h1>
            <p className="mt-1 text-sm text-muted-foreground">Visitors can compare any products. Only the ones you write and publish here are offered to search engines.</p>
            <section aria-labelledby="add-comparison" className="mt-6 rounded-lg border border-border p-5">
                <h2 id="add-comparison" className="mb-4 text-lg font-semibold">Add a comparison</h2>
                <ComparisonForm min={min_summary} />
            </section>
            <h2 className="mt-8 text-lg font-semibold">All comparisons</h2>
            {comparisons.data.length === 0 ? (
                <EmptyState className="mt-4" icon={<ArrowLeftRight className="h-6 w-6" aria-hidden="true" />} title="No comparisons yet" description="Add one above to give it a page of its own." />
            ) : (
                <ul className="divide-y divide-border">{comparisons.data.map((r) => <Item key={r.id} row={r} min={min_summary} />)}</ul>
            )}
            <Pagination links={comparisons.links} className="mt-6" />
        </AdminLayout>
    );
}
