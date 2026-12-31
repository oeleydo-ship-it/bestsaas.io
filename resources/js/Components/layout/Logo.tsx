import { Link, usePage } from '@inertiajs/react';

export const appName = import.meta.env.VITE_APP_NAME || 'BestSaaS';

export interface PublicBrandingSettings {
    app_name?: string;
    app_tagline?: string;
    app_description?: string;
    app_logo_url?: string | null;
    app_logo_height?: number;
}

export function useBranding(): { name: string; tagline: string; logoUrl: string | null; logoHeight: number } {
    let settings: PublicBrandingSettings | undefined;
    try {
        const page = usePage();
        settings = (page?.props as unknown as { settings?: PublicBrandingSettings })?.settings;
    } catch {
        settings = undefined;
    }

    const name = typeof settings?.app_name === 'string' && settings.app_name.trim() !== ''
        ? settings.app_name.trim()
        : appName;

    const tagline = typeof settings?.app_tagline === 'string' && settings.app_tagline.trim() !== ''
        ? settings.app_tagline.trim()
        : 'Discover Better Software.';

    const logoUrl = typeof settings?.app_logo_url === 'string' && settings.app_logo_url.trim() !== ''
        ? settings.app_logo_url.trim()
        : null;

    const rawHeight = Number(settings?.app_logo_height ?? 40);
    const logoHeight = Number.isFinite(rawHeight) ? Math.min(72, Math.max(24, rawHeight)) : 40;

    return { name, tagline, logoUrl, logoHeight };
}

export function Logo() {
    const { name, logoUrl, logoHeight } = useBranding();

    if (logoUrl) {
        return (
            <Link
                href="/"
                className="flex shrink-0 items-center rounded-md"
                aria-label={`${name} home`}
            >
                <img
                    src={logoUrl}
                    alt={name}
                    style={{ height: `${logoHeight}px`, width: 'auto' }}
                    className="max-w-[240px] object-contain"
                />
            </Link>
        );
    }

    return (
        <Link
            href="/"
            className="flex shrink-0 items-center gap-2 rounded-md text-lg font-bold tracking-tight text-foreground"
            aria-label={`${name} home`}
        >
            <svg viewBox="0 0 28 28" className="h-7 w-7 shrink-0" aria-hidden="true">
                <rect width="28" height="28" rx="7" className="fill-primary" />
                <path d="M8 14.5l4 4 8-9" fill="none" strokeWidth="3" strokeLinecap="round" strokeLinejoin="round" className="stroke-primary-foreground" />
            </svg>
            <span>{name}</span>
        </Link>
    );
}
