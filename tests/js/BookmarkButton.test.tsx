import { BookmarkButton, SHORTLIST_EVENT } from '@/Components/domain/BookmarkButton';
import { ToastProvider } from '@/Components/ui/Toast';
import { render, screen, waitFor } from '@testing-library/react';
import userEvent from '@testing-library/user-event';
import { ReactNode } from 'react';
import { describe, expect, it, vi } from 'vitest';

const wrap = (ui: ReactNode) => render(<ToastProvider>{ui}</ToastProvider>);
const button = () => screen.getByRole('button', { name: 'Save Acme to shortlist' });

function respond(status: number, body: unknown = {}) {
    return Promise.resolve({ ok: status >= 200 && status < 300, status, json: () => Promise.resolve(body) } as Response);
}

describe('BookmarkButton', () => {
    it('updates optimistically, then settles on the server state', async () => {
        let resolve!: (r: Response) => void;
        const fetchMock = vi.fn(() => new Promise<Response>((r) => (resolve = r)));
        const onChange = vi.fn();
        vi.stubGlobal('fetch', fetchMock);
        wrap(<BookmarkButton slug="acme" name="Acme" bookmarked={false} size="lg" onChange={onChange} />);

        await userEvent.click(button());
        expect(button()).toHaveAttribute('aria-pressed', 'true');
        expect(button()).toHaveTextContent('Saved');
        expect(fetchMock).toHaveBeenCalledWith('/software/acme/bookmark', expect.objectContaining({ method: 'POST' }));

        resolve(await respond(200, { bookmarked: true }));
        await waitFor(() => expect(onChange).toHaveBeenCalledWith(true));
        expect(button()).toHaveAttribute('aria-pressed', 'true');
    });

    it('sends DELETE to remove an existing bookmark', async () => {
        const fetchMock = vi.fn(() => respond(200, { bookmarked: false }));
        vi.stubGlobal('fetch', fetchMock);
        wrap(<BookmarkButton slug="acme" name="Acme" bookmarked />);

        await userEvent.click(button());

        await waitFor(() => expect(button()).toHaveAttribute('aria-pressed', 'false'));
        expect(fetchMock).toHaveBeenCalledWith('/software/acme/bookmark', expect.objectContaining({ method: 'DELETE' }));
    });

    it('rolls back and shows a toast when the request fails', async () => {
        vi.stubGlobal('fetch', vi.fn(() => respond(500)));
        wrap(<BookmarkButton slug="acme" name="Acme" bookmarked={false} />);

        await userEvent.click(button());

        await waitFor(() => expect(button()).toHaveAttribute('aria-pressed', 'false'));
        expect(await screen.findByText('Could not update your shortlist')).toBeInTheDocument();
    });

    it('explains a full guest list in the words the server sent', async () => {
        vi.stubGlobal('fetch', vi.fn(() => respond(422, { message: 'You can save 20 products without an account.' })));
        wrap(<BookmarkButton slug="acme" name="Acme" />);

        await userEvent.click(button());

        expect(await screen.findByText('You can save 20 products without an account.')).toBeInTheDocument();
        expect(button()).toHaveAttribute('aria-pressed', 'false');
    });

    it('announces changes so the header count can follow', async () => {
        const heard: number[] = [];
        const listen = (e: Event) => heard.push((e as CustomEvent<number>).detail);
        window.addEventListener(SHORTLIST_EVENT, listen);
        vi.stubGlobal('fetch', vi.fn(() => respond(200, { bookmarked: true })));
        wrap(<BookmarkButton slug="acme" name="Acme" />);

        await userEvent.click(button());

        await waitFor(() => expect(heard).toEqual([1]));
        window.removeEventListener(SHORTLIST_EVENT, listen);
    });
});
