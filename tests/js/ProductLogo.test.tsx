import { ProductLogo } from '@/Components/domain/ProductLogo';
import { fireEvent, render } from '@testing-library/react';
import { expect, it } from 'vitest';

it('shows the first letter when the image cannot be loaded', () => {
    const { container } = render(<ProductLogo name="Olark" url="/brand-logos/olark.png" />);
    fireEvent.error(container.querySelector('img')!);

    expect(container.querySelector('img')).toBeNull();
    expect(container.textContent).toBe('O');
});
