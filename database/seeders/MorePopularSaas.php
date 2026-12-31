<?php

namespace Database\Seeders;

/**
 * Popular SaaS products added for BestSaaS, in the row format of PopularSaasSeeder:
 * [name, url, tagline, description, pricing_model, categories, tags]. Written in our own words, without prices, ratings
 * or customer numbers: those need a source and go through Admin → Data quality.
 */
final class MorePopularSaas
{
    public const CATALOG = [
        'crm' => [
            ['Nutshell', 'https://www.nutshell.com', 'CRM and email marketing for B2B sales teams.', 'Nutshell combines contact and pipeline management with sales automation, reporting and email marketing for small and mid-sized B2B teams.', 'paid', ['CRM'], ['sales', 'smb']],
            ['Capsule', 'https://capsulecrm.com', 'Simple CRM for small businesses.', 'Capsule keeps contacts, sales opportunities, tasks and projects in one place, and connects to common email and accounting tools.', 'freemium', ['CRM'], ['sales', 'smb']],
        ],
        'project-management' => [
            ['Podio', 'https://www.podio.com', 'Customisable work management platform.', 'Podio lets teams build their own workspaces and apps to organise projects, clients and processes without code.', 'freemium', ['Project Management'], ['no-code', 'collaboration']],
            ['ProofHub', 'https://www.proofhub.com', 'Project management and team collaboration in one place.', 'ProofHub brings tasks, Gantt charts, discussions, file proofing and time tracking together for teams and agencies.', 'paid', ['Project Management'], ['collaboration', 'agencies']],
        ],
        'customer-support' => [
            ['Kayako', 'https://kayako.com', 'Help desk software for customer service teams.', 'Kayako brings customer conversations from email, chat and a help centre into one shared view for support agents.', 'paid', ['Customer Support'], ['helpdesk', 'live-chat']],
            ['HappyFox', 'https://www.happyfox.com', 'Help desk and ticketing software.', 'HappyFox turns requests from email, chat, phone and web forms into tickets, with automation, reports and a self-service knowledge base.', 'paid', ['Customer Support'], ['helpdesk', 'ticketing']],
        ],
        'automation' => [
            ['Workato', 'https://www.workato.com', 'Integration and automation platform for enterprises.', 'Workato connects business applications, data and APIs, and automates processes that span several departments.', 'contact', ['Automation'], ['enterprise', 'integrations']],
            ['Tray.ai', 'https://tray.ai', 'Integration and automation platform for business and IT teams.', 'Tray.ai offers a visual builder to connect applications, automate processes and build AI agents that work with company systems.', 'contact', ['Automation'], ['integrations', 'ai']],
        ],
        'hr' => [
            ['HiBob', 'https://www.hibob.com', 'HR platform for growing, multi-country companies.', 'HiBob covers employee records, onboarding, time off, performance and people analytics in one HR system called Bob.', 'contact', ['HR Software'], ['hr', 'people-analytics']],
            ['Paychex', 'https://www.paychex.com', 'Payroll, HR and benefits services for US businesses.', 'Paychex provides payroll processing, HR support, benefits administration and time tracking for businesses in the United States.', 'paid', ['HR Software'], ['payroll', 'benefits']],
            ['Lattice', 'https://lattice.com', 'Performance management and employee engagement.', 'Lattice helps companies run reviews, goals, one-to-ones and engagement surveys, with HR records in the same platform.', 'paid', ['HR Software'], ['performance', 'engagement']],
        ],
        'email-marketing' => [
            ['GetResponse', 'https://www.getresponse.com', 'Email marketing and automation platform.', 'GetResponse offers newsletters, marketing automation, landing pages and webinars for small businesses and creators.', 'freemium', ['Email Marketing', 'Marketing'], ['newsletter', 'automation']],
            ['AWeber', 'https://www.aweber.com', 'Email marketing for small businesses.', 'AWeber provides newsletters, automated campaigns, sign-up forms and landing pages for small businesses and independent creators.', 'paid', ['Email Marketing'], ['newsletter', 'smb']],
            ['Customer.io', 'https://customer.io', 'Automated messaging based on customer behaviour.', 'Customer.io sends email, push, SMS and in-app messages triggered by what people do in your product.', 'paid', ['Email Marketing', 'Marketing'], ['automation', 'messaging']],
        ],
        'social-media' => [
            ['SocialPilot', 'https://www.socialpilot.co', 'Social media scheduling for agencies and small teams.', 'SocialPilot schedules posts to several networks and adds approvals, client management and reports for agencies.', 'paid', ['Marketing'], ['social-media', 'agencies']],
            ['Agorapulse', 'https://www.agorapulse.com', 'Social media inbox, publishing and reporting.', 'Agorapulse combines a shared inbox for comments and messages with publishing, monitoring and reporting.', 'paid', ['Marketing'], ['social-media', 'inbox']],
            ['Metricool', 'https://metricool.com', 'Plan and analyse social media in one place.', 'Metricool schedules content and reports on social profiles, websites and advertising campaigns together.', 'freemium', ['Marketing'], ['social-media', 'analytics']],
            ['Sendible', 'https://www.sendible.com', 'Social media management for agencies.', 'Sendible helps agencies plan, approve, publish and report on content across the profiles of many clients.', 'paid', ['Marketing'], ['social-media', 'agencies']],
        ],
        'scheduling' => [
            ['Setmore', 'https://www.setmore.com', 'Online appointment booking for service businesses.', 'Setmore gives businesses a booking page with reminders, online payments and staff calendars.', 'freemium', ['Productivity'], ['scheduling', 'appointments']],
            ['SimplyBook.me', 'https://simplybook.me', 'Booking system for service businesses.', 'SimplyBook.me provides a booking website with reminders, payments, memberships and optional features for many kinds of services.', 'freemium', ['Productivity'], ['scheduling', 'appointments']],
            ['YouCanBookMe', 'https://youcanbook.me', 'Booking pages connected to your calendar.', 'YouCanBookMe lets people choose a free time in your calendar, with custom forms, reminders and follow-ups.', 'freemium', ['Productivity'], ['scheduling', 'meetings']],
        ],
        'time-tracking' => [
            ['Hubstaff', 'https://hubstaff.com', 'Time tracking and workforce management.', 'Hubstaff records working time and activity, and uses it for timesheets, invoices, payroll and project budgets.', 'paid', ['Productivity'], ['time-tracking', 'remote']],
            ['Time Doctor', 'https://www.timedoctor.com', 'Time tracking and workforce analytics.', 'Time Doctor tracks working time and shows how remote and office teams spend it across tasks and applications.', 'paid', ['Productivity'], ['time-tracking', 'remote']],
            ['Timely', 'https://www.timely.com', 'Automatic time tracking for teams.', 'Timely records work in the background and drafts timesheets that people review before sharing them.', 'paid', ['Productivity'], ['time-tracking', 'automation']],
            ['TimeCamp', 'https://www.timecamp.com', 'Time tracking for projects and billing.', 'TimeCamp tracks time by project and task, and turns it into timesheets, invoices and budget reports.', 'freemium', ['Productivity'], ['time-tracking', 'billing']],
        ],
        'e-signature' => [
            ['SignNow', 'https://www.signnow.com', 'Electronic signatures for businesses.', 'SignNow lets teams send documents for signature, reuse templates and add signing to their own applications through an API.', 'paid', ['Productivity'], ['e-signature', 'documents']],
            ['Signaturely', 'https://signaturely.com', 'Simple electronic signatures for small businesses.', 'Signaturely helps freelancers and small teams prepare, sign and store documents with reusable templates.', 'freemium', ['Productivity'], ['e-signature', 'smb']],
            ['DocuSeal', 'https://www.docuseal.com', 'Open-source document signing.', 'DocuSeal lets you create fillable forms and collect signatures, either hosted or on your own server.', 'freemium', ['Productivity'], ['e-signature', 'open-source']],
        ],
        'file-storage' => [
            ['Sync.com', 'https://www.sync.com', 'Encrypted cloud storage and file sharing.', 'Sync.com stores, shares and backs up files with end-to-end encryption for individuals and teams.', 'freemium', ['Productivity', 'Security'], ['storage', 'privacy']],
            ['pCloud', 'https://www.pcloud.com', 'Cloud storage for personal and business files.', 'pCloud stores and shares files across devices, with media playback and optional client-side encryption.', 'freemium', ['Productivity'], ['storage', 'backup']],
            ['Tresorit', 'https://tresorit.com', 'End-to-end encrypted file sharing for businesses.', 'Tresorit offers encrypted storage, file sharing and data rooms for organisations that handle confidential documents.', 'paid', ['Productivity', 'Security'], ['storage', 'encryption']],
            ['Egnyte', 'https://www.egnyte.com', 'Content collaboration and governance for businesses.', 'Egnyte combines file sharing with access controls and data governance across cloud and on-site storage.', 'paid', ['Productivity', 'Security'], ['storage', 'governance']],
        ],
        'video-hosting' => [
            ['Vidyard', 'https://www.vidyard.com', 'Video messaging and hosting for sales and marketing.', 'Vidyard helps teams record, host and share videos, and see who watched them.', 'freemium', ['Marketing', 'Communication'], ['video', 'sales']],
            ['Brightcove', 'https://www.brightcove.com', 'Video platform for media companies and enterprises.', 'Brightcove hosts, streams and measures video for broadcasters, publishers and large organisations.', 'contact', ['Marketing'], ['video', 'enterprise']],
            ['Dailymotion', 'https://www.dailymotion.com', 'Video sharing and hosting platform.', 'Dailymotion hosts and distributes videos for viewers and publishers, with a player that can be embedded in other sites.', 'freemium', ['Marketing'], ['video', 'publishing']],
            ['Mux', 'https://www.mux.com', 'Video infrastructure for developers.', 'Mux provides APIs to upload, stream and measure live and on-demand video inside your own product.', 'paid', ['Developer Tools'], ['video', 'api']],
        ],
        'expenses' => [
            ['Zoho Expense', 'https://www.zoho.com/expense/', 'Expense reporting and travel management.', 'Zoho Expense captures receipts, applies company policies and moves expense reports through approval and reimbursement.', 'freemium', ['Accounting'], ['expenses', 'travel']],
            ['SAP Concur', 'https://www.concur.com', 'Travel, expense and invoice management.', 'SAP Concur connects travel booking, expense reports and supplier invoices for medium-sized and large organisations.', 'contact', ['Accounting'], ['expenses', 'enterprise']],
            ['Navan', 'https://navan.com', 'Business travel and expense management.', 'Navan combines travel booking, company cards and expense reports in one application.', 'freemium', ['Accounting'], ['expenses', 'travel']],
            ['Spendesk', 'https://www.spendesk.com', 'Spend management for European companies.', 'Spendesk brings company cards, invoices, expense claims and approvals together for finance teams.', 'contact', ['Accounting'], ['expenses', 'cards']],
            ['Pleo', 'https://www.pleo.io', 'Company cards and expense tracking.', 'Pleo gives employees company cards with limits, and collects receipts and expense details as they spend.', 'freemium', ['Accounting'], ['expenses', 'cards']],
        ],
        'courses' => [
            ['LearnWorlds', 'https://www.learnworlds.com', 'Create and sell interactive online courses.', 'LearnWorlds includes a course builder, interactive video, assessments and a website for selling training.', 'paid', ['E-commerce'], ['courses', 'creators']],
            ['TalentLMS', 'https://www.talentlms.com', 'Learning management system for employee training.', 'TalentLMS helps companies build courses, assign training and follow progress for employees, partners and customers.', 'freemium', ['HR Software'], ['courses', 'lms']],
            ['Docebo', 'https://www.docebo.com', 'Learning platform for enterprises.', 'Docebo delivers training to employees, partners and customers, with automation and reporting for large organisations.', 'contact', ['HR Software'], ['courses', 'enterprise']],
            ['Skool', 'https://www.skool.com', 'Community and courses in one place.', 'Skool combines a discussion group, courses and an events calendar for creators and coaches.', 'paid', ['E-commerce'], ['courses', 'community']],
        ],
        'headless-cms' => [
            ['Prismic', 'https://prismic.io', 'Headless page builder for marketing websites.', 'Prismic lets developers define page sections that marketing teams combine into new pages.', 'freemium', ['Website Builders', 'Developer Tools'], ['cms', 'headless']],
            ['Directus', 'https://directus.io', 'Data platform and headless CMS for SQL databases.', 'Directus adds an API and an editing interface on top of a SQL database, hosted or on your own server.', 'freemium', ['Developer Tools'], ['cms', 'headless']],
            ['DatoCMS', 'https://www.datocms.com', 'Headless CMS with a GraphQL API.', 'DatoCMS stores structured content, images and video, and delivers them to websites and apps through an API.', 'freemium', ['Developer Tools'], ['cms', 'headless']],
            ['Hygraph', 'https://hygraph.com', 'GraphQL-based headless CMS.', 'Hygraph manages structured content and combines it with data from other systems in a single GraphQL API.', 'freemium', ['Developer Tools'], ['cms', 'graphql']],
        ],
        'product-feedback' => [
            ['Aha!', 'https://www.aha.io', 'Product roadmap and strategy software.', 'Aha! helps product teams set strategy, collect ideas, prioritise features and present roadmaps.', 'paid', ['Project Management'], ['product-management', 'roadmap']],
            ['airfocus', 'https://airfocus.com', 'Modular product management platform.', 'airfocus helps teams prioritise work, build roadmaps and link customer feedback to product decisions.', 'paid', ['Project Management'], ['product-management', 'prioritisation']],
            ['Featurebase', 'https://www.featurebase.app', 'Feedback, roadmap and changelog for product teams.', 'Featurebase collects feature requests, shows a public roadmap and announces updates to users.', 'freemium', ['Project Management', 'Customer Support'], ['feedback', 'roadmap']],
            ['Pendo', 'https://www.pendo.io', 'Product analytics and in-app guidance.', 'Pendo shows how people use an application and lets teams publish guides, surveys and announcements inside it.', 'freemium', ['Analytics'], ['product-analytics', 'onboarding']],
        ],
        'knowledge-base' => [
            ['Document360', 'https://document360.com', 'Knowledge base software for documentation.', 'Document360 helps teams write, organise and publish public or private documentation with versions and analytics.', 'contact', ['Customer Support'], ['documentation', 'wiki']],
            ['Helpjuice', 'https://helpjuice.com', 'Knowledge base for support and internal teams.', 'Helpjuice provides a searchable, customisable knowledge base with collaborative editing and usage reports.', 'paid', ['Customer Support'], ['documentation', 'support']],
            ['Tettra', 'https://tettra.com', 'Internal knowledge base for growing teams.', 'Tettra collects company knowledge, answers repeated questions and reminds owners to keep pages up to date.', 'paid', ['Productivity'], ['wiki', 'internal']],
            ['Outline', 'https://www.getoutline.com', 'Team knowledge base and wiki.', 'Outline is a fast, Markdown-friendly wiki with real-time editing, available hosted or on your own server.', 'paid', ['Productivity'], ['wiki', 'documentation']],
        ],
        'security' => [
            ['Keeper', 'https://www.keepersecurity.com', 'Password and secrets management.', 'Keeper stores passwords, passkeys and secrets in an encrypted vault, with controls for families, teams and enterprises.', 'paid', ['Security'], ['passwords', 'secrets']],
            ['RoboForm', 'https://www.roboform.com', 'Password manager and form filler.', 'RoboForm saves passwords, fills in web forms and syncs logins across devices.', 'freemium', ['Security'], ['passwords', 'forms']],
        ],
        'monitoring' => [
            ['Grafana Cloud', 'https://grafana.com/products/cloud/', 'Hosted dashboards, metrics, logs and traces.', 'Grafana Cloud is the managed version of the open-source Grafana tools for watching applications and infrastructure.', 'freemium', ['Developer Tools'], ['monitoring', 'dashboards']],
            ['Dynatrace', 'https://www.dynatrace.com', 'Observability and application security for enterprises.', 'Dynatrace maps applications and infrastructure automatically and helps find the cause of performance problems.', 'paid', ['Developer Tools', 'Security'], ['monitoring', 'enterprise']],
            ['Honeycomb', 'https://www.honeycomb.io', 'Observability for distributed systems.', 'Honeycomb lets engineers explore detailed events and traces to understand unusual behaviour in production.', 'freemium', ['Developer Tools'], ['monitoring', 'tracing']],
            ['PagerDuty', 'https://www.pagerduty.com', 'Incident management and on-call scheduling.', 'PagerDuty sends alerts from monitoring tools to the right person, and helps teams coordinate the response.', 'freemium', ['Developer Tools'], ['incidents', 'on-call']],
        ],
        'databases' => [
            ['CockroachDB', 'https://www.cockroachlabs.com', 'Distributed SQL database.', 'CockroachDB spreads data over several machines or regions, and speaks the PostgreSQL protocol.', 'freemium', ['Developer Tools', 'Cloud Hosting'], ['database', 'sql']],
            ['Redis Cloud', 'https://redis.io/cloud/', 'Managed Redis for caching and real-time data.', 'Redis Cloud runs Redis on the major cloud providers, with scaling and backups handled for you.', 'freemium', ['Developer Tools', 'Cloud Hosting'], ['database', 'cache']],
            ['Turso', 'https://turso.tech', 'Cloud database built on SQLite.', 'Turso hosts many small SQLite-compatible databases, which can also be copied close to users or devices.', 'freemium', ['Developer Tools'], ['database', 'sqlite']],
            ['Snowflake', 'https://www.snowflake.com', 'Cloud data platform.', 'Snowflake stores and analyses large amounts of company data, with computing and storage scaled separately.', 'paid', ['Analytics', 'Developer Tools'], ['data-warehouse', 'sql']],
        ],
        'ai-writing' => [
            ['Rytr', 'https://rytr.me', 'AI writing assistant for short content.', 'Rytr drafts emails, product descriptions, posts and other short texts in a choice of tones and languages.', 'freemium', ['AI Tools', 'Marketing'], ['ai', 'writing']],
            ['Wordtune', 'https://www.wordtune.com', 'AI tool for rewriting and improving text.', 'Wordtune suggests clearer, shorter or more formal ways to phrase a sentence while you write.', 'freemium', ['AI Tools', 'Productivity'], ['ai', 'writing']],
            ['Sudowrite', 'https://www.sudowrite.com', 'AI writing partner for fiction authors.', 'Sudowrite helps novelists brainstorm, describe scenes, expand drafts and get past writer’s block.', 'paid', ['AI Tools'], ['ai', 'fiction']],
        ],
        'ai-coding' => [
            ['Windsurf', 'https://windsurf.com', 'AI code editor.', 'Windsurf is a code editor with an AI agent that can understand a project and make changes across several files.', 'freemium', ['AI Tools', 'Developer Tools'], ['ai', 'coding']],
            ['Sourcegraph', 'https://sourcegraph.com', 'Code search and AI help for large codebases.', 'Sourcegraph helps engineering teams search, understand and change code across many repositories.', 'paid', ['Developer Tools'], ['code-search', 'enterprise']],
        ],
        'ai-meetings' => [
            ['Avoma', 'https://www.avoma.com', 'AI meeting assistant for customer-facing teams.', 'Avoma records, transcribes and summarises meetings, and gives sales teams insight into their conversations.', 'paid', ['AI Tools', 'Productivity'], ['ai', 'meetings']],
            ['Read AI', 'https://www.read.ai', 'AI summaries for meetings, email and messages.', 'Read AI joins calls to create transcripts, summaries and action items, and can search across them.', 'freemium', ['AI Tools', 'Productivity'], ['ai', 'meetings']],
            ['Gong', 'https://www.gong.io', 'Revenue intelligence for sales teams.', 'Gong analyses calls, emails and meetings to help sales teams coach staff, review deals and forecast.', 'contact', ['AI Tools', 'CRM'], ['sales', 'conversation-intelligence']],
        ],
        'seo' => [
            ['Mangools', 'https://mangools.com', 'Set of simple SEO tools.', 'Mangools bundles keyword research, search result analysis, rank tracking and backlink tools for smaller teams.', 'paid', ['Marketing'], ['seo', 'keywords']],
            ['Screaming Frog SEO Spider', 'https://www.screamingfrog.co.uk/seo-spider/', 'Website crawler for technical SEO audits.', 'Screaming Frog SEO Spider crawls a website from your computer to find broken links, missing titles and other technical issues.', 'freemium', ['Marketing'], ['seo', 'crawler']],
            ['Serpstat', 'https://serpstat.com', 'SEO platform for keywords, links and audits.', 'Serpstat covers keyword research, competitor analysis, rank tracking, backlinks and site audits.', 'paid', ['Marketing'], ['seo', 'keywords']],
        ],
        'payments' => [
            ['PayPal', 'https://www.paypal.com', 'Online payments for people and businesses.', 'PayPal lets customers pay online with a balance, bank account or card, and offers checkout and invoicing to businesses.', 'paid', ['E-commerce'], ['payments', 'checkout']],
            ['Square', 'https://squareup.com', 'Payments and point of sale for sellers.', 'Square provides card readers, point-of-sale software, online checkout and tools for running a small business.', 'freemium', ['E-commerce'], ['payments', 'pos']],
            ['Adyen', 'https://www.adyen.com', 'Payments platform for large businesses.', 'Adyen processes online, in-app and in-store payments through one system for international merchants.', 'paid', ['E-commerce'], ['payments', 'enterprise']],
            ['Mollie', 'https://www.mollie.com', 'Payments for European businesses.', 'Mollie lets European merchants accept cards and local payment methods online and in person.', 'paid', ['E-commerce'], ['payments', 'europe']],
            ['GoCardless', 'https://gocardless.com', 'Bank payments and direct debit collection.', 'GoCardless collects one-off and recurring payments straight from customers’ bank accounts.', 'paid', ['Invoicing', 'Accounting'], ['payments', 'direct-debit']],
            ['Braintree', 'https://www.braintreepayments.com', 'Payment gateway owned by PayPal.', 'Braintree lets websites and apps accept cards, PayPal and digital wallets through one integration.', 'paid', ['E-commerce'], ['payments', 'api']],
            ['Razorpay', 'https://razorpay.com', 'Payments and business banking in India.', 'Razorpay helps businesses in India accept online payments, send payouts and manage payroll.', 'paid', ['E-commerce', 'Accounting'], ['payments', 'india']],
            ['Wise Business', 'https://wise.com/business/', 'International accounts and transfers for businesses.', 'Wise Business lets companies hold several currencies, pay suppliers abroad and receive international payments.', 'paid', ['Accounting'], ['payments', 'international']],
        ],
        'recruiting' => [
            ['Lever', 'https://www.lever.co', 'Applicant tracking and candidate relationships.', 'Lever combines an applicant tracking system with tools to find, contact and stay in touch with candidates.', 'contact', ['HR Software'], ['recruiting', 'ats']],
            ['Workable', 'https://www.workable.com', 'Recruiting software for growing companies.', 'Workable posts jobs, finds candidates, schedules interviews and tracks applicants, with HR features added.', 'paid', ['HR Software'], ['recruiting', 'ats']],
            ['Ashby', 'https://www.ashbyhq.com', 'All-in-one recruiting platform.', 'Ashby brings applicant tracking, candidate contact, scheduling and recruiting analytics together.', 'paid', ['HR Software'], ['recruiting', 'analytics']],
            ['Teamtailor', 'https://www.teamtailor.com', 'Recruiting software with career pages.', 'Teamtailor helps companies build a careers site, publish jobs and manage applicants.', 'contact', ['HR Software'], ['recruiting', 'employer-branding']],
            ['SmartRecruiters', 'https://www.smartrecruiters.com', 'Hiring platform for large organisations.', 'SmartRecruiters manages job advertising, applicants, interviews and offers for companies that hire at scale.', 'contact', ['HR Software'], ['recruiting', 'enterprise']],
            ['Recruitee', 'https://recruitee.com', 'Collaborative hiring software.', 'Recruitee helps teams publish jobs, review candidates together and automate steps in the hiring process.', 'paid', ['HR Software'], ['recruiting', 'collaboration']],
            ['Breezy HR', 'https://breezy.hr', 'Visual recruiting software for small teams.', 'Breezy HR moves candidates through a drag-and-drop pipeline, with job posting, interviews and messages.', 'freemium', ['HR Software'], ['recruiting', 'smb']],
        ],
        'business-intelligence' => [
            ['Tableau', 'https://www.tableau.com', 'Data visualisation and business intelligence.', 'Tableau, part of Salesforce, turns data from many sources into interactive charts and dashboards.', 'paid', ['Analytics'], ['bi', 'dashboards']],
            ['Microsoft Power BI', 'https://www.microsoft.com/power-platform/products/power-bi', 'Business intelligence from Microsoft.', 'Power BI connects to business data, models it and shares interactive reports, closely tied to Microsoft 365.', 'freemium', ['Analytics'], ['bi', 'dashboards']],
            ['Looker', 'https://cloud.google.com/looker', 'Business intelligence platform from Google Cloud.', 'Looker defines company metrics in a shared model, so reports and embedded dashboards use the same figures.', 'contact', ['Analytics'], ['bi', 'enterprise']],
            ['Metabase', 'https://www.metabase.com', 'Open-source business intelligence.', 'Metabase lets people ask questions of a database and build dashboards without writing SQL, hosted or on your own server.', 'freemium', ['Analytics'], ['bi', 'open-source']],
            ['Domo', 'https://www.domo.com', 'Cloud platform for business data and dashboards.', 'Domo connects data sources, prepares the data and presents it in dashboards and apps for business users.', 'contact', ['Analytics'], ['bi', 'dashboards']],
            ['Qlik Sense', 'https://www.qlik.com/us/products/qlik-sense', 'Interactive analytics for business data.', 'Qlik Sense helps people explore linked data, build dashboards and share analysis across an organisation.', 'paid', ['Analytics'], ['bi', 'enterprise']],
            ['Databox', 'https://databox.com', 'Business dashboards and performance reports.', 'Databox collects figures from marketing, sales and finance tools into dashboards, goals and scheduled reports.', 'paid', ['Analytics', 'Marketing'], ['bi', 'kpi']],
            ['Geckoboard', 'https://www.geckoboard.com', 'Live dashboards for teams.', 'Geckoboard shows key figures from spreadsheets and business tools on simple dashboards for screens and browsers.', 'paid', ['Analytics'], ['dashboards', 'kpi']],
        ],
        'live-chat' => [
            ['Drift', 'https://www.drift.com', 'Chat and conversational marketing for B2B websites.', 'Drift, part of Salesloft, starts conversations with website visitors and passes promising ones to sales.', 'contact', ['Customer Support', 'Marketing'], ['live-chat', 'sales']],
            ['Tidio', 'https://www.tidio.com', 'Live chat and AI support for small businesses.', 'Tidio combines live chat, a shared inbox and an AI agent for small businesses and online shops.', 'freemium', ['Customer Support', 'E-commerce'], ['live-chat', 'ai']],
            ['Olark', 'https://www.olark.com', 'Live chat for websites.', 'Olark adds live chat to a website, with transcripts, reports and automated messages.', 'paid', ['Customer Support'], ['live-chat', 'smb']],
        ],
    ];

    /** Catalogue group => the category its products belong to first. */
    public const GROUP_CATEGORIES = [
        'social-media' => 'Social Media Management',
        'scheduling' => 'Appointment Scheduling',
        'time-tracking' => 'Time Tracking',
        'e-signature' => 'E-Signature',
        'file-storage' => 'Cloud Storage',
        'video-hosting' => 'Video Hosting',
        'expenses' => 'Expense Management',
        'courses' => 'Online Course Platforms',
        'headless-cms' => 'Content Management',
        'product-feedback' => 'Product Management',
        'knowledge-base' => 'Knowledge Base',
        'monitoring' => 'Monitoring',
        'databases' => 'Databases',
        'ai-writing' => 'AI Writing',
        'ai-coding' => 'AI Coding',
        'ai-meetings' => 'Meeting Assistants',
        'payments' => 'Payment Processing',
        'recruiting' => 'Recruiting',
        'business-intelligence' => 'Business Intelligence',
        'seo' => 'SEO',
    ];

    /** Products whose group covers more than one kind of tool. */
    public const PRODUCT_CATEGORIES = [
        '1Password' => 'Password Managers',
        'Bitwarden' => 'Password Managers',
        'LastPass' => 'Password Managers',
        'Dashlane' => 'Password Managers',
        'NordPass' => 'Password Managers',
        'Proton Pass' => 'Password Managers',
        'Keeper' => 'Password Managers',
        'RoboForm' => 'Password Managers',
        'Stripe' => 'Payment Processing',
        'Greenhouse' => 'Recruiting',
        'WordPress.com' => 'Content Management',
        'Ghost' => 'Content Management',
    ];
}
