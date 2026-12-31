import { BillingPeriod, estimateCost, estimateRule, parseTeamSize, PricingRule } from '@/lib/costEstimate';
import { describe, expect, it } from 'vitest';
import shared from '../fixtures/monthly-cost.json';

const NOW = new Date('2026-12-31T12:00:00Z');

/** Synthetic rule: 12.00 USD per person per month, checked recently. */
function rule(over: Partial<PricingRule> = {}): PricingRule {
    return {
        id: 1,
        plan: 'Team',
        kind: 'per_seat',
        interval: 'month',
        amount_minor: 1200,
        currency: 'USD',
        min_seats: null,
        max_seats: null,
        source_url: 'https://novaflow.example/pricing',
        checked_at: '2026-12-01',
        ...over,
    };
}
const run = (r: PricingRule, teamSize = 5, billing: BillingPeriod = 'month') => estimateRule(r, { teamSize, billing }, NOW);

describe('known prices', () => {
    it('multiplies a per-seat price by the team size', () => {
        expect(run(rule())).toMatchObject({ status: 'known', periodMinor: 6000, yearMinor: 72000, currency: 'USD' });
    });

    it('charges a flat price once whatever the team size', () => {
        const flat = rule({ kind: 'flat', amount_minor: 4900 });
        expect(run(flat, 1)).toMatchObject({ status: 'known', periodMinor: 4900, yearMinor: 58800 });
        expect(run(flat, 80)).toMatchObject({ status: 'known', periodMinor: 4900, yearMinor: 58800 });
    });

    it('costs nothing on a sourced free plan', () => {
        const free = rule({ kind: 'free', amount_minor: null, currency: null, interval: null });
        expect(run(free)).toMatchObject({ status: 'known', periodMinor: 0, yearMinor: 0 });
        expect(run(free, 5, 'year')).toMatchObject({ status: 'known', periodMinor: 0 });
    });

    it('uses a yearly price as the yearly total', () => {
        expect(run(rule({ interval: 'year', amount_minor: 12000 }), 3, 'year')).toMatchObject({ status: 'known', periodMinor: 36000, yearMinor: 36000 });
    });

    it('bills the minimum number of seats and says so', () => {
        const result = run(rule({ min_seats: 3 }), 1);
        expect(result).toMatchObject({ status: 'known', periodMinor: 3600 });
        expect(result.assumptions.join(' ')).toContain('minimum of 3 seats');
    });

    it('keeps the source and last-checked date with the result', () => {
        expect(run(rule())).toMatchObject({ sourceUrl: 'https://novaflow.example/pricing', checkedAt: '2026-12-01', stale: false });
    });

    it('flags a price that was checked more than 90 days ago', () => {
        expect(run(rule({ checked_at: '2026-10-02' })).stale).toBe(false);
        expect(run(rule({ checked_at: '2026-10-01' })).stale).toBe(true);
    });
});

describe('prices that are never guessed', () => {
    it.each([
        ['missing amount', { amount_minor: null }, 'missing_price'],
        ['missing currency', { currency: null }, 'missing_price'],
        ['missing billing period', { interval: null }, 'missing_price'],
        ['zero amount on a paid plan', { amount_minor: 0 }, 'missing_price'],
        ['custom pricing', { kind: 'custom', amount_minor: null }, 'custom'],
        ['no source', { source_url: null }, 'unsourced'],
        ['no checked date', { checked_at: null }, 'unsourced'],
        ['checked date in the future', { checked_at: '2027-02-01' }, 'unsourced'],
        ['unsourced free plan', { kind: 'free', source_url: null }, 'unsourced'],
    ] as [string, Partial<PricingRule>, string][])('%s is unknown', (_name, over, reason) => {
        expect(run(rule(over))).toMatchObject({ status: 'unknown', reason, periodMinor: null, yearMinor: null });
    });

    it('does not derive a yearly price from a monthly one, or the reverse', () => {
        expect(run(rule(), 5, 'year')).toMatchObject({ status: 'unknown', reason: 'other_period' });
        expect(run(rule({ interval: 'year' }), 5, 'month')).toMatchObject({ status: 'unknown', reason: 'other_period' });
    });
});

describe('team limits', () => {
    it('reports a plan the team does not fit instead of pricing it', () => {
        const free = rule({ kind: 'free', max_seats: 5 });
        expect(run(free, 5).status).toBe('known');
        expect(run(free, 6)).toMatchObject({ status: 'too_small', periodMinor: null });
    });

    it('says when no team limit is recorded', () => {
        expect(run(rule()).assumptions.join(' ')).toContain('No team size limit is recorded');
    });
});

describe('estimateCost', () => {
    const input = { teamSize: 5, billing: 'month' as const };

    it('is unknown when a product has no pricing rules', () => {
        expect(estimateCost([], input, NOW)).toEqual({ lowest: null, plans: [], incomplete: true });
    });

    it('picks the lowest known plan that fits the team', () => {
        const result = estimateCost([rule({ id: 1 }), rule({ id: 2, plan: 'Flat', kind: 'flat', amount_minor: 4900 }), rule({ id: 3, plan: 'Free', kind: 'free', max_seats: 2 })], input, NOW);
        expect(result.lowest?.rule.id).toBe(2);
        expect(result.incomplete).toBe(false);
    });

    it('marks the result incomplete when another plan is unknown', () => {
        expect(estimateCost([rule(), rule({ id: 2, kind: 'custom' })], input, NOW).incomplete).toBe(true);
    });

    it('does not rank plans in different currencies against each other', () => {
        const result = estimateCost([rule(), rule({ id: 2, currency: 'EUR', amount_minor: 100 })], input, NOW);
        expect(result.lowest).toBe(null);
    });

    it('does not repeat a plan as unknown when the chosen period has its own price', () => {
        const result = estimateCost([rule(), rule({ id: 2, interval: 'year', amount_minor: 12000 })], input, NOW);
        expect(result.plans.map((p) => p.rule.id)).toEqual([1]);
        expect(result.incomplete).toBe(false);
    });
});

describe('parseTeamSize', () => {
    it('accepts whole numbers from 1 to 10,000 only', () => {
        expect(['1', ' 25 ', '10000'].map(parseTeamSize)).toEqual([1, 25, 10000]);
        expect(['', '0', '-3', '2.5', '1e3', 'ten', '10001'].map(parseTeamSize)).toEqual([null, null, null, null, null, null, null]);
    });
});

describe('cases shared with the finder (MonthlyCostTest.php)', () => {
    const cases = shared.cases as { name: string; team: number; rules: Partial<PricingRule>[]; expected: number | null; php_only?: boolean }[];
    it.each(cases.filter((c) => !c.php_only).map((c) => [c.name, c] as const))('%s', (_name, c) => {
        const rules = c.rules.map((over, i) => rule({ id: i + 1, ...over }));
        expect(estimateCost(rules, { teamSize: c.team, billing: 'month' }, NOW).lowest?.periodMinor ?? null).toBe(c.expected);
    });
});
