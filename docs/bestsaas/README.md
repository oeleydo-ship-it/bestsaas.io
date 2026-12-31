# BestSaaS

Helps businesses discover, compare and choose software. Laravel 13, Inertia, React and PostgreSQL.

- [Run it locally](LOCAL.md)
- [Put it online](DEPLOYMENT.md)
- [Cost estimator](COST-ESTIMATOR.md)
- [Starting audit and design](AUDIT.md)

## Public pages

| Address | Page | In search engines |
|---|---|---|
| `/software`, `/software?page=2` | Directory | Yes, every page |
| `/software?…` with a filter, sort or search | Filtered directory | No |
| `/software/{slug}` | Product | Yes |
| `/categories/{slug}` | Category | Yes, when it has products |
| `/alternatives/{slug}` | Alternatives | Yes, when editors or makers named some; not with automatic matches only |
| `/compare/{a}-vs-{b}` | Comparison | Yes, when an editor wrote and published it |
| `/finder` | Guided finder | The empty form only |
| `/shortlist`, `/search` | Shortlist, search | No |
| `/blog/{slug}` | Guides | Yes |

`tests/Feature/Seo/CrawlabilityTest.php` opens every address in the sitemap and checks its status, robots rule, canonical,
title and description. Whether Google lists a page is Google's decision.

## Facts, opinions and prices

- A price or fact is shown only with its source and the date it was checked. Without one, the page says it is not known.
- Editors' views are labelled as opinion. Paid placements are labelled "Sponsored".
- Nothing is collected automatically: people enter the data and record what they saw.

## Changing a listing

1. An admin opens Admin → Products → "Prices, facts and views" and sends changes for review. An owner's change to the
   name, address or pricing model waits here too. (An owner's tagline and description go live at once.)
2. A moderator or admin compares before and after in Admin → Data quality, then approves or rejects with a reason. Nobody
   can decide on their own proposal, except a super admin. If the listing changed in the meantime, approval is refused.
3. The decision stays in History and in the audit log.

"Needs attention" lists prices without a source or older than 90 days, facts older than 180 days, links a person marked
as broken, and possible duplicates (`config/quality.php`).

The older admin product form still saves directly, for name, address, description and other details.

## Inherited sections

Forum, launches, votes, deals, website tools and social-proof widgets are switched off (`config/legacy.php`): their
addresses return 404 and nothing links to them. The code is still there; remove it in a separate change.
