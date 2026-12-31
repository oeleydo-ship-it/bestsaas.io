import { FilterSidebar } from '@/Components/domain/FilterSidebar';
import { render, screen } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { beforeEach, describe, expect, it, vi } from 'vitest';

const get = vi.fn();
vi.mock('@inertiajs/react', () => ({ Link: (p: object) => <a {...p} />, router: { get: (...a: unknown[]) => get(...a) } }));

const options = { pricing: ['free', 'paid'], types: ['saas', 'ai_tool'], sorts: ['recent', 'popular'] };
const categories = [{ name: 'Writing', slug: 'writing' }];

beforeEach(() => get.mockReset());

describe('FilterSidebar', () => {
    it('renders labelled controls with the current filters selected', () => {
        render(<FilterSidebar action="/software" filters={{ q: 'mail', pricing: 'free' }} sort="popular" options={options} categories={categories} />);

        expect(screen.getByRole('search', { name: 'Filter products' })).toBeInTheDocument();
        expect(screen.getByLabelText('Search')).toHaveValue('mail');
        expect(screen.getByLabelText('Pricing')).toHaveValue('free');
        expect(screen.getByLabelText('Sort by')).toHaveValue('popular');
        expect(screen.getByRole('option', { name: 'Writing' })).toBeInTheDocument();
    });

    it('does not navigate on change (only on Apply)', async () => {
        render(<FilterSidebar action="/software" filters={{}} sort="recent" options={options} categories={categories} />);

        await userEvent.selectOptions(screen.getByLabelText('Pricing'), 'paid');
        expect(get).not.toHaveBeenCalled();

        await userEvent.click(screen.getByRole('button', { name: 'Apply' }));
        expect(get).toHaveBeenCalledWith('/software', { pricing: 'paid' }, expect.any(Object));
    });

    it('submits a free plan and features together', async () => {
        const withNeeds = { ...options, need_groups: [{ group: 'Security', needs: [{ key: 'sso', label: 'Single sign-on' }] }] };
        render(<FilterSidebar action="/software" filters={{}} sort="recent" options={withNeeds} />);

        await userEvent.click(screen.getByLabelText('Has a free plan'));
        await userEvent.click(screen.getByLabelText('Single sign-on'));
        await userEvent.click(screen.getByRole('button', { name: 'Apply' }));

        expect(get).toHaveBeenCalledWith('/software', { free: '1', needs: ['sso'] }, expect.any(Object));
    });

    it('omits empty values and the default sort from the query', async () => {
        render(<FilterSidebar action="/software" filters={{ tag: 'ai' }} sort="recent" options={options} />);

        await userEvent.click(screen.getByRole('button', { name: 'Apply' }));

        expect(get).toHaveBeenCalledWith('/software', { tag: 'ai' }, expect.any(Object));
    });

    it('hides the category select when categories are not provided and Clear resets', async () => {
        render(<FilterSidebar action="/categories/writing" filters={{ pricing: 'free' }} sort="recent" options={options} showSearch={false} />);

        expect(screen.queryByLabelText('Category')).not.toBeInTheDocument();
        expect(screen.queryByLabelText('Search')).not.toBeInTheDocument();

        await userEvent.click(screen.getByRole('button', { name: 'Clear' }));
        expect(get).toHaveBeenCalledWith('/categories/writing', {});
    });
});
