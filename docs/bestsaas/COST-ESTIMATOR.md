# Cost estimator

Visitors enter a team size and a billing period and see what each plan would cost. It appears in the Pricing tab of a
product page and below the comparison table. It is an estimate from published list prices, never a quote or a charge.

## Where things are

| Part | File |
|---|---|
| Calculation (the only copy of the rules) | `resources/js/lib/costEstimate.ts` |
| Interface, for one or several products | `resources/js/Components/domain/CostEstimator.tsx` |
| Stored prices | table `product_pricing_rules`, model `ProductPricingRule`, `Product::pricingRules()` |
| Tests | `tests/js/costEstimate.test.ts`, `tests/Feature/Catalog/PricingRulesTest.php` |

It runs in the browser, so changing the inputs creates no new URLs for crawlers and no extra page views. If the finder
filters by budget on the server, it must give the same answers as this file.

## Rules

- Free, flat and per-seat plans are calculated. A per-seat plan bills at least `min_seats`.
- A price is **unknown** when the amount, currency or billing period is missing, when pricing is custom, or when the
  source or the checked date is missing. `products.pricing_model = free` alone does not make a product free.
- A yearly price is never worked out from a monthly one, or the reverse.
- A team larger than `max_seats` sees "Does not fit". When no limit is recorded, the estimate says so.
- Currencies are never converted. Paid plans in different currencies are not ranked against each other.
- Prices checked more than 90 days ago are still shown, with a label.
- `products.starting_price` is free text and is never used in a calculation.
- Merging duplicates moves prices only when the kept product has none.

## Entering prices

Admin → Products → "Prices, facts and views". Every price needs a source and the date it was checked, and goes live only
after review in Admin → Data quality.
