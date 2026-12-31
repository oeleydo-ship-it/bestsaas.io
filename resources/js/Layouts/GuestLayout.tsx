import { PropsWithChildren } from 'react';
import PublicLayout from './PublicLayout';

/** Sign-in and account pages: one card on the public layout. */
export default function Guest({ children }: PropsWithChildren) {
    return (
        <PublicLayout>
            <div className="mx-auto flex w-full max-w-md px-4 py-12 sm:py-16">
                <div className="w-full rounded-lg border border-border bg-surface px-6 py-6 text-foreground shadow-card">{children}</div>
            </div>
        </PublicLayout>
    );
}
