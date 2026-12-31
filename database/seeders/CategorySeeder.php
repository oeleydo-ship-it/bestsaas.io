<?php

namespace Database\Seeders;

use App\Domain\Catalog\Models\Category;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * Reference data: runs in every environment. Idempotent.
 *
 * Creates missing categories and fills in descriptions, but never overwrites a description an admin has written:
 * an existing description is only replaced when it is empty or still one of the original one-line defaults.
 */
class CategorySeeder extends Seeder
{
    /** name => description, in homepage order */
    public const CATEGORIES = [
        'CRM' => 'Customer relationship management (CRM) software to track leads, contacts, deals and sales pipelines. Compare CRMs for startups, sales teams and enterprises by pricing, integrations and ease of use.',
        'Project Management' => 'Project and work management tools to plan, assign, track and ship work together. Compare kanban boards, Gantt charts, sprint planning and team collaboration software.',
        'AI Tools' => 'AI assistants, writing and image generators, chatbots and model platforms that automate everyday work. Compare large-language-model apps, AI copilots and generative tools by pricing and features.',
        'Marketing' => 'SEO, social media, advertising, landing page and campaign tools for growth and marketing teams. Discover software to attract visitors, run campaigns and measure what actually drives revenue.',
        'SEO' => 'Search engine optimisation tools for keyword research, rank tracking, site audits and content planning. Compare them by data coverage, reporting and price.',
        'Accounting' => 'Accounting, bookkeeping, expense management and financial planning software for freelancers, startups and growing businesses. Compare tools to keep your books clean and your cash flow visible.',
        'Customer Support' => 'Help desks, live chat, ticketing and knowledge base software for customer service teams. Compare support platforms that help you answer faster and keep customers happy.',
        'Productivity' => 'Notes, docs, task managers, calendars and focus apps that help individuals and teams get more done. Compare all-in-one workspaces and lightweight personal productivity tools side by side.',
        'Website Builders' => 'No-code and low-code website builders for landing pages, portfolios, blogs and business sites. Compare visual site builders by design flexibility, CMS, SEO features and hosting.',
        'Automation' => 'Workflow automation and integration platforms that connect your apps and remove repetitive work. Compare no-code automation builders, iPaaS tools and AI agents for business processes.',
        'Analytics' => 'Web, product and business analytics tools to understand users and make data-driven decisions. Compare privacy-friendly website analytics, product analytics and BI dashboards.',
        'HR Software' => 'Human resources, payroll, recruiting and employee management software for growing companies. Compare HR platforms for hiring, onboarding, time off and global payroll.',
        'Developer Tools' => 'APIs, SDKs, code hosting, CI/CD, testing and observability tools for engineering teams. Find the best software to build, ship and monitor code faster, from solo developers to large platform teams.',
        'Cloud Hosting' => 'Cloud servers, platform-as-a-service, serverless and deployment infrastructure for web apps and APIs. Compare hosting providers by performance, developer experience and price.',
        'E-commerce' => 'Online store builders, payment processing, checkout and fulfilment tools for selling products online. Compare e-commerce platforms for everything from a first shop to high-volume brands.',
        'Design' => 'Graphic design, UI/UX, whiteboarding and prototyping tools for designers and non-designers alike. Compare design software for interfaces, social graphics, presentations and brand assets.',
        'Invoicing' => 'Invoicing, billing and payments software to send professional invoices, accept online payments and get paid faster. Compare invoice generators, recurring billing and subscription management tools.',
        'Email Marketing' => 'Email marketing and newsletter platforms to build lists, design campaigns and automate sequences. Compare email service providers by deliverability, automation features and pricing.',
        'Communication' => 'Team chat, video conferencing and internal communication tools for remote and hybrid teams. Compare messaging and meeting software for everyday collaboration.',
        'Forms & Surveys' => 'Online form builders and survey tools to collect leads, feedback, registrations and payments. Compare form software by templates, logic, integrations and response limits.',
        'Security' => 'Password managers, identity and access management and security tools that protect teams and their data. Compare security software for single sign-on, secrets and endpoint protection.',
        'Social Media Management' => 'Social media management tools to plan, approve and publish posts, answer messages and report on results. Compare them by supported networks, team features and price.',
        'Appointment Scheduling' => 'Appointment scheduling software that lets clients book free times without back-and-forth emails. Compare booking pages, calendar sync, reminders and payments.',
        'Time Tracking' => 'Time tracking software for timesheets, client billing and project budgets. Compare timers, automatic tracking, reports and invoicing for freelancers and teams.',
        'E-Signature' => 'E-signature software to send, sign and store contracts online. Compare templates, audit trails, integrations and APIs for small businesses and larger teams.',
        'Cloud Storage' => 'Cloud storage and file sharing services to keep, sync and share documents. Compare encryption, storage limits, access controls and collaboration features.',
        'Video Hosting' => 'Video hosting and messaging tools for marketing, sales and product teams. Compare players, privacy settings, viewer analytics and developer APIs.',
        'Expense Management' => 'Expense management software for receipts, reimbursements, company cards and travel. Compare approval rules, accounting integrations and spending controls.',
        'Online Course Platforms' => 'Online course platforms and learning management systems to teach, train and sell courses. Compare course builders, assessments, communities and payments.',
        'Content Management' => 'Content management systems (CMS) for websites, blogs and apps. Compare traditional and headless CMS software by editing experience, APIs and hosting options.',
        'Product Management' => 'Product management software for roadmaps, feedback and prioritisation. Compare tools that help product teams decide what to build and share their plans.',
        'Knowledge Base' => 'Knowledge base software for help centres, internal wikis and documentation. Compare search, editing, permissions and publishing for support and company teams.',
        'Monitoring' => 'Monitoring and observability tools for websites, applications and infrastructure. Compare uptime checks, logs, traces, alerts and on-call features.',
        'Databases' => 'Managed databases and backend platforms for web and mobile apps. Compare SQL and NoSQL services by scaling, developer experience, regions and free plans.',
        'AI Writing' => 'AI writing tools to draft, rewrite, translate and check text. Compare assistants for marketing copy, everyday email, academic work and fiction.',
        'AI Coding' => 'AI coding tools, from code completion to app builders and agents. Compare editors and assistants by languages, code privacy, team controls and price.',
        'Meeting Assistants' => 'AI meeting assistants that record, transcribe and summarise calls. Compare supported meeting apps, languages, action items and CRM integrations.',
        'Payment Processing' => 'Payment processing software to accept cards, wallets and bank payments online or in person. Compare payment methods, countries, fees and developer tools.',
        'Recruiting' => 'Recruiting software and applicant tracking systems (ATS) to publish jobs, review candidates and plan interviews. Compare hiring tools for small and large teams.',
        'Business Intelligence' => 'Business intelligence (BI) software to connect data, build dashboards and share reports. Compare data sources, self-service analysis, embedding and hosting.',
        'Password Managers' => 'Password managers that store, fill in and share logins securely. Compare personal, family and business plans by encryption, passkeys and admin controls.',
    ];

    /** Names from App\Domain\Catalog\CategoryIcons. */
    private const ICONS = [
        'CRM' => 'users',
        'Project Management' => 'calendar',
        'AI Tools' => 'bot',
        'Marketing' => 'megaphone',
        'SEO' => 'line-chart',
        'Accounting' => 'banknote',
        'Customer Support' => 'headphones',
        'Productivity' => 'zap',
        'Website Builders' => 'globe',
        'Automation' => 'cpu',
        'Analytics' => 'bar-chart-3',
        'HR Software' => 'briefcase',
        'Developer Tools' => 'code',
        'Cloud Hosting' => 'database',
        'E-commerce' => 'shopping-cart',
        'Design' => 'palette',
        'Invoicing' => 'file-text',
        'Email Marketing' => 'mail',
        'Communication' => 'message-square',
        'Forms & Surveys' => 'pen-tool',
        'Security' => 'shield',
        'Social Media Management' => 'megaphone',
        'Appointment Scheduling' => 'calendar',
        'Time Tracking' => 'line-chart',
        'E-Signature' => 'pen-tool',
        'Cloud Storage' => 'folder',
        'Video Hosting' => 'video',
        'Expense Management' => 'banknote',
        'Online Course Platforms' => 'graduation-cap',
        'Content Management' => 'book-open',
        'Product Management' => 'briefcase',
        'Knowledge Base' => 'book-open',
        'Monitoring' => 'bar-chart-3',
        'Databases' => 'database',
        'AI Writing' => 'sparkles',
        'AI Coding' => 'terminal',
        'Meeting Assistants' => 'mic',
        'Payment Processing' => 'shopping-cart',
        'Recruiting' => 'users',
        'Business Intelligence' => 'bar-chart-3',
        'Password Managers' => 'shield',
    ];

    /** The original one-line defaults: still replaceable because no admin has edited them. */
    private const LEGACY_DEFAULTS = [
        'Assistants, generators and models for everyday work.',
        'APIs, SDKs, testing and tooling for engineering teams.',
        'Notes, tasks and focus tools.',
        'SEO, email, social and campaign tools.',
        'Accounting, invoicing and expense tools.',
        'Customer relationship and sales pipeline tools.',
        'Plan, track and ship work together.',
        'Servers, platforms and deployment infrastructure.',
        'Storefronts, payments and fulfilment.',
        'Graphics, UI and prototyping tools.',
        'Product, web and business analytics.',
        'Workflow and integration automation.',
        'Helpdesks, chat and knowledge bases.',
        'No-code and low-code site builders.',
    ];

    public function run(): void
    {
        $order = 0;
        foreach (self::CATEGORIES as $name => $description) {
            $order++;
            $category = Category::query()->where('slug', Str::slug($name))->first();

            if ($category === null) {
                Category::query()->create([
                    'slug' => Str::slug($name),
                    'name' => $name,
                    'description' => $description,
                    'icon' => self::ICONS[$name] ?? null,
                    'sort_order' => $order,
                ]);

                continue;
            }

            $current = trim((string) $category->description);
            if ($current === '' || in_array($current, self::LEGACY_DEFAULTS, true)) {
                $category->forceFill(['description' => $description])->save();
            }
        }
    }
}
