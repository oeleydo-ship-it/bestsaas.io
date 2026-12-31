export interface NavItem {
    label: string;
    href: string;
}

export const primaryNav: NavItem[] = [
    { label: 'Discover', href: '/software' },
    { label: 'Categories', href: '/categories' },
    { label: 'Alternatives', href: '/alternatives' },
    { label: 'Compare', href: '/compare' },
    { label: 'Blog', href: '/blog' },
];

export const searchHref = '/search';
export const submitHref = '/submit';

/** Mirrors FooterNavigation::DEFAULT_COLUMNS (PHP). */
export const footerGroups: { title: string; links: NavItem[] }[] = [
    {
        title: 'Discover',
        links: [
            { label: 'All software', href: '/software' },
            { label: 'Software finder', href: '/finder' },
            { label: 'Categories', href: '/categories' },
            { label: 'Your shortlist', href: '/shortlist' },
        ],
    },
    {
        title: 'Compare',
        links: [
            { label: 'Comparisons', href: '/compare' },
            { label: 'Alternatives', href: '/alternatives' },
            { label: 'Blog', href: '/blog' },
        ],
    },
    {
        title: 'Company',
        links: [
            { label: 'About', href: '/about' },
            { label: 'Contact', href: '/contact' },
            { label: 'Submit Software', href: '/submit' },
        ],
    },
    {
        title: 'Legal',
        links: [
            { label: 'Privacy Policy', href: '/privacy' },
            { label: 'Terms', href: '/terms' },
        ],
    },
];
