<?php

namespace App\Domain\Content\Services;

use App\Domain\Admin\Services\Settings;
use App\Support\LegacySections;

/**
 * The public site footer: link columns, an optional blurb under the logo and the copyright line.
 * Stored as the public setting `footer_navigation` (edited in Admin → Footer); until saved, the defaults below
 * (the original hard-coded footer) are used. resources/js/lib/nav.ts footerGroups mirrors DEFAULT_COLUMNS.
 */
class FooterNavigation
{
    public const SETTING = 'footer_navigation';

    public const MAX_COLUMNS = 6;

    public const MAX_LINKS = 12;

    public const DEFAULT_COLUMNS = [
        ['title' => 'Discover', 'links' => [
            ['label' => 'All software', 'href' => '/software', 'new_tab' => false],
            ['label' => 'Software finder', 'href' => '/finder', 'new_tab' => false],
            ['label' => 'Categories', 'href' => '/categories', 'new_tab' => false],
            ['label' => 'Your shortlist', 'href' => '/shortlist', 'new_tab' => false],
        ]],
        ['title' => 'Compare', 'links' => [
            ['label' => 'Comparisons', 'href' => '/compare', 'new_tab' => false],
            ['label' => 'Alternatives', 'href' => '/alternatives', 'new_tab' => false],
            ['label' => 'Blog', 'href' => '/blog', 'new_tab' => false],
        ]],
        ['title' => 'Company', 'links' => [
            ['label' => 'About', 'href' => '/about', 'new_tab' => false],
            ['label' => 'Contact', 'href' => '/contact', 'new_tab' => false],
            ['label' => 'Submit Software', 'href' => '/submit', 'new_tab' => false],
        ]],
        ['title' => 'Legal', 'links' => [
            ['label' => 'Privacy Policy', 'href' => '/privacy', 'new_tab' => false],
            ['label' => 'Terms', 'href' => '/terms', 'new_tab' => false],
        ]],
    ];

    public function __construct(private readonly Settings $settings) {}

    public function isCustomised(): bool
    {
        return is_array($this->settings->get(self::SETTING));
    }

    /** @return array{columns: list<array{title: string, links: list<array{label: string, href: string, new_tab: bool}>}>, tagline: string, copyright: string} */
    public function current(): array
    {
        $stored = $this->settings->get(self::SETTING);

        $footer = is_array($stored) ? self::normalise($stored) : self::defaults();
        foreach ($footer['columns'] as &$column) {
            $column['links'] = array_values(array_filter($column['links'], fn (array $l) => ! LegacySections::hides($l['href'])));
        }

        return $footer;
    }

    /** @return list<string> column titles, for the CMS page form's "Footer column" picker */
    public function columnTitles(): array
    {
        return array_values(array_unique(array_map(fn (array $c) => $c['title'], $this->current()['columns'])));
    }

    public static function defaults(): array
    {
        return ['columns' => self::DEFAULT_COLUMNS, 'tagline' => '', 'copyright' => ''];
    }

    /**
     * A link target the footer may render: a site path ("/about", "/p/x#y") or an http(s) URL. Rejects
     * javascript:, data:, protocol-relative ("//evil.com") and anything else.
     */
    public static function isSafeHref(string $href): bool
    {
        if (preg_match('#^/(?!/)#', $href) === 1) {
            return ! str_contains($href, '\\');
        }

        if (preg_match('#^https?://#i', $href) !== 1) {
            return false;
        }

        $host = parse_url($href, PHP_URL_HOST);

        return is_string($host) && $host !== '';
    }

    /** Keeps only well-formed columns and links (stored data is trusted less than validated input). */
    public static function normalise(array $data): array
    {
        $columns = [];
        foreach (array_slice((array) ($data['columns'] ?? []), 0, self::MAX_COLUMNS) as $column) {
            if (! is_array($column)) {
                continue;
            }
            $title = trim((string) ($column['title'] ?? ''));
            if ($title === '') {
                continue;
            }
            $links = [];
            foreach (array_slice((array) ($column['links'] ?? []), 0, self::MAX_LINKS) as $link) {
                if (! is_array($link)) {
                    continue;
                }
                $label = trim((string) ($link['label'] ?? ''));
                $href = trim((string) ($link['href'] ?? ''));
                if ($label === '' || ! self::isSafeHref($href)) {
                    continue;
                }
                $links[] = ['label' => mb_substr($label, 0, 60), 'href' => mb_substr($href, 0, 500), 'new_tab' => (bool) ($link['new_tab'] ?? false)];
            }
            $columns[] = ['title' => mb_substr($title, 0, 40), 'links' => $links];
        }

        return [
            'columns' => $columns,
            'tagline' => mb_substr(trim((string) ($data['tagline'] ?? '')), 0, 300),
            'copyright' => mb_substr(trim((string) ($data['copyright'] ?? '')), 0, 200),
        ];
    }
}
