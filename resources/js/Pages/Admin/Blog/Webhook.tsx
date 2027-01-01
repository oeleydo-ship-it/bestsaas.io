import { BlogHeader } from '@/Components/blog/BlogAdmin';
import { Badge, BadgeVariant } from '@/Components/ui/Badge';
import { Button } from '@/Components/ui/Button';
import { Card } from '@/Components/ui/Card';
import { Input, Label } from '@/Components/ui/Input';
import AdminLayout from '@/Layouts/AdminLayout';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { Check, Copy } from 'lucide-react';
import { FormEvent, useEffect, useState } from 'react';

interface Delivery {
    id: number;
    result: 'created' | 'updated' | 'test' | 'refused';
    title: string | null;
    message: string | null;
    fields: string[];
    post_id: number | null;
    created_at: string;
}

interface Props {
    connection: { enabled: boolean; always_draft: boolean; token_hint: string | null; token_created_at: string | null; last_rejected_at: string | null };
    path: string;
    new_token: string | null;
    deliveries: Delivery[];
}

const results: Record<Delivery['result'], { label: string; variant: BadgeVariant }> = {
    created: { label: 'Added', variant: 'success' },
    updated: { label: 'Updated', variant: 'primary' },
    test: { label: 'Test', variant: 'outline' },
    refused: { label: 'Refused', variant: 'destructive' },
};
const when = (iso: string) => new Date(iso).toLocaleString('en-GB', { dateStyle: 'medium', timeStyle: 'short' });

function CopyField({ id, label, value }: { id: string; label: string; value: string }) {
    const [copied, setCopied] = useState(false);
    const copy = async () => {
        try {
            await navigator.clipboard.writeText(value);
            setCopied(true);
            setTimeout(() => setCopied(false), 2000);
        } catch {
            document.querySelector<HTMLInputElement>(`#${id}`)?.select();
        }
    };

    return (
        <div>
            <Label htmlFor={id}>{label}</Label>
            <div className="flex gap-2">
                <Input id={id} readOnly value={value} className="font-mono text-xs" onFocus={(e) => e.target.select()} />
                <Button variant="secondary" onClick={copy} aria-label={`Copy ${label.toLowerCase()}`}>
                    {copied ? <Check className="h-4 w-4" aria-hidden="true" /> : <Copy className="h-4 w-4" aria-hidden="true" />}
                    <span aria-live="polite">{copied ? 'Copied' : 'Copy'}</span>
                </Button>
            </div>
        </div>
    );
}

export default function Webhook({ connection, path, new_token, deliveries }: Props) {
    const [address, setAddress] = useState(path);
    useEffect(() => setAddress(window.location.origin + path), [path]);
    const form = useForm({ enabled: connection.enabled, always_draft: connection.always_draft });
    const save = (e: FormEvent) => {
        e.preventDefault();
        form.put('/admin/blog/webhook', { preserveScroll: true });
    };
    const createToken = () => {
        if (!connection.token_hint || window.confirm('Create a new token? The current one stops working at once.')) {
            router.post('/admin/blog/webhook/token', {}, { preserveScroll: true });
        }
    };
    const box = (name: 'enabled' | 'always_draft', label: string, hint: string) => (
        <label className="flex items-start gap-2 text-sm">
            <input type="checkbox" className="mt-0.5 h-4 w-4 rounded border-border" checked={form.data[name]} onChange={(e) => form.setData(name, e.target.checked)} />
            <span>
                <span className="font-medium">{label}</span>
                <span className="block text-muted-foreground">{hint}</span>
            </span>
        </label>
    );

    return (
        <AdminLayout>
            <Head title="Blog webhook" />
            <BlogHeader title="Blog webhook" description="Let a writing tool such as SoWriter, Zapier or Make send articles straight to this blog." />
            <div className="grid gap-6 lg:grid-cols-2">
                <Card className="h-fit space-y-4 p-6">
                    <h2 className="font-semibold">Connection details</h2>
                    <CopyField id="webhook-address" label="Webhook address" value={address} />
                    {new_token ? (
                        <div className="space-y-2" role="status">
                            <CopyField id="webhook-token" label="Bearer token" value={new_token} />
                            <p className="text-sm text-warning">Copy it now. It is not shown again.</p>
                        </div>
                    ) : (
                        <p className="text-sm text-muted-foreground">
                            {connection.token_hint && connection.token_created_at
                                ? `Token ending in ${connection.token_hint}, created ${when(connection.token_created_at)}.`
                                : 'There is no token yet, so nothing can be sent in.'}
                        </p>
                    )}
                    <Button variant={connection.token_hint ? 'secondary' : 'primary'} onClick={createToken}>
                        {connection.token_hint ? 'Create a new token' : 'Create token'}
                    </Button>
                    {connection.last_rejected_at && (
                        <p className="text-sm text-destructive">A request without the right token was refused on {when(connection.last_rejected_at)}.</p>
                    )}
                </Card>
                <Card className="h-fit p-6">
                    <form onSubmit={save} className="space-y-4">
                        <h2 className="font-semibold">What happens with new articles</h2>
                        {box('enabled', 'Accept articles', 'Switch off to refuse everything that is sent.')}
                        {box('always_draft', 'Always save as draft', 'Off: the sending tool decides, so "Publish" in SoWriter goes live at once. On: everything waits here as a draft.')}
                        <Button type="submit" disabled={form.processing}>
                            Save
                        </Button>
                    </form>
                </Card>
            </div>
            <Card className="mt-6 p-6">
                <h2 className="font-semibold">Recent requests</h2>
                {deliveries.length === 0 ? (
                    <p className="py-6 text-center text-sm text-muted-foreground">Nothing has arrived yet. Use the test button of the sending tool.</p>
                ) : (
                    <ul className="mt-3 divide-y divide-border">
                        {deliveries.map((d) => (
                            <li key={d.id} className="flex flex-wrap items-start justify-between gap-2 py-3 text-sm">
                                <div className="min-w-0 flex-1">
                                    <p className="break-words font-medium">
                                        {d.post_id ? (
                                            <Link href={`/admin/blog/${d.post_id}/edit`} className="hover:underline">
                                                {d.title}
                                            </Link>
                                        ) : (
                                            (d.title ?? 'No title')
                                        )}
                                    </p>
                                    {d.message && <p className="text-muted-foreground">{d.message}</p>}
                                    {d.result === 'refused' && d.fields.length > 0 && <p className="break-words text-xs text-muted-foreground">Fields received: {d.fields.join(', ')}</p>}
                                </div>
                                <div className="flex shrink-0 items-center gap-2">
                                    <span className="text-xs text-muted-foreground">{when(d.created_at)}</span>
                                    <Badge variant={results[d.result].variant}>{results[d.result].label}</Badge>
                                </div>
                            </li>
                        ))}
                    </ul>
                )}
            </Card>
        </AdminLayout>
    );
}
