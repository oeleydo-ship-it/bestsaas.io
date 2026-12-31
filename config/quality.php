<?php

/* When a sourced answer counts as out of date in the review queue (Admin → Data quality). */
return [
    // Same as STALE_AFTER_DAYS in resources/js/lib/costEstimate.ts, which warns visitors.
    'pricing_stale_after_days' => 90,
    'facts_stale_after_days' => 180,

    // Currencies an editor can enter. All have two decimals.
    'currencies' => ['USD', 'EUR', 'GBP', 'AUD', 'CAD', 'CHF', 'DKK', 'INR', 'NOK', 'NZD', 'PLN', 'SEK', 'SGD'],
];
