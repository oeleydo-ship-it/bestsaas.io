<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Creates editable CMS pages for /about, /privacy and /terms, pre-filled with the text the built-in pages showed,
 * so admins can edit them in Admin → Pages. A page that already exists for a slug (even a trashed one) is left alone.
 * show_in_footer is off: the footer links to these URLs already and is edited in Admin → Footer.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('pages')) {
            return;
        }

        $siteName = (string) config('app.name');
        try {
            $raw = DB::table('platform_settings')->where('key', 'app_name')->value('value');
            $decoded = is_string($raw) ? json_decode($raw, true) : null;
            if (is_string($decoded) && trim($decoded) !== '') {
                $siteName = trim($decoded);
            }
        } catch (\Throwable) {
            // Settings table missing: keep the default name.
        }

        $now = now();
        foreach ($this->pages($siteName) as $slug => [$title, $group, $description, $content]) {
            if (DB::table('pages')->where('slug', $slug)->exists()) {
                continue;
            }

            DB::table('pages')->insert([
                'title' => $title,
                'slug' => $slug,
                'excerpt' => null,
                'content' => $content,
                'status' => 'published',
                'published_at' => $now,
                'meta_title' => $title,
                'meta_description' => $description,
                'noindex' => false,
                'show_in_nav' => false,
                'show_in_footer' => false,
                'footer_group' => $group,
                'sort_order' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        try {
            \Illuminate\Support\Facades\Cache::forget('cms:footer_pages:v1');
            \Illuminate\Support\Facades\Cache::forget('cms:nav_pages:v1');
        } catch (\Throwable) {
        }
    }

    public function down(): void
    {
        // Pages may have been edited by admins since: never delete them on rollback.
    }

    /** @return array<string, array{0: string, 1: string, 2: string, 3: string}> */
    private function pages(string $site): array
    {
        return [
            'about' => [
                "About {$site}",
                'Company',
                "How {$site} lists software, where its facts come from, and how paid placements are labelled.",
                <<<MD
{$site} helps businesses discover, compare and choose software.

## Facts

A fact such as a price or a supported platform shows its source and the date it was checked. When we have not confirmed something, the page says it is not known.

## Opinions

Views from our editors and reviews from users are labelled as such and kept apart from facts.

## Paid placements

A paid placement always carries the label "Sponsored" and sits in its own section. It does not change search results or comparisons.

## Corrections

Vendors can claim their listing to suggest changes. Anyone can report a mistake through the [contact page](/contact).

[Browse software](/software) · [Submit software](/submit)
MD,
            ],
            'privacy' => [
                'Privacy Policy',
                'Legal',
                "How {$site} collects, uses and protects your information.",
                <<<'MD'
We collect only the information required to operate your account, verify product ownership, and prevent abuse. Your email address and account name are never shown publicly.

Product page views and outbound clicks are measured using daily-rotating cryptographic hashes — raw IP addresses and personal identifiers are never stored in analytics tables, and raw events are pruned automatically according to the platform retention policy.

You may set your profile to private at any time in Dashboard Settings, manage notification emails per category, or delete your account permanently (which anonymizes your published reviews and removes your profile, shortlist, and notifications).
MD,
            ],
            'terms' => [
                'Terms of Service',
                'Legal',
                "The rules for submitting and reviewing software on {$site}.",
                <<<MD
By submitting products or posting reviews on {$site}, you agree to provide accurate information and respect community guidelines.

Product owners may not review their own products, and nobody may post automated or coordinated reviews.

Moderators reserve the right to reject submissions, hide abusive reviews, and enforce listing accuracy. Sponsored placements are always clearly labeled and kept separate from other listings.
MD,
            ],
        ];
    }
};
