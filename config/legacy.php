<?php

/*
| Sections inherited from the project BestSaaS started from: community forum, launches, votes, deals, website tools,
| social-proof widgets, founder badges and paid plans. They are not part of BestSaaS, so they are off: their addresses
| answer 404, and no menu, footer, sitemap or page links to them. The code stays until it is removed on purpose.
*/
return [
    'enabled' => (bool) env('LEGACY_SECTIONS', false),

    'paths' => [
        'forum', 'forum/*', 'admin/forum', 'admin/forum/*',
        'launches', 'launches/*', 'badges/*', 'launch-comments/*', 'owner/launches', 'owner/launches/*', 'admin/launches', 'admin/launches/*',
        'collections', 'collections/*', 'dashboard/collections/*',
        'deals', 'random', 'tools', 'tools/*',
        'software/*/vote', 'software/*/comments', 'software/*/changelogs', 'software/*/verify-backlink', 'product-comments/*', 'product-changelogs/*',
        'owner/updates', 'owner/updates/*', 'owner/uptime', 'owner/widgets', 'owner/social-proof', 'owner/seo',
        'owner/products/*/updates', 'owner/products/*/uptime', 'owner/products/*/social-proof', 'owner/products/*/seo-monitor', 'owner/products/*/seo-audit',
        'sp/*', 'widgets/*', 'badge/*',
        'pricing', 'newsletter/sponsor', 'dashboard/billing', 'dashboard/billing/*', 'owner/billing', 'owner/billing/*',
        'admin/billing/*', 'admin/payments', 'admin/sponsorship-inquiries', 'admin/sponsorship-inquiries/*',
    ],
];
