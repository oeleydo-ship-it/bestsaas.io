/** True when an address is switched off (config/legacy.php, shared as `hidden_sections`). Same rule as LegacySections::hides (PHP). */
export function isHidden(href: string, patterns: string[] = []): boolean {
    if (!href.startsWith('/')) return false;
    const path = href.replace(/[?#].*$/, '').replace(/^\/+|\/+$/g, '');
    return patterns.some((p) => new RegExp(`^${p.split('*').map((s) => s.replace(/[.+?^${}()|[\]\\]/g, '\\$&')).join('.*')}$`).test(path));
}
