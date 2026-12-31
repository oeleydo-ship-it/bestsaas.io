import { Change, ChangeMeta, ChangeTable } from '@/Components/admin/ChangeTable';
import { StatusBadge } from '@/Components/admin/StatusBadge';
import { Button } from '@/Components/ui/Button';
import { FieldError, Input, Label, NativeSelect, Textarea } from '@/Components/ui/Input';
import AdminLayout from '@/Layouts/AdminLayout';
import { PricingRule } from '@/lib/costEstimate';
import { Head, Link, router, useForm } from '@inertiajs/react';
import { Plus } from 'lucide-react';
import { cloneElement, FormEvent, ReactElement, ReactNode } from 'react';

interface StoredFact {
    supported: boolean;
    note: string | null;
    source_url: string;
    checked_at: string;
}

interface Props {
    product: { id: number; name: string; slug: string; status: string; website_url: string | null };
    data: {
        pricing_rules: Omit<PricingRule, 'id'>[];
        facts: Record<string, StoredFact>;
        editorial: { best_for?: string; pros?: string[]; cons?: string[]; faq?: { question: string; answer: string }[] } | null;
    };
    need_groups: { group: string; needs: { key: string; label: string }[] }[];
    currencies: string[];
    links: { url: string; used_for: string; works: boolean | null; checked_at: string | null }[];
    history: Change[];
    alternatives: { id: number; name: string; slug: string; position: number; reason: string | null }[];
}

interface PriceRow {
    plan: string;
    kind: PricingRule['kind'];
    interval: string;
    amount: string;
    currency: string;
    min_seats: string;
    max_seats: string;
    source_url: string;
    checked_at: string;
}

interface FactRow {
    key: string;
    supported: '' | '1' | '0';
    note: string;
    source_url: string;
    checked_at: string;
}

const lines = (text: string) => text.split('\n').map((l) => l.trim()).filter(Boolean);
const blankPrice: PriceRow = { plan: '', kind: 'per_seat', interval: 'month', amount: '', currency: 'USD', min_seats: '', max_seats: '', source_url: '', checked_at: '' };

/** A labelled control with its error, tied together for screen readers. */
function Field({ id, label, error, children, className }: { id: string; label: string; error?: string; children: ReactElement; className?: string }) {
    return (
        <div className={className}>
            <Label htmlFor={id}>{label}</Label>
            {cloneElement(children, { id, 'aria-invalid': error ? true : undefined, 'aria-describedby': error ? `${id}-error` : undefined })}
            <FieldError id={`${id}-error`} message={error} />
        </div>
    );
}

function Section({ title, note, children }: { title: string; note?: string; children: ReactNode }) {
    return (
        <section className="border-t border-border pt-6">
            <h2 className="text-lg font-semibold">{title}</h2>
            {note && <p className="mt-1 text-sm text-muted-foreground">{note}</p>}
            <div className="mt-4 space-y-4">{children}</div>
        </section>
    );
}

function Alternatives({ product, alternatives }: Pick<Props, 'product' | 'alternatives'>) {
    const form = useForm({ alternative_slug: '', position: String(alternatives.length + 1), reason: '' });
    const base = `/admin/products/${product.id}/alternatives`;
    const add = (e: FormEvent) => {
        e.preventDefault();
        form.post(base, { preserveScroll: true, onSuccess: () => form.reset('alternative_slug', 'reason') });
    };
    return (
        <Section title="Editors' alternatives" note="Shown first on the alternatives page, lowest number first. Saved straight away.">
            {alternatives.length === 0 && <p className="text-sm text-muted-foreground">No picks yet. The page shows automatic matches and stays out of search engines.</p>}
            <ol className="divide-y divide-border">
                {alternatives.map((a) => (
                    <li key={a.id} className="flex flex-wrap items-center gap-x-4 gap-y-2 py-2 text-sm">
                        <span className="w-8 text-muted-foreground">{a.position}.</span>
                        <span className="min-w-0 flex-1">
                            <span className="font-medium">{a.name}</span>
                            {a.reason && <span className="block text-muted-foreground">{a.reason}</span>}
                        </span>
                        <Button type="button" size="sm" variant="secondary" onClick={() => router.delete(`${base}/${a.id}`, { preserveScroll: true })}>
                            Remove<span className="sr-only"> {a.name}</span>
                        </Button>
                    </li>
                ))}
            </ol>
            <form onSubmit={add} className="grid items-start gap-4 sm:grid-cols-[1fr_6rem]">
                <Field id="alt-slug" label="Page address of the alternative, such as acme-crm" error={form.errors.alternative_slug}>
                    <Input value={form.data.alternative_slug} onChange={(e) => form.setData('alternative_slug', e.target.value)} required />
                </Field>
                <Field id="alt-position" label="Position" error={form.errors.position}>
                    <Input type="number" min={0} max={999} value={form.data.position} onChange={(e) => form.setData('position', e.target.value)} />
                </Field>
                <Field id="alt-reason" label="Why someone would choose it (shown to visitors)" error={form.errors.reason} className="sm:col-span-2">
                    <Input maxLength={300} value={form.data.reason} onChange={(e) => form.setData('reason', e.target.value)} />
                </Field>
                <div className="sm:col-span-2">
                    <Button type="submit" variant="secondary" disabled={form.processing}>Add or update alternative</Button>
                </div>
            </form>
        </Section>
    );
}

export default function ProductData({ product, data, need_groups, currencies, links, history, alternatives }: Props) {
    const form = useForm({
        pricing_rules: data.pricing_rules.map((r): PriceRow => ({
            plan: r.plan,
            kind: r.kind,
            interval: r.interval ?? 'month',
            amount: r.amount_minor === null ? '' : (r.amount_minor / 100).toFixed(2),
            currency: r.currency ?? 'USD',
            min_seats: r.min_seats?.toString() ?? '',
            max_seats: r.max_seats?.toString() ?? '',
            source_url: r.source_url ?? '',
            checked_at: r.checked_at ?? '',
        })),
        facts: need_groups.flatMap((g) => g.needs).map(({ key }): FactRow => {
            const f = data.facts[key];
            return { key, supported: f ? (f.supported ? '1' : '0') : '', note: f?.note ?? '', source_url: f?.source_url ?? '', checked_at: f?.checked_at ?? '' };
        }),
        best_for: data.editorial?.best_for ?? '',
        pros: (data.editorial?.pros ?? []).join('\n'),
        cons: (data.editorial?.cons ?? []).join('\n'),
        faq: data.editorial?.faq ?? [],
        reason: '',
    });
    const answered = form.data.facts.filter((f) => f.supported !== '');
    const errors = form.errors as Record<string, string | undefined>;
    const factError = (key: string, field: string) => errors[`facts.${answered.findIndex((f) => f.key === key)}.${field}`];
    const editorialError = (prefix: string) => Object.entries(errors).find(([k]) => k === prefix || k.startsWith(`${prefix}.`))?.[1];

    const setPrice = (i: number, patch: Partial<PriceRow>) => form.setData('pricing_rules', form.data.pricing_rules.map((r, n) => (n === i ? { ...r, ...patch } : r)));
    const setFact = (key: string, patch: Partial<FactRow>) => form.setData('facts', form.data.facts.map((f) => (f.key === key ? { ...f, ...patch } : f)));
    const setQuestion = (i: number, patch: Partial<{ question: string; answer: string }>) => form.setData('faq', form.data.faq.map((q, n) => (n === i ? { ...q, ...patch } : q)));

    const submit = (e: FormEvent) => {
        e.preventDefault();
        form.transform((d) => ({
            // Values the chosen kind does not use are left out.
            pricing_rules: d.pricing_rules.map((r) => (r.kind === 'flat' || r.kind === 'per_seat' ? r : { ...r, interval: '', amount: '', currency: '' })),
            facts: d.facts.filter((f) => f.supported !== ''),
            editorial: { best_for: d.best_for, pros: lines(d.pros), cons: lines(d.cons), faq: d.faq },
            reason: d.reason,
        }) as unknown as typeof d);
        form.post(`/admin/products/${product.id}/data`, {
            preserveScroll: 'errors',
            // The button is far below the fields: go to the first one that needs correcting.
            onError: () => requestAnimationFrame(() => document.querySelector<HTMLElement>('[aria-invalid="true"]')?.focus()),
        });
    };

    return (
        <AdminLayout>
            <Head title={`Prices and facts: ${product.name}`} />
            <div className="mb-6 flex flex-wrap items-center gap-3">
                <h1 className="text-2xl font-semibold tracking-tight">{product.name}: prices, facts and view</h1>
                <StatusBadge status={product.status} />
                <Link href={`/admin/products/${product.id}/edit`} className="ml-auto text-sm font-medium text-primary hover:underline">Edit other details</Link>
            </div>

            <div className="space-y-8">
                <form onSubmit={submit} noValidate className="space-y-8">
                    {form.hasErrors && (
                        <p role="alert" className="rounded-md border border-destructive p-3 text-sm font-medium text-destructive">
                            Not sent yet. Correct the marked fields and try again.
                        </p>
                    )}
                    <Section title="Prices" note="Copy prices exactly as the vendor publishes them. Leave a plan out if you cannot find a source for it.">
                        {form.data.pricing_rules.map((r, i) => {
                            const err = (f: string) => errors[`pricing_rules.${i}.${f}`];
                            const priced = r.kind === 'flat' || r.kind === 'per_seat';
                            return (
                                <fieldset key={i} className="rounded-lg border border-border p-4">
                                    <legend className="px-1 text-sm font-semibold">{r.plan || `Plan ${i + 1}`}</legend>
                                    <div className="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                                        <Field id={`plan-${i}`} label="Plan name" error={err('plan')}><Input value={r.plan} onChange={(e) => setPrice(i, { plan: e.target.value })} /></Field>
                                        <Field id={`kind-${i}`} label="Charged" error={err('kind')}>
                                            <NativeSelect value={r.kind} onChange={(e) => setPrice(i, { kind: e.target.value as PriceRow['kind'] })}>
                                                <option value="per_seat">Per person</option>
                                                <option value="flat">One price for the team</option>
                                                <option value="free">Free</option>
                                                <option value="custom">Custom price</option>
                                            </NativeSelect>
                                        </Field>
                                        {priced && (
                                            <>
                                                <Field id={`amount-${i}`} label="Price" error={err('amount')}><Input inputMode="decimal" value={r.amount} onChange={(e) => setPrice(i, { amount: e.target.value.trim() })} /></Field>
                                                <Field id={`currency-${i}`} label="Currency" error={err('currency')}>
                                                    <NativeSelect value={r.currency} onChange={(e) => setPrice(i, { currency: e.target.value })}>
                                                        {currencies.map((c) => <option key={c}>{c}</option>)}
                                                    </NativeSelect>
                                                </Field>
                                                <Field id={`interval-${i}`} label="Billing period" error={err('interval')}>
                                                    <NativeSelect value={r.interval} onChange={(e) => setPrice(i, { interval: e.target.value })}>
                                                        <option value="month">Month</option>
                                                        <option value="year">Year (price for the whole year)</option>
                                                    </NativeSelect>
                                                </Field>
                                            </>
                                        )}
                                        <Field id={`min-${i}`} label="Smallest team (optional)" error={err('min_seats')}><Input type="number" min={1} value={r.min_seats} onChange={(e) => setPrice(i, { min_seats: e.target.value })} /></Field>
                                        <Field id={`max-${i}`} label="Largest team (optional)" error={err('max_seats')}><Input type="number" min={1} value={r.max_seats} onChange={(e) => setPrice(i, { max_seats: e.target.value })} /></Field>
                                        <Field id={`source-${i}`} label="Source (web address)" error={err('source_url')} className="sm:col-span-2"><Input type="url" value={r.source_url} onChange={(e) => setPrice(i, { source_url: e.target.value })} /></Field>
                                        <Field id={`checked-${i}`} label="Date you checked it" error={err('checked_at')}><Input type="date" value={r.checked_at} onChange={(e) => setPrice(i, { checked_at: e.target.value })} /></Field>
                                    </div>
                                    <Button type="button" size="sm" variant="secondary" className="mt-4" onClick={() => form.setData('pricing_rules', form.data.pricing_rules.filter((_, n) => n !== i))}>
                                        Remove plan<span className="sr-only"> {r.plan || i + 1}</span>
                                    </Button>
                                </fieldset>
                            );
                        })}
                        <Button type="button" variant="secondary" disabled={form.data.pricing_rules.length >= 20} onClick={() => form.setData('pricing_rules', [...form.data.pricing_rules, blankPrice])}>
                            <Plus className="h-4 w-4" aria-hidden="true" /> Add plan
                        </Button>
                    </Section>

                    <Section title="Platforms and security" note="Leave an answer as “Not known” unless a source confirms it.">
                        {need_groups.flatMap((g) => g.needs).map(({ key, label }) => {
                            const f = form.data.facts.find((x) => x.key === key)!;
                            return (
                                <fieldset key={key} className="grid gap-3 border-b border-border pb-4 sm:grid-cols-2 lg:grid-cols-[14rem_1fr_1fr_10rem]">
                                    <legend className="sr-only">{label}</legend>
                                    <Field id={`fact-${key}`} label={label} error={factError(key, 'supported')}>
                                        <NativeSelect value={f.supported} onChange={(e) => setFact(key, { supported: e.target.value as FactRow['supported'] })}>
                                            <option value="">Not known</option>
                                            <option value="1">Yes</option>
                                            <option value="0">No</option>
                                        </NativeSelect>
                                    </Field>
                                    {f.supported !== '' && (
                                        <>
                                            <Field id={`fact-${key}-source`} label="Source (web address)" error={factError(key, 'source_url')}><Input type="url" value={f.source_url} onChange={(e) => setFact(key, { source_url: e.target.value })} /></Field>
                                            <Field id={`fact-${key}-note`} label="Note (optional)" error={factError(key, 'note')}><Input maxLength={160} value={f.note} onChange={(e) => setFact(key, { note: e.target.value })} /></Field>
                                            <Field id={`fact-${key}-checked`} label="Date checked" error={factError(key, 'checked_at')}><Input type="date" value={f.checked_at} onChange={(e) => setFact(key, { checked_at: e.target.value })} /></Field>
                                        </>
                                    )}
                                </fieldset>
                            );
                        })}
                    </Section>

                    <Section title="Editors' view" note="Shown to visitors as opinion, apart from the facts. Leave everything empty to show nothing.">
                        <Field id="best-for" label="Best for" error={editorialError('editorial.best_for')}><Input maxLength={300} value={form.data.best_for} onChange={(e) => form.setData('best_for', e.target.value)} /></Field>
                        <div className="grid gap-4 sm:grid-cols-2">
                            <Field id="pros" label="Pros, one per line" error={editorialError('editorial.pros')}><Textarea rows={5} value={form.data.pros} onChange={(e) => form.setData('pros', e.target.value)} /></Field>
                            <Field id="cons" label="Cons, one per line" error={editorialError('editorial.cons')}><Textarea rows={5} value={form.data.cons} onChange={(e) => form.setData('cons', e.target.value)} /></Field>
                        </div>
                        {form.data.faq.map((q, i) => (
                            <fieldset key={i} className="space-y-3 rounded-lg border border-border p-4">
                                <legend className="px-1 text-sm font-semibold">Question {i + 1}</legend>
                                <Field id={`q-${i}`} label="Question" error={errors[`editorial.faq.${i}.question`]}><Input maxLength={200} value={q.question} onChange={(e) => setQuestion(i, { question: e.target.value })} /></Field>
                                <Field id={`a-${i}`} label="Answer" error={errors[`editorial.faq.${i}.answer`]}><Textarea rows={3} value={q.answer} onChange={(e) => setQuestion(i, { answer: e.target.value })} /></Field>
                                <Button type="button" size="sm" variant="secondary" onClick={() => form.setData('faq', form.data.faq.filter((_, n) => n !== i))}>
                                    Remove question<span className="sr-only"> {i + 1}</span>
                                </Button>
                            </fieldset>
                        ))}
                        <Button type="button" variant="secondary" disabled={form.data.faq.length >= 12} onClick={() => form.setData('faq', [...form.data.faq, { question: '', answer: '' }])}>
                            <Plus className="h-4 w-4" aria-hidden="true" /> Add question
                        </Button>
                    </Section>

                    <Section title="Send for review">
                        <Field id="reason" label="What changed, and why (optional)" error={errors.reason}><Textarea rows={2} maxLength={500} value={form.data.reason} onChange={(e) => form.setData('reason', e.target.value)} /></Field>
                        <Button type="submit" disabled={form.processing}>{form.processing ? 'Sending…' : 'Send for review'}</Button>
                    </Section>
                </form>

                <Alternatives product={product} alternatives={alternatives} />

                <Section title="Links" note="Open each link and record what you saw. Nothing is checked automatically.">
                    {links.length === 0 && <p className="text-sm text-muted-foreground">This listing has no links.</p>}
                    <ul className="divide-y divide-border">
                        {links.map((l) => (
                            <li key={l.url} className="flex flex-wrap items-center gap-x-4 gap-y-2 py-3 text-sm">
                                <span className="min-w-0 flex-1">
                                    <a href={l.url} target="_blank" rel="noopener noreferrer nofollow" className="break-all text-primary underline">{l.url}<span className="sr-only"> (opens in a new tab)</span></a>
                                    <span className="block text-muted-foreground">
                                        {l.used_for}. {l.works === null ? 'Not checked yet.' : `${l.works ? 'Worked' : 'Broken'} on ${l.checked_at}.`}
                                    </span>
                                </span>
                                {([true, false] as const).map((works) => (
                                    <Button key={String(works)} type="button" size="sm" variant="secondary" onClick={() => router.post(`/admin/products/${product.id}/links`, { url: l.url, works }, { preserveScroll: true, preserveState: true })}>
                                        {works ? 'Works' : 'Broken'}<span className="sr-only">: {l.url}</span>
                                    </Button>
                                ))}
                            </li>
                        ))}
                    </ul>
                </Section>

                <Section title="History">
                    {history.length === 0 && <p className="text-sm text-muted-foreground">No changes have been proposed yet.</p>}
                    {history.map((c) => (
                        <details key={c.id} className="rounded-lg border border-border p-4">
                            <summary className="cursor-pointer text-sm font-medium">
                                {c.proposed_at}: {c.rows.length} {c.rows.length === 1 ? 'detail' : 'details'}, {c.status}
                            </summary>
                            <div className="mt-3 space-y-3">
                                <ChangeMeta change={c} />
                                <ChangeTable rows={c.rows} caption={`Change of ${c.proposed_at}`} />
                            </div>
                        </details>
                    ))}
                </Section>
            </div>
        </AdminLayout>
    );
}
