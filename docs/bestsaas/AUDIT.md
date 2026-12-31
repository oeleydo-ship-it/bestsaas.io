# BestSaaS: audit, reuse strategy and design

This is the starting audit and the design made from it. The core site, the data-quality queue, the SEO work and the
[cost estimator](COST-ESTIMATOR.md) are now built and tested. For how things work today, read [README.md](README.md).

## What exists

| Area | Finding |
|---|---|
| Stack | Laravel 13, PHP 8.3+, Inertia 2, React 18 + TypeScript, Tailwind 3, PostgreSQL 16. Keep it. |
| Structure | Domain folders in `app/Domain/*` (Catalog, Submission, Owner, Discovery, Search, Admin, Content, ...) with action classes, policies and audit logging |
| Roles | `super_admin`, `admin`, `moderator`, `product_owner`, `user`; enforced by `role:` middleware and policies |
| Search | Scout + Meilisearch, with a PostgreSQL `ILIKE` fallback on name and tagline |
| Payments | Stripe, behind a feature flag that is off by default |
| Tests | 137 PHP test files, plus Vitest and Playwright suites |

## Reuse, change, build, remove

**Reuse as is:** authentication, roles and policies, category and tag management, uploads, `SafeFetcher` (SSRF guard),
`HtmlSanitizer`, `UrlNormalizer`, the submission workflow and its statuses, product merging, audit logs, blog, redirects.

**Change**

| Existing part | Change |
|---|---|
| `ComparisonController` | Already sorts pairs and redirects reversed ones. Any pair is public, so add a curated `comparisons` record; pairs without a published one stay usable but `noindex` |
| `AlternativesFinder`, `product_alternatives` | Curated pins and ordering exist. Label automatic matches as such, add the reviewer's reason |
| Two alternatives URLs (`/products/{slug}/alternatives`, `/alternatives/{slug}`) | Keep `/alternatives/{slug}`; redirect the other |
| `ProductDirectoryQuery` | Add free plan, platform, team size and budget filters; search descriptions and features |
| `/products/*` | Move to `/software/*` with 301 redirects. `config/redirects.php` and `MergeProducts` hard-code `/products/` |
| `starting_price` (free text) | Kept as display text; `product_pricing_rules` holds structured prices with a source and a checked date |
| `ProductEditRequest` | Rows are created for owner edits of name and URL, but **no route, controller or screen reviews them**, so those edits are stuck. This becomes the base of the review queue |
| Owner edits of `pricing_model` and `description` | Published immediately today; pricing must go through review |
| Sitemap, robots, `PageFallback`, `SeoMeta` | Extend; see "Crawlability" |
| Design tokens (`resources/css/app.css`), header, footer, home, cards | New BestSaaS design system |

**Build:** guided finder, shortlist, sourced facts, curated comparisons, data-quality queue.

**Remove from the public product:** forum, launches, deals, votes, founder badges, uptime and SEO tools, social-proof
widgets, and the NewMicroSaaS wording in 29 files. Unlink and unroute first; delete code in a later, separate change so
that each removal stays reviewable.

## Database changes

All are additive; no existing column is dropped.

| Table | Purpose |
|---|---|
| `product_pricing_rules` | Sourced list prices per plan and billing period |
| `product_facts` | One row per product and fact key (platform, integration, other non-price facts): value, `source_url`, `checked_at`, `checked_by`. A missing row means "unknown" |
| `comparisons` | `product_a_id < product_b_id` (check constraint), unique pair, summary, status, `published_at`, `reviewed_by` |
| `product_alternatives` (extend) | `reason`, `reviewed_at` |
| `product_link_checks`, `product_duplicate_dismissals` | What a person saw when opening a link; pairs found to be different products. (Flags are worked out on request, so there is no `quality_flags` table) |
| `product_edit_requests` (extend) | `before`, `reason`; existing `status`, `reviewed_by`, `reviewed_at`, `review_notes` are reused |

Prices are stored in integer minor units with a currency.

## Core behaviour

**Finder** (`/finder`). Three steps: budget, team size, needs. Plain GET form, so it works without JavaScript and the
result can be shared. Each result says which needs it meets, which it does not, and which are *unknown*. Unknown never
counts as a match, and never hides a product: such products are listed separately. No score is shown as a rating.

**Compare.** Two to four products side by side. Every cell shows its value, source and checked date, or "Not known".

**Shortlist.** Signed-in visitors reuse the existing bookmarks. Guests get a session list of up to 20 products. Any two
to four can be sent to Compare.

**Unknown pricing** reads "Visit official website for pricing."

## Data-quality queue (after the core)

- **Stale or unsourced pricing:** a pricing rule without a source, or checked more than 90 days ago.
- **Possible duplicates:** same normalized host (`DuplicateDetector`), or same normalized name.
- **Broken links:** recorded by a reviewer or reported by a visitor. The application does not fetch pages to find them.
- A reviewer proposes a change, and sees old and new values with the source. A **different** person approves it;
  nobody approves their own proposal. Approval applies the change, the audit row and the flag resolution in one
  transaction, and is refused if the listing changed since the proposal. History lists every decision.
- Admins propose edits, moderators and admins decide them, and a super admin may approve their own; merging duplicates stays admin-only, as today. No emails and no scraping.

## Crawlability (after the core)

Already there: server-rendered headings and links when SSR is off, canonicals, `noindex` on filtered and later pages, a
chunked sitemap, redirects. To do:

- Index only published listings, categories with listings, published comparisons and alternatives pages with reviewed entries.
- Paginated pages currently canonicalise to page 1 *and* are `noindex`; give each page its own canonical so that deep
  listings stay reachable.
- `/discover` serves the same page as `/products` and is registered twice; redirect it.
- `AlternativesController::byTool` publishes structured data with a price of `0` and the currency USD when it cannot read
  the free-text price. Publish an offer only from a sourced pricing rule.
- Finder results, shortlist, search and uncurated comparisons: `noindex` and absent from the sitemap.
- Unknown, unapproved and suspended pages return 404. Admin, dashboard, owner and submission pages send
  `X-Robots-Tag: noindex`; robots.txt is not access control.
- A test crawls from `/` and checks that every sitemap URL is linked, returns 200, is indexable and has a unique title,
  description and canonical. Indexing itself is Google's decision and is not promised.

## Risks

1. **Real products in migrations.** Migrations and `ProductionSeeder` could load about 250 real companies with unsourced
   descriptions. The owner later asked for a popular catalogue in production, so an extended, reworded one now loads
   there (`LOAD_POPULAR_PRODUCTS`), without prices or a verified date. Local data is synthetic, on `.example` domains.
2. **Git remote.** `origin` still points to the NewMicroSaaS repository. A `git push` here would go to the original.
3. **Inherited secrets.** `.env` and `.env.testing` are still on disk (ignored by Git). The BestSaaS containers mask
   them, but running `php artisan` directly on Windows would read them.
4. **Old Compose file.** `docker-compose.yml` in the project root uses the original's container names. Do not run it here.
5. **Scope of the URL move.** `/products/` appears in routes, sitemap, canonicals, redirects and tests; move it in one change.
6. **Ownership proof tokens** contain `aidirectory`; renaming them would invalidate pending claims, which is acceptable
   only because BestSaaS starts with an empty database.

## Independent repository

This copy keeps its Git history and remote untouched. When you are ready, the safe route is:

1. Create an empty BestSaaS repository.
2. Clone this folder locally into a **new** folder, so this history stays as it is.
3. In the new folder only, point `origin` to the new repository and check it with `git remote -v`.
4. Decide whether to publish the full NewMicroSaaS history or start with one fresh commit. Scan the history for secrets first.
5. Push only after that.
