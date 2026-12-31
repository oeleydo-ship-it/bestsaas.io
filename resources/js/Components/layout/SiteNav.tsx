import { SHORTLIST_EVENT } from '@/Components/domain/BookmarkButton';
import { SearchBox } from '@/Components/domain/SearchBox';
import { Button } from '@/Components/ui/Button';
import { isHidden } from '@/lib/hiddenSections';
import { primaryNav, searchHref, submitHref } from '@/lib/nav';
import { cn } from '@/lib/utils';
import { PageProps } from '@/types';
import { Link, usePage } from '@inertiajs/react';
import { Bookmark, Menu, Search, X } from 'lucide-react';
import { useEffect, useRef, useState } from 'react';
import { Logo } from './Logo';
import { UserMenu } from './UserMenu';

const linkClass = 'rounded-md px-2.5 py-2 text-sm font-medium text-muted-foreground transition-colors hover:text-foreground';

/** The saved count from the server, kept in step with save buttons on the page until the next visit. */
function useShortlistCount(fromServer: number) {
    const [change, setChange] = useState(0);
    useEffect(() => setChange(0), [fromServer]);
    useEffect(() => {
        const listen = (e: Event) => setChange((c) => c + (e as CustomEvent<number>).detail);
        window.addEventListener(SHORTLIST_EVENT, listen);
        return () => window.removeEventListener(SHORTLIST_EVENT, listen);
    }, []);
    return Math.max(0, fromServer + change);
}

export function SiteNav() {
    const page = usePage().props as unknown as PageProps & { cms?: { nav_pages?: { label: string; href: string }[] } };
    const { auth, ziggy, hidden_sections } = page;
    const navItems = [...primaryNav, ...(page.cms?.nav_pages ?? []).filter((p) => !isHidden(p.href, hidden_sections) && !primaryNav.some((n) => n.href === p.href))];
    const user = auth?.user ?? null;
    const saved = useShortlistCount(page.shortlist_count ?? 0);
    const [open, setOpen] = useState(false);
    const toggle = useRef<HTMLButtonElement>(null);
    const path = typeof window === 'undefined' ? (ziggy?.location ? new URL(ziggy.location).pathname : '/') : window.location.pathname;
    const isActive = (href: string) => path === href || path.startsWith(`${href}/`);

    useEffect(() => {
        if (!open) return;
        const onKey = (e: KeyboardEvent) => {
            if (e.key !== 'Escape') return;
            setOpen(false);
            toggle.current?.focus();
        };
        document.addEventListener('keydown', onKey);
        return () => document.removeEventListener('keydown', onKey);
    }, [open]);

    return (
        <header className="sticky top-0 z-40 border-b border-border bg-surface">
            <div className="mx-auto flex h-16 w-full max-w-[1280px] items-center gap-3 px-4 sm:px-6 lg:px-8">
                <Logo />
                <nav aria-label="Primary" className="ml-4 hidden items-center gap-1 whitespace-nowrap lg:flex">
                    {navItems.map((item) => (
                        <Link
                            key={item.href}
                            href={item.href}
                            aria-current={isActive(item.href) ? 'page' : undefined}
                            className={cn(linkClass, isActive(item.href) && 'text-primary')}
                        >
                            {item.label}
                        </Link>
                    ))}
                </nav>

                <div className="ml-auto flex items-center gap-1 sm:gap-2">
                    {path !== '/' && <SearchBox variant="nav" label="Search software" placeholder="Search software" className="hidden w-52 xl:block" />}
                    <Button asChild variant="ghost" size="icon" className={path === '/' ? undefined : 'xl:hidden'}>
                        <Link href={searchHref} aria-label="Search">
                            <Search className="h-5 w-5" aria-hidden="true" />
                        </Link>
                    </Button>
                    <Button asChild variant="ghost" size="icon" className="relative">
                        <Link href="/shortlist" aria-label={`Shortlist, ${saved} saved`}>
                            <Bookmark className="h-5 w-5" aria-hidden="true" />
                            {saved > 0 && (
                                <span aria-hidden="true" className="absolute right-0 top-0 min-w-5 rounded-full bg-primary px-1 text-center text-xs font-semibold text-primary-foreground">
                                    {saved}
                                </span>
                            )}
                        </Link>
                    </Button>
                    <Button asChild className="hidden sm:inline-flex">
                        <Link href={submitHref}>Submit Software</Link>
                    </Button>
                    {user ? (
                        <UserMenu user={user} />
                    ) : (
                        <Link href={route('login')} className={cn(linkClass, 'hidden whitespace-nowrap lg:block')}>
                            Sign In
                        </Link>
                    )}
                    <Button
                        ref={toggle}
                        variant="ghost"
                        size="icon"
                        className="lg:hidden"
                        aria-label={open ? 'Close menu' : 'Open menu'}
                        aria-expanded={open}
                        aria-controls="mobile-menu"
                        onClick={() => setOpen((v) => !v)}
                    >
                        {open ? <X className="h-5 w-5" aria-hidden="true" /> : <Menu className="h-5 w-5" aria-hidden="true" />}
                    </Button>
                </div>
            </div>

            {open && (
                <nav id="mobile-menu" aria-label="Mobile" className="max-h-[calc(100dvh-4rem)] overflow-y-auto border-t border-border bg-surface px-4 py-3 lg:hidden">
                    <ul className="flex flex-col">
                        {navItems.map((item) => (
                            <li key={item.href}>
                                <Link
                                    href={item.href}
                                    aria-current={isActive(item.href) ? 'page' : undefined}
                                    className={cn(linkClass, 'block py-3 text-base', isActive(item.href) && 'text-primary')}
                                    onClick={() => setOpen(false)}
                                >
                                    {item.label}
                                </Link>
                            </li>
                        ))}
                    </ul>
                    <div className="mt-3 flex gap-2 border-t border-border pt-4">
                        <Button asChild className="flex-1">
                            <Link href={submitHref}>Submit Software</Link>
                        </Button>
                        {!user && (
                            <Button asChild variant="secondary" className="flex-1">
                                <Link href={route('login')}>Sign In</Link>
                            </Button>
                        )}
                    </div>
                </nav>
            )}
        </header>
    );
}
