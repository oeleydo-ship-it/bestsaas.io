<?php

/*
| What a visitor can ask for in the finder, and the rows of the comparison table. A product's answer is a sourced
| `product_facts` row with the same key; without a row the answer is "not known".
*/
return [
    'Platforms' => [
        'web' => 'Works in the browser',
        'ios' => 'iPhone and iPad app',
        'android' => 'Android app',
        'desktop' => 'Desktop app',
    ],
    'Getting started' => [
        'free_trial' => 'Free trial',
        'data_import' => 'Imports existing data',
        'data_export' => 'Exports your data',
    ],
    'Teams and security' => [
        'user_roles' => 'User roles and permissions',
        'sso' => 'Single sign-on (SSO)',
        'two_factor' => 'Two-factor sign-in',
    ],
    'Integrations' => [
        'api' => 'Public API',
        'webhooks' => 'Webhooks',
    ],
];
