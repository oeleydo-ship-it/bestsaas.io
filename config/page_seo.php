<?php

/*
| Title and description for public pages that have no `seo` prop of their own, by Inertia component. SeoMeta prints
| them in the server HTML; without an entry a page would carry the homepage's title and description.
| Keep the titles equal to each page's <Head title>, at 60 characters or fewer.
|
| `heading` is the page's fixed <h1>, printed in the HTML when the Node renderer is off (App\Support\Seo\PageFallback).
| Entries with only a heading get their title from the controller.
*/
return [
    'Auth/Login' => ['title' => 'Log in', 'description' => 'Log in to save software, write reviews and manage your listings.'],
    'Auth/Register' => ['title' => 'Register', 'description' => 'Create a free account to save your shortlist, write reviews and submit software.'],
    'Auth/ForgotPassword' => ['title' => 'Forgot Password', 'description' => 'Request a link to reset your password.'],
    'Blog/Index' => ['title' => 'Blog: Software Guides and Comparisons', 'description' => 'Guides and comparisons that help you choose business software.'],
    'Categories/Index' => ['title' => 'Business Software Categories', 'heading' => 'Software categories', 'description' => 'Browse business software by category, from CRM and project management to accounting, SEO and HR.'],
    'Collections/Index' => ['title' => 'Curated AI & SaaS Product Collections', 'heading' => 'Collections', 'description' => 'Curated lists of AI and SaaS products, put together by the community.'],
    'Compare/Index' => ['title' => 'Compare Software Side by Side', 'heading' => 'Compare software', 'description' => 'Put software products side by side: pricing, platforms, security and integrations, with the source of each answer.'],
    'Launches/Index' => ['title' => 'Product Launches This Week', 'heading' => 'Launches', 'description' => 'See the AI and SaaS products launching now and coming up next, and vote for your favourites.'],
    'Pricing' => ['title' => 'Pricing: plans for product makers', 'heading' => 'Grow your product with social proof', 'description' => 'Plans for product makers: live social proof popups, uptime monitoring, SEO audits and sponsored placements.'],
    'Home' => ['heading' => 'Find the Best Software for Your Business'],
    'Products/Index' => ['title' => 'Browse Business Software', 'heading' => 'Browse software', 'description' => 'Browse business software by category, price, platform and features, with sources for what we list.'],
    'Products/AlternativesIndex' => ['title' => 'Software Alternatives by Product', 'heading' => 'Software alternatives', 'description' => 'Find software you can use instead of a product you know, with the reason each one is listed.'],
    'Finder/Index' => ['heading' => 'Find software that fits'],
    'Shortlist/Index' => ['heading' => 'Your shortlist'],
    'Products/Deals' => ['title' => 'Deals & Perks — Micro-SaaS Discounts & Promo Codes', 'heading' => 'Deals & Perks', 'description' => 'Indie micro-SaaS promo codes, lifetime deals, and founder discounts from products in the directory.'],
    'Static/About' => ['title' => 'About BestSaaS: how we list software', 'heading' => 'About BestSaaS', 'description' => 'How BestSaaS lists, checks and compares software, and how we keep facts, opinions and paid placements apart.'],
    'Static/Contact' => ['title' => 'Contact us: questions and feedback', 'heading' => 'Contact Us', 'description' => 'Questions, corrections or feedback about a listing or the site? Send us a message.'],
    'Static/Privacy' => ['title' => 'Privacy Policy: how we use your data', 'heading' => 'Privacy Policy', 'description' => 'What personal data this site collects, why, and the choices you have.'],
    'Static/Terms' => ['title' => 'Terms of Service', 'heading' => 'Terms of Service', 'description' => 'The rules for using this site, submitting software and writing reviews.'],
    'Submit/Index' => ['title' => 'Submit your software', 'description' => 'Add your software to BestSaaS: paste its address, review the listing and send it in.'],
    'Tools/ContrastChecker' => ['title' => 'Free WCAG Color Contrast Checker', 'heading' => 'Color Contrast Checker', 'description' => 'Check the contrast ratio between text and background colours against WCAG AA and AAA, right in your browser.'],
    'Tools/Index' => ['title' => 'Free Website Tools for Makers', 'heading' => 'Free website tools', 'description' => 'Free tools for makers: uptime and SEO checks, a whole-site scan, a UTM campaign URL builder and a WCAG colour contrast checker.'],
    'Tools/SeoChecker' => ['title' => 'Free SEO Checker: audit any page', 'heading' => 'SEO Checker', 'description' => 'Free SEO checker: more than 30 checks on titles, headings, indexing, speed, structured data and social cards, with a score and fixes.'],
    'Tools/SiteScan' => ['heading' => 'Site Scan'],
    'Tools/UptimeChecker' => ['title' => 'Website Uptime Checker: is it down?', 'heading' => 'Uptime Checker', 'description' => 'Free uptime checker: see instantly if a website is up or down, with HTTP status code and response time.'],
    'Tools/UtmBuilder' => ['title' => 'Free UTM Builder: campaign URL generator', 'heading' => 'UTM Campaign URL Builder', 'description' => 'Build campaign URLs with UTM parameters in your browser. Keeps your existing query string and copies the link in one click.'],
    'Errors/NotFound' => ['title' => 'Page not found', 'heading' => 'Page not found', 'description' => 'This page does not exist or has moved.'],
];
