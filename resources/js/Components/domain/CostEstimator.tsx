import { Badge } from '@/Components/ui/Badge';
import { FieldError, Input, Label } from '@/Components/ui/Input';
import { BillingPeriod, estimateCost, EstimateInput, formatCost, MAX_TEAM_SIZE, parseTeamSize, PlanEstimate, PricingRule, STALE_AFTER_DAYS } from '@/lib/costEstimate';
import { formatDate } from '@/lib/format';
import { cn } from '@/lib/utils';
import { useId, useState } from 'react';

export interface EstimatedProduct {
    id: number;
    name: string;
    pricing_rules?: PricingRule[];
}

const PERIODS: { value: BillingPeriod; label: string }[] = [
    { value: 'month', label: 'Monthly' },
    { value: 'year', label: 'Yearly' },
];

const people = (n: number) => `${n.toLocaleString('en-US')} ${n === 1 ? 'person' : 'people'}`;
const amount = (plan: PlanEstimate, minor: number) => (minor === 0 ? 'Free' : formatCost(minor, plan.currency));

function unknownText(plan: PlanEstimate, billing: BillingPeriod): string {
    switch (plan.reason) {
        case 'custom':
            return 'Custom pricing. Ask the vendor.';
        case 'other_period':
            return `No sourced price for ${billing === 'month' ? 'monthly' : 'yearly'} billing.`;
        case 'unsourced':
            return 'No verified source for this price.';
        default:
            return 'The price is not published or not recorded.';
    }
}

function PlanRow({ plan, input }: { plan: PlanEstimate; input: EstimateInput }) {
    const known = plan.status === 'known';

    return (
        <li className="space-y-2 py-4 first:pt-0 last:pb-0">
            <div className="flex flex-wrap items-baseline justify-between gap-x-4 gap-y-1">
                <h4 className="min-w-0 break-words text-sm font-semibold">{plan.rule.plan}</h4>
                <p className="text-sm font-semibold tabular-nums">
                    {known ? (
                        <>
                            {amount(plan, plan.periodMinor!)}
                            {plan.periodMinor !== 0 && <span className="font-normal text-muted-foreground"> per {input.billing}</span>}
                        </>
                    ) : plan.status === 'too_small' ? (
                        'Does not fit'
                    ) : (
                        'Unknown'
                    )}
                </p>
            </div>
            {known ? (
                <>
                    {plan.periodMinor !== 0 && input.billing === 'month' && <p className="text-sm">{amount(plan, plan.yearMinor!)} over 12 months</p>}
                    <ul className="list-disc space-y-0.5 pl-4 text-sm text-muted-foreground">
                        {plan.assumptions.map((a) => (
                            <li key={a}>{a}</li>
                        ))}
                    </ul>
                </>
            ) : (
                <p className="text-sm text-muted-foreground">
                    {plan.status === 'too_small' ? `Allows up to ${people(plan.rule.max_seats!)}.` : unknownText(plan, input.billing)}
                </p>
            )}
            {(plan.sourceUrl || plan.checkedAt) && (
                <p className="flex flex-wrap items-center gap-x-3 gap-y-1 text-xs text-muted-foreground">
                    {plan.sourceUrl && (
                        <a
                            href={plan.sourceUrl}
                            target="_blank"
                            rel="nofollow noopener noreferrer"
                            className="inline-flex min-h-6 items-center text-foreground underline underline-offset-2"
                        >
                            Price source<span className="sr-only"> for {plan.rule.plan} (opens in a new tab)</span>
                        </a>
                    )}
                    {plan.checkedAt && <span>Last checked {formatDate(plan.checkedAt)}</span>}
                    {plan.stale && <Badge className="bg-warning/10 text-foreground">Over {STALE_AFTER_DAYS} days old</Badge>}
                </p>
            )}
        </li>
    );
}

/** Team cost from sourced list prices, for one product or side by side for several. */
export function CostEstimator({ products, className }: { products: EstimatedProduct[]; className?: string }) {
    const id = useId();
    const [team, setTeam] = useState('5');
    const [billing, setBilling] = useState<BillingPeriod>('month');

    const teamSize = parseTeamSize(team);
    const error = teamSize === null ? `Enter a whole number from 1 to ${MAX_TEAM_SIZE.toLocaleString('en-US')}.` : undefined;
    const input = teamSize === null ? null : { teamSize, billing };
    const results = input ? products.map((product) => ({ product, estimate: estimateCost(product.pricing_rules ?? [], input) })) : [];
    const currencies = new Set(results.flatMap(({ estimate: e }) => (e.lowest && e.lowest.periodMinor !== 0 ? [e.lowest.currency] : [])));

    const headline = ({ lowest, plans }: (typeof results)[number]['estimate']): string => {
        if (lowest) return lowest.periodMinor === 0 ? 'Free' : `${amount(lowest, lowest.periodMinor!)} per ${billing}`;
        if (plans.some((p) => p.status === 'known')) return 'See plans';
        return plans.length > 0 && plans.every((p) => p.status === 'too_small') ? 'No plan fits' : 'Unknown';
    };

    return (
        <section aria-labelledby={`${id}-title`} className={cn('rounded-lg border border-border bg-surface p-5', className)}>
            <h2 id={`${id}-title`} className="text-lg font-semibold tracking-tight">
                Estimate the cost for your team
            </h2>
            <p id={`${id}-note`} className="mt-1 max-w-prose text-sm text-muted-foreground">
                Worked out from published list prices. This is not a quote and nothing is charged. Taxes, discounts, add-ons and usage fees are not
                included.
            </p>

            <div className="mt-4 flex flex-wrap items-start gap-x-8 gap-y-4">
                <div className="w-full sm:w-40">
                    <Label htmlFor={`${id}-team`}>Team size</Label>
                    <Input
                        id={`${id}-team`}
                        inputMode="numeric"
                        autoComplete="off"
                        maxLength={6}
                        value={team}
                        onChange={(e) => setTeam(e.target.value)}
                        aria-invalid={error !== undefined}
                        aria-describedby={error ? `${id}-error` : `${id}-note`}
                        className="h-11"
                    />
                    <FieldError id={`${id}-error`} message={error} />
                </div>
                <fieldset>
                    <legend className="mb-1.5 text-sm font-medium">Billing period</legend>
                    <div className="flex gap-2">
                        {PERIODS.map((p) => (
                            <label
                                key={p.value}
                                className="flex h-11 cursor-pointer items-center gap-2 rounded-md border border-border px-4 text-sm has-[:checked]:border-primary has-[:checked]:bg-primary-soft"
                            >
                                <input
                                    type="radio"
                                    name={`${id}-billing`}
                                    value={p.value}
                                    checked={billing === p.value}
                                    onChange={() => setBilling(p.value)}
                                    className="text-primary focus:ring-ring"
                                />
                                {p.label}
                            </label>
                        ))}
                    </div>
                </fieldset>
            </div>

            <p role="status" className="sr-only">
                {input && `For ${people(input.teamSize)}: ${results.map((r) => `${r.product.name}, ${headline(r.estimate)}`).join('; ')}.`}
            </p>

            {input && (
                <div className={cn('mt-5 grid gap-4', products.length > 1 && 'md:grid-cols-2', products.length > 2 && 'xl:grid-cols-3')}>
                    {results.map(({ product, estimate }) => (
                        <div key={product.id} className="min-w-0 rounded-md border border-border p-4">
                            <h3 className="break-words text-sm font-medium text-muted-foreground">{product.name}</h3>
                            <p className="mt-1 text-xl font-semibold tabular-nums">{headline(estimate)}</p>
                            <p className="mt-1 text-sm text-muted-foreground">
                                {estimate.plans.length === 0
                                    ? 'We have no sourced pricing for this product. Visit official website for pricing.'
                                    : estimate.lowest
                                      ? `Lowest known price for ${people(input.teamSize)}: ${estimate.lowest.rule.plan}.${estimate.incomplete ? ' Some plans have no known price.' : ''} Plans may include different features.`
                                      : `No single lowest price can be given for ${people(input.teamSize)}.`}
                            </p>
                            {estimate.plans.length > 0 && (
                                <ul aria-label={`${product.name} plans`} className="mt-4 divide-y divide-border border-t border-border pt-4">
                                    {estimate.plans.map((plan) => (
                                        <PlanRow key={plan.rule.id} plan={plan} input={input} />
                                    ))}
                                </ul>
                            )}
                        </div>
                    ))}
                </div>
            )}
            {currencies.size > 1 && (
                <p className="mt-4 text-sm">These prices are in different currencies and are not converted, so the amounts cannot be compared directly.</p>
            )}
        </section>
    );
}
