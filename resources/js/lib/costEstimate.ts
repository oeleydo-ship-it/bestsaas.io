/**
 * Estimates what a team would pay from sourced list prices (table product_pricing_rules).
 * Nothing is inferred: a missing, custom or unsourced price is "unknown", a yearly price is never derived from a monthly
 * one (or the reverse), and currencies are never converted.
 */
export type BillingPeriod = 'month' | 'year';

export interface PricingRule {
    id: number;
    plan: string;
    kind: 'free' | 'flat' | 'per_seat' | 'custom';
    /** What amount_minor covers. Free and custom plans have none. */
    interval: BillingPeriod | null;
    /** In the currency's smallest unit; per seat for per_seat plans. */
    amount_minor: number | null;
    currency: string | null;
    /** Fewest seats billed. */
    min_seats: number | null;
    /** Largest team the plan allows; null when the source states no limit. */
    max_seats: number | null;
    source_url: string | null;
    /** YYYY-MM-DD */
    checked_at: string | null;
}

export interface EstimateInput {
    teamSize: number;
    billing: BillingPeriod;
}

export type UnknownReason = 'missing_price' | 'custom' | 'unsourced' | 'other_period';

export interface PlanEstimate {
    rule: PricingRule;
    status: 'known' | 'unknown' | 'too_small';
    reason: UnknownReason | null;
    /** Cost of one billing period. */
    periodMinor: number | null;
    /** Cost of 12 months. */
    yearMinor: number | null;
    currency: string | null;
    assumptions: string[];
    sourceUrl: string | null;
    checkedAt: string | null;
    stale: boolean;
}

export interface CostEstimate {
    /** Cheapest known plan that fits the team; null when there is none or the currencies differ. */
    lowest: PlanEstimate | null;
    plans: PlanEstimate[];
    /** True when at least one price is unknown, so a cheaper plan may exist. */
    incomplete: boolean;
}

export const MAX_TEAM_SIZE = 10_000;
export const STALE_AFTER_DAYS = 90;
const DAY_MS = 86_400_000;

/** Whole numbers from 1 to MAX_TEAM_SIZE; anything else is null. */
export function parseTeamSize(value: string): number | null {
    const text = value.trim();
    if (!/^\d{1,5}$/.test(text)) return null;
    const size = Number(text);
    return size >= 1 && size <= MAX_TEAM_SIZE ? size : null;
}

/** Whole days since the check; null when the date is missing, invalid or in the future. */
function daysSince(date: string | null, now: Date): number | null {
    const checked = date ? Date.parse(`${date}T00:00:00Z`) : NaN;
    if (Number.isNaN(checked)) return null;
    const days = Math.floor((now.getTime() - checked) / DAY_MS);
    return days >= 0 ? days : null;
}

export function estimateRule(rule: PricingRule, { teamSize, billing }: EstimateInput, now: Date = new Date()): PlanEstimate {
    const age = daysSince(rule.checked_at, now);
    const base = {
        rule,
        reason: null,
        periodMinor: null,
        yearMinor: null,
        currency: rule.currency,
        assumptions: [],
        sourceUrl: rule.source_url,
        checkedAt: rule.checked_at,
        stale: age !== null && age > STALE_AFTER_DAYS,
    };
    const unknown = (reason: UnknownReason): PlanEstimate => ({ ...base, status: 'unknown', reason });

    if (rule.source_url === null || age === null) return unknown('unsourced');
    if (rule.kind === 'custom') return unknown('custom');
    if (rule.max_seats !== null && teamSize > rule.max_seats) return { ...base, status: 'too_small' };

    const limit =
        rule.max_seats === null
            ? 'No team size limit is recorded for this plan.'
            : `The plan allows up to ${rule.max_seats} ${rule.max_seats === 1 ? 'person' : 'people'}.`;
    if (rule.kind === 'free') {
        return { ...base, status: 'known', periodMinor: 0, yearMinor: 0, assumptions: [limit] };
    }

    if (!rule.amount_minor || rule.interval === null || !/^[A-Z]{3}$/.test(rule.currency ?? '')) return unknown('missing_price');
    if (rule.interval !== billing) return unknown('other_period');

    const seats = rule.kind === 'per_seat' ? Math.max(teamSize, rule.min_seats ?? 1) : 1;
    const assumptions = [
        rule.kind === 'flat'
            ? 'One fixed price for the whole team.'
            : seats > teamSize
              ? `The plan bills a minimum of ${seats} seats.`
              : `${seats} paid ${seats === 1 ? 'seat' : 'seats'}, one per person.`,
        billing === 'month' ? '12 months is 12 monthly payments at this price.' : 'One payment covers 12 months.',
        limit,
    ];
    const periodMinor = rule.amount_minor * seats;

    return { ...base, status: 'known', periodMinor, yearMinor: billing === 'month' ? periodMinor * 12 : periodMinor, assumptions };
}

export function estimateCost(rules: PricingRule[], input: EstimateInput, now: Date = new Date()): CostEstimate {
    const all = rules.map((rule) => estimateRule(rule, input, now));
    // A plan priced for both periods is one plan: hide the row for the period that was not chosen.
    const plans = all.filter(
        (p) => p.reason !== 'other_period' || !all.some((o) => o !== p && o.rule.plan === p.rule.plan && o.reason !== 'other_period'),
    );
    const known = plans.filter((p) => p.status === 'known');
    // Free plans cost nothing in every currency, so they never stop a comparison.
    const currencies = new Set(known.filter((p) => p.periodMinor !== 0).map((p) => p.currency));
    const free = known.find((p) => p.periodMinor === 0);
    const lowest = free ?? (currencies.size === 1 ? known.reduce((a, b) => (b.yearMinor! < a.yearMinor! ? b : a)) : null);

    return { lowest, plans, incomplete: plans.length === 0 || plans.some((p) => p.status === 'unknown') };
}

/** 6000, "USD" => "USD 60.00". The code is always shown because "$" is ambiguous. */
export function formatCost(minor: number, currency: string | null): string {
    if (minor === 0 && currency === null) return '0';
    const format = new Intl.NumberFormat('en-US', { style: 'currency', currency: currency ?? 'USD', currencyDisplay: 'code' });
    return format.format(minor / 10 ** (format.resolvedOptions().maximumFractionDigits ?? 2)).replace(/\u00a0/g, ' ');
}
