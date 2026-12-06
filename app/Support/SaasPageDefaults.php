<?php

namespace App\Support;

class SaasPageDefaults
{
    /**
     * Return all built-in SaaS website and legal page definitions keyed by slug.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function all(): array
    {
        return [
            'home' => [
                'slug' => 'home',
                'page_type' => 'core',
                'title' => 'Home',
                'eyebrow' => 'ICT Asset Management Platform',
                'hero_title' => 'Complete visibility over every device, license, and IT workflow.',
                'hero_subtitle' => 'Centralize hardware tracking, software seat governance, employee assignments, maintenance history, and multi-tenant billing in one fast, reliable platform.',
                'meta_title' => 'ICT Asset SaaS — Modern IT Asset & License Management',
                'meta_description' => 'Manage hardware assets, software licenses, employee assignments, and support workflows across isolated company workspaces.',
                'body' => null,
                'is_published' => true,
                'is_system' => true,
                'sort_order' => 1,
                'sections' => [
                    'primary_cta_text' => 'Start free trial',
                    'secondary_cta_text' => 'Explore features',
                    'trust_note' => '14-day free trial · Isolated tenant workspaces · No credit card required to explore',
                    'stats' => [
                        ['value' => '99.9%', 'label' => 'Platform uptime SLA'],
                        ['value' => '100%', 'label' => 'Tenant data isolation'],
                        ['value' => '12+', 'label' => 'Integrated ITAM modules'],
                        ['value' => '< 5 min', 'label' => 'Workspace provisioning'],
                    ],
                    'highlights_title' => 'Everything IT teams need in one clean workspace',
                    'highlights_subtitle' => 'Replace scattered spreadsheets with structured asset lifecycles, automated alerts, and audit-ready reporting.',
                    'highlights' => [
                        [
                            'icon' => 'bi-laptop',
                            'title' => 'Hardware Asset Lifecycle',
                            'description' => 'Track laptops, servers, monitors, and networking gear from procurement through deployment, repair, and retirement.',
                        ],
                        [
                            'icon' => 'bi-key',
                            'title' => 'Software License Compliance',
                            'description' => 'Monitor seat utilization, key allocations, renewal dates, and vendor compliance before renewals catch you off guard.',
                        ],
                        [
                            'icon' => 'bi-person-check',
                            'title' => 'Employee Assignments & Requests',
                            'description' => 'Issue equipment with digital handoff receipts, handle self-service employee requests, and audit every custody change.',
                        ],
                        [
                            'icon' => 'bi-upc-scan',
                            'title' => 'QR Labels & Instant Audits',
                            'description' => 'Generate printable QR asset tags and verify physical inventory in seconds with built-in barcode/QR scanning.',
                        ],
                        [
                            'icon' => 'bi-wrench-adjustable',
                            'title' => 'Maintenance & Stock Alerts',
                            'description' => 'Log preventive and corrective repairs, manage spare components and consumables, and receive low-stock notifications.',
                        ],
                        [
                            'icon' => 'bi-shield-check',
                            'title' => 'Workspace RBAC & Audit Logs',
                            'description' => 'Enforce granular role permissions across teams while recording a tamper-evident trail of every operational action.',
                        ],
                    ],
                    'workflow_title' => 'Launch your workspace in three straightforward steps',
                    'workflow_subtitle' => 'Purpose-built for growing IT departments, MSPs, and multi-branch organizations.',
                    'workflow_steps' => [
                        [
                            'step' => '01',
                            'title' => 'Provision your company workspace',
                            'description' => 'Select a plan, configure your organization profile, and invite IT administrators and technicians with role-based permissions.',
                        ],
                        [
                            'step' => '02',
                            'title' => 'Import inventory and generate QR tags',
                            'description' => 'Bulk-import assets, licenses, departments, and locations using built-in CSV templates and print standardized QR labels.',
                        ],
                        [
                            'step' => '03',
                            'title' => 'Automate assignments, renewals, and reports',
                            'description' => 'Fulfill employee hardware requests, track warranty expirations, and export audit-ready PDF or CSV reports anytime.',
                        ],
                    ],
                    'pricing_title' => 'Transparent plans that scale with your fleet',
                    'pricing_subtitle' => 'Start with a free workspace or upgrade seamlessly as your users and managed assets grow.',
                    'testimonials_title' => 'Trusted by IT operations and compliance teams',
                    'testimonials' => [
                        [
                            'quote' => 'We retired four disconnected spreadsheets in our first week. Every laptop handoff, repair ticket, and license renewal now lives in one place.',
                            'author' => 'Marcus Reid',
                            'role' => 'Head of IT Operations, Northwind Logistics',
                        ],
                        [
                            'quote' => 'The QR label printing and employee self-service request queue cut our onboarding turnaround time in half.',
                            'author' => 'Priya Nair',
                            'role' => 'Systems Administrator, Meridian Health',
                        ],
                        [
                            'quote' => 'Audit preparation used to take days of manual reconciliation. Now we export verified asset and assignment reports in two clicks.',
                            'author' => 'Elena Morales',
                            'role' => 'IT Governance Lead, FinCore Group',
                        ],
                    ],
                    'faq_title' => 'Frequently asked questions',
                    'faqs' => [
                        [
                            'question' => 'How is each company workspace isolated?',
                            'answer' => 'Every workspace operates within its own scoped tenant boundary for assets, employees, licenses, audit logs, and team permissions.',
                        ],
                        [
                            'question' => 'Can we start on a free or trial plan and upgrade later?',
                            'answer' => 'Yes. You can create a workspace immediately, evaluate the platform during the trial period, and switch plans or billing cycles from your Billing dashboard.',
                        ],
                        [
                            'question' => 'Does the platform support bulk imports and exports?',
                            'answer' => 'Yes. Download structured CSV templates to import hardware, licenses, and users, and export PDF or CSV reports across all major modules.',
                        ],
                        [
                            'question' => 'How do employees request equipment?',
                            'answer' => 'Employees sign in to their self-service portal to view assigned hardware and submit item requests that IT staff can approve and fulfill directly.',
                        ],
                    ],
                    'cta_title' => 'Ready to bring order to your IT inventory?',
                    'cta_subtitle' => 'Create an isolated workspace in minutes or talk to our team for a guided walkthrough.',
                    'cta_button_text' => 'Create your workspace',
                ],
            ],

            'about' => [
                'slug' => 'about',
                'page_type' => 'core',
                'title' => 'About Us',
                'eyebrow' => 'Our Story & Mission',
                'hero_title' => 'Built to give IT teams clarity, accountability, and speed.',
                'hero_subtitle' => 'We believe managing company hardware, software licenses, and employee equipment should feel effortless—not buried in fragile spreadsheets.',
                'meta_title' => 'About Us — ICT Asset SaaS',
                'meta_description' => 'Learn about our mission to modernize IT asset lifecycle management, workspace security, and operational accountability.',
                'body' => "## Why we built this platform\n\nModern organizations rely on hundreds or thousands of laptops, monitors, mobile devices, servers, and SaaS licenses distributed across offices and remote teams. Yet many IT teams are still forced to choose between overly complex enterprise suites and error-prone spreadsheets.\n\nWe created a focused, dependable ICT asset management platform that bridges that gap: structured enough for strict compliance audits, and fast enough for everyday IT support workflows.\n\n## Designed for real-world IT operations\n\n- End-to-end custody tracking from procurement to retirement\n- Clear separation between workspaces, departments, locations, and teams\n- Self-service employee requests paired with disciplined approval and fulfillment queues\n- Built-in maintenance logs, depreciation reporting, and license compliance checks\n\n## Our commitment to reliability\n\nEvery feature is engineered around data integrity, clean auditability, and predictable performance so your IT staff can focus on enabling people rather than chasing missing serial numbers.",
                'is_published' => true,
                'is_system' => true,
                'sort_order' => 2,
                'sections' => [
                    'stats' => [
                        ['value' => '12+', 'label' => 'Core ITAM modules'],
                        ['value' => '100%', 'label' => 'Audit trail coverage'],
                        ['value' => '24/7', 'label' => 'Self-service request portal'],
                        ['value' => 'RBAC', 'label' => 'Granular role permissions'],
                    ],
                    'values_title' => 'Principles that guide every release',
                    'values' => [
                        [
                            'icon' => 'bi-bullseye',
                            'title' => 'Operational Clarity',
                            'description' => 'Every screen highlights what matters right now: available stock, active assignments, expiring warranties, and pending requests.',
                        ],
                        [
                            'icon' => 'bi-lock',
                            'title' => 'Security & Isolation',
                            'description' => 'Multi-tenant isolation, role-based access control, and detailed audit logs protect sensitive asset and employee records.',
                        ],
                        [
                            'icon' => 'bi-lightning-charge',
                            'title' => 'Practical Automation',
                            'description' => 'Automated depreciation calculations, low-stock alerts, and QR label generation remove repetitive manual work.',
                        ],
                        [
                            'icon' => 'bi-people',
                            'title' => 'Human-Centered Support',
                            'description' => 'Both IT technicians and everyday employees get clean workflows that make equipment handoffs transparent.',
                        ],
                    ],
                    'milestones_title' => 'Platform evolution',
                    'milestones' => [
                        [
                            'year' => 'Foundation',
                            'title' => 'Core Asset & Assignment Engine',
                            'description' => 'Launched hardware inventory tracking, employee custody records, printable assignment receipts, and depreciation reporting.',
                        ],
                        [
                            'year' => 'Expansion',
                            'title' => 'Licenses, Accessories & Maintenance',
                            'description' => 'Added software seat compliance, key management, component installations, consumable stock movements, and repair histories.',
                        ],
                        [
                            'year' => 'Governance',
                            'title' => 'RBAC, Teams & Request Fulfillment',
                            'description' => 'Introduced fine-grained permissions, team structures, and multi-step employee item request approval workflows.',
                        ],
                        [
                            'year' => 'SaaS Scale',
                            'title' => 'Multi-Tenant Workspaces & Billing',
                            'description' => 'Enabled isolated company workspaces, subscription plans, automated invoicing, and centralized platform governance.',
                        ],
                    ],
                    'cta_title' => 'See how the platform fits your IT team',
                    'cta_subtitle' => 'Explore all modules or start a workspace trial to test your own inventory workflows.',
                    'cta_button_text' => 'Explore features',
                ],
            ],

            'features' => [
                'slug' => 'features',
                'page_type' => 'core',
                'title' => 'Features',
                'eyebrow' => 'Platform Capabilities',
                'hero_title' => 'Every module required to run disciplined IT asset operations.',
                'hero_subtitle' => 'From hardware lifecycle tracking and software seat governance to QR scanning, maintenance logs, and multi-tenant permissions.',
                'meta_title' => 'Features — ICT Asset SaaS',
                'meta_description' => 'Explore hardware asset tracking, software license compliance, employee assignments, consumables, QR scanning, and audit reporting.',
                'body' => null,
                'is_published' => true,
                'is_system' => true,
                'sort_order' => 3,
                'sections' => [
                    'modules' => [
                        [
                            'icon' => 'bi-pc-display',
                            'category' => 'Hardware',
                            'title' => 'Asset Lifecycle Management',
                            'description' => 'Maintain a complete record for every physical asset across departments and locations.',
                            'bullets' => [
                                'Custom asset codes, serial numbers, models, brands, and suppliers',
                                'Status lifecycle: available, assigned, maintenance, retired, disposed',
                                'Warranty tracking, purchase costs, and straight-line depreciation reports',
                                'Document attachments and physical audit verification logs',
                            ],
                        ],
                        [
                            'icon' => 'bi-award',
                            'category' => 'Software',
                            'title' => 'Software License Governance',
                            'description' => 'Prevent compliance surprises and eliminate unused software spend.',
                            'bullets' => [
                                'Per-user and per-device seat allocation with real-time availability',
                                'Multi-key management, expiry dates, and renewal reminders',
                                'Vendor contract details, billing cycles, and seat revocation history',
                                'Scheduled compliance audits and exportable license reports',
                            ],
                        ],
                        [
                            'icon' => 'bi-clipboard2-check',
                            'category' => 'Workflows',
                            'title' => 'Assignments & Self-Service Requests',
                            'description' => 'Standardize how employees request, receive, transfer, and return equipment.',
                            'bullets' => [
                                'Employee portal for viewing assigned devices and submitting item requests',
                                'Approval and fulfillment queues with real-time comment threads',
                                'Printable PDF assignment receipts and bulk assign/return actions',
                                'Department transfers and complete custody history per asset',
                            ],
                        ],
                        [
                            'icon' => 'bi-boxes',
                            'category' => 'Inventory',
                            'title' => 'Accessories, Components & Consumables',
                            'description' => 'Keep track of peripherals, internal upgrades, and everyday office supplies.',
                            'bullets' => [
                                'Unit-level or quantity-based accessory issuing and returns',
                                'Internal component tracking (RAM, SSDs, GPUs) installed in parent assets',
                                'Consumable stock-in, stock-out, and adjustment ledgers',
                                'Automated low-stock alerts before critical supplies run dry',
                            ],
                        ],
                        [
                            'icon' => 'bi-qr-code-scan',
                            'category' => 'Operations',
                            'title' => 'QR Tagging, Maintenance & Reporting',
                            'description' => 'Connect physical hardware labels directly to digital maintenance and financial records.',
                            'bullets' => [
                                'Single and bulk printable QR labels linked directly to asset records',
                                'Instant QR scan lookup for field checks and inventory audits',
                                'Preventive and corrective maintenance logs with vendor costs',
                                'CSV and PDF exports for assets, warranties, departments, and depreciation',
                            ],
                        ],
                        [
                            'icon' => 'bi-shield-lock',
                            'category' => 'Security',
                            'title' => 'Workspaces, RBAC & Audit Trails',
                            'description' => 'Give every team the exact level of access they need without compromising oversight.',
                            'bullets' => [
                                'Strict workspace isolation for multi-tenant SaaS operations',
                                'Customizable roles, granular module permissions, and team structures',
                                'Comprehensive audit logs capturing user actions, timestamps, and IPs',
                                'Custom fields and workspace-level SMTP and branding settings',
                            ],
                        ],
                    ],
                    'capabilities_title' => 'Built-in operational standards',
                    'capabilities_subtitle' => 'Every workspace includes essential productivity and governance tools out of the box.',
                    'capabilities' => [
                        'Bulk CSV import templates for rapid onboarding',
                        'Global search across assets, employees, licenses, and serials',
                        'Custom fields tailored to your organization schema',
                        'Dark and light interface modes for every user',
                        'Automated email notifications for requests and renewals',
                        'Printable PDF handoff receipts and executive reports',
                        'Location transfer tracking across branches and warehouses',
                        'Workspace quota enforcement aligned with active plan limits',
                    ],
                    'cta_title' => 'Ready to standardize your IT asset operations?',
                    'cta_subtitle' => 'Pick a plan that matches your team size and launch your workspace today.',
                    'cta_button_text' => 'View plans & pricing',
                ],
            ],

            'plans' => [
                'slug' => 'plans',
                'page_type' => 'core',
                'title' => 'Plans & Pricing',
                'eyebrow' => 'Simple, Predictable Pricing',
                'hero_title' => 'Choose a plan built for your organization size.',
                'hero_subtitle' => 'Every plan includes isolated tenant workspaces, role-based permissions, and exportable reports. Upgrade or switch cycles anytime.',
                'meta_title' => 'Plans & Pricing — ICT Asset SaaS',
                'meta_description' => 'Compare monthly and annual SaaS plans for IT asset management, user limits, asset quotas, and enterprise onboarding.',
                'body' => null,
                'is_published' => true,
                'is_system' => true,
                'sort_order' => 4,
                'sections' => [
                    'monthly_label' => 'Monthly billing',
                    'yearly_label' => 'Yearly billing',
                    'yearly_badge' => 'Save with annual',
                    'included_title' => 'Included in every plan',
                    'included_items' => [
                        'Isolated company workspace with dedicated data scope',
                        'Hardware, licenses, accessories, components & consumables',
                        'QR code label generation and scan lookup',
                        'Employee self-service asset portal and request workflows',
                        'Full audit trail and CSV / PDF reporting exports',
                        'Workspace custom fields and role-based access control',
                    ],
                    'enterprise_title' => 'Need custom quotas, multi-workspace onboarding, or procurement invoicing?',
                    'enterprise_description' => 'Our team supports custom user and asset limits, offline invoice settlement, and guided data migration for larger organizations.',
                    'enterprise_button_text' => 'Contact sales',
                    'faq_title' => 'Billing & plan questions',
                    'faqs' => [
                        [
                            'question' => 'Can I switch between monthly and yearly billing?',
                            'answer' => 'Yes. Workspace administrators can select monthly or yearly cycles directly from the Billing section inside their workspace.',
                        ],
                        [
                            'question' => 'What happens when my trial period ends?',
                            'answer' => 'Your data remains safe. Simply select a paid plan or continue on a free tier (if eligible) to keep managing your workspace without interruption.',
                        ],
                        [
                            'question' => 'Do you support offline or bank transfer invoices?',
                            'answer' => 'Yes. When enabled by the platform administrator, workspaces can generate invoices for offline settlement alongside online payment gateways.',
                        ],
                        [
                            'question' => 'Are user and asset limits enforced cleanly?',
                            'answer' => 'Yes. Quotas clearly display current usage inside your workspace and notify administrators before limits are reached.',
                        ],
                    ],
                ],
            ],

            'contact' => [
                'slug' => 'contact',
                'page_type' => 'core',
                'title' => 'Contact & Support',
                'eyebrow' => 'Support & Sales',
                'hero_title' => 'We are here to help your IT team succeed.',
                'hero_subtitle' => 'Reach out for technical assistance, plan guidance, billing questions, or security documentation. Every inquiry lands directly in our support inbox.',
                'meta_title' => 'Contact & Support — ICT Asset SaaS',
                'meta_description' => 'Contact our support and sales team for technical assistance, onboarding demos, billing inquiries, and security questions.',
                'body' => null,
                'is_published' => true,
                'is_system' => true,
                'sort_order' => 5,
                'sections' => [
                    'channels' => [
                        [
                            'icon' => 'bi-life-preserver',
                            'title' => 'Technical Support',
                            'description' => 'Workspace configuration, CSV imports, QR scanning, SMTP setup, or troubleshooting.',
                            'contact_value' => 'support@example.com',
                            'sla' => 'Response within 1 business day',
                        ],
                        [
                            'icon' => 'bi-briefcase',
                            'title' => 'Sales & Custom Plans',
                            'description' => 'Walkthrough demos, custom asset quotas, or multi-department rollout planning.',
                            'contact_value' => 'sales@example.com',
                            'sla' => 'Same-day consultation scheduling',
                        ],
                        [
                            'icon' => 'bi-receipt',
                            'title' => 'Billing & Compliance',
                            'description' => 'Invoices, subscription changes, tax receipts, and data processing questions.',
                            'contact_value' => 'billing@example.com',
                            'sla' => 'Dedicated account assistance',
                        ],
                    ],
                    'office_address' => '100 Enterprise Way, Suite 400',
                    'support_hours' => 'Monday – Friday, 08:00 – 18:00 UTC',
                    'phone' => '+1 (555) 019-4820',
                    'form_title' => 'Send us a message',
                    'form_subtitle' => 'Share a few details about your workspace or question and our team will follow up promptly.',
                    'success_message' => 'Thank you for contacting support. Your message has been logged and our team will respond shortly.',
                    'faq_title' => 'Common support topics',
                    'faqs' => [
                        [
                            'question' => 'How quickly will I hear back after submitting the form?',
                            'answer' => 'All inquiries are logged directly in our platform support queue and reviewed within one business day—faster for active paid workspaces.',
                        ],
                        [
                            'question' => 'Can you help us migrate assets from spreadsheets?',
                            'answer' => 'Yes. Share your current column layout or sample file requirements and we can advise on using the built-in CSV import templates.',
                        ],
                        [
                            'question' => 'Where can I review your privacy and refund terms?',
                            'answer' => 'All legal documents, including our Privacy Policy, Cookie Policy, Refund Policy, and Terms & Conditions, are available in our Policies center.',
                        ],
                    ],
                ],
            ],

            'privacy-policy' => [
                'slug' => 'privacy-policy',
                'page_type' => 'policy',
                'title' => 'Privacy Policy',
                'eyebrow' => 'Legal & Compliance',
                'hero_title' => 'Privacy Policy',
                'hero_subtitle' => 'How we collect, process, isolate, and safeguard information across your workspaces.',
                'meta_title' => 'Privacy Policy — ICT Asset SaaS',
                'meta_description' => 'Read how ICT Asset SaaS collects, uses, isolates, and protects organization and user data.',
                'is_published' => true,
                'is_system' => true,
                'sort_order' => 10,
                'sections' => [
                    'effective_date' => 'January 1, 2026',
                    'summary' => 'We collect only the account, workspace, and billing data required to operate the service securely. Customer asset inventories remain isolated inside each organization workspace.',
                    'contact_note' => 'For privacy requests or data protection inquiries, contact our team via the Contact & Support page.',
                ],
                'body' => "## Information We Collect\n\nWe collect information you provide directly when creating an account, provisioning a workspace, subscribing to a plan, or contacting support. This includes your name, business email address, company name, and workspace operational records entered by authorized users.\n\n## How We Use Information\n\n- Provide, maintain, and secure isolated ICT asset management workspaces\n- Authenticate users, enforce role-based permissions, and record audit trails\n- Process subscription billing, invoices, and payment confirmations\n- Deliver transactional notifications, renewal alerts, and support responses\n\n## Workspace Data Isolation\n\nEach organization workspace is logically scoped so that hardware assets, employee directories, software licenses, and audit logs are accessible only to authenticated members of that workspace and authorized platform maintenance personnel when support is requested.\n\n## Data Retention & Security\n\nWe retain workspace records for as long as your account remains active or as required to meet contractual and legal obligations. Passwords are hashed, sensitive credentials are encrypted at rest, and administrative access is strictly audited.\n\n## Your Privacy Rights\n\nDepending on your jurisdiction, you may request access to, correction of, export of, or deletion of personal information associated with your account. Workspace administrators can also export operational data directly from the reporting module.\n\n## Contact Us\n\nIf you have questions about this Privacy Policy or wish to exercise your data rights, please submit a request through our Support page or email our support address.",
            ],

            'cookie-policy' => [
                'slug' => 'cookie-policy',
                'page_type' => 'policy',
                'title' => 'Cookie Policy',
                'eyebrow' => 'Legal & Compliance',
                'hero_title' => 'Cookie Policy',
                'hero_subtitle' => 'Details on essential session cookies, security tokens, and interface preferences.',
                'meta_title' => 'Cookie Policy — ICT Asset SaaS',
                'meta_description' => 'Understand how essential cookies and browser storage are used to keep sessions secure and remember UI preferences.',
                'is_published' => true,
                'is_system' => true,
                'sort_order' => 11,
                'sections' => [
                    'effective_date' => 'January 1, 2026',
                    'summary' => 'We rely strictly on essential security, session, and user-preference cookies (such as light/dark theme and sidebar state) to operate the application safely.',
                    'contact_note' => 'Questions about browser cookies or session security can be sent through our Contact & Support page.',
                ],
                'body' => "## What Are Cookies\n\nCookies and local browser storage keys are small pieces of data stored by your browser when you visit or sign in to a web application. They allow the platform to maintain authenticated sessions and remember interface preferences.\n\n## Categories of Cookies We Use\n\n- **Strictly Necessary Session Cookies**: Maintain your authenticated login state and workspace context across page requests.\n- **Security & CSRF Tokens**: Protect forms and account actions against cross-site request forgery and automated abuse.\n- **Interface Preferences**: Remember light or dark theme preferences and navigation layout choices.\n\n## Managing Cookies\n\nYou can configure your browser to block or clear cookies at any time. Please note that disabling strictly necessary session or CSRF cookies will prevent signing in or submitting forms within the platform.\n\n## Updates to This Policy\n\nWe may update this Cookie Policy periodically to reflect operational or regulatory changes, with the updated effective date displayed at the top of this document.",
            ],

            'refund-policy' => [
                'slug' => 'refund-policy',
                'page_type' => 'policy',
                'title' => 'Refund & Cancellation Policy',
                'eyebrow' => 'Billing Policies',
                'hero_title' => 'Refund & Cancellation Policy',
                'hero_subtitle' => 'Clear guidelines for free trials, plan cancellations, upgrades, and invoice refunds.',
                'meta_title' => 'Refund & Cancellation Policy — ICT Asset SaaS',
                'meta_description' => 'Review our subscription cancellation, free trial, and refund eligibility terms.',
                'is_published' => true,
                'is_system' => true,
                'sort_order' => 12,
                'sections' => [
                    'effective_date' => 'January 1, 2026',
                    'summary' => 'Every workspace can evaluate the platform with a trial period before committing. Paid subscriptions can be canceled anytime to stop future renewals, and eligible billing disputes are reviewed promptly.',
                    'contact_note' => 'Need help with an invoice or subscription refund? Contact our billing support team via the Contact page.',
                ],
                'body' => "## Free Trials & Evaluation\n\nNew workspaces may start on an active trial period or free plan depending on the plan selected at registration. You will not be automatically charged during a free trial unless you explicitly initiate a paid subscription checkout.\n\n## Subscription Cancellation\n\nWorkspace administrators may cancel or change their subscription at any time prior to the next renewal date. Following cancellation, your workspace remains active through the end of the current paid billing period.\n\n## Refund Eligibility\n\n- **Duplicate or Erroneous Charges**: Any verified duplicate payment or technical billing error is refunded in full.\n- **Annual Plan Grace Period**: Newly initiated annual subscriptions may request a full refund within 14 days of initial payment if the workspace has not been extensively provisioned.\n- **Monthly Renewals**: Monthly subscription charges are generally non-refundable once the billing cycle has started, though exceptions may be granted for extended service outages.\n\n## How to Request a Refund\n\nTo request a billing review, contact our support team with your workspace name, invoice number, and reason for the request. Approved refunds are processed back to the original payment method within 5 to 10 business days.",
            ],

            'terms' => [
                'slug' => 'terms',
                'page_type' => 'legal',
                'title' => 'Terms & Conditions',
                'eyebrow' => 'Legal Agreement',
                'hero_title' => 'Terms & Conditions',
                'hero_subtitle' => 'The terms governing access to and use of our ICT asset management SaaS platform.',
                'meta_title' => 'Terms & Conditions — ICT Asset SaaS',
                'meta_description' => 'Read the Terms and Conditions governing accounts, workspaces, subscriptions, acceptable use, and service availability.',
                'is_published' => true,
                'is_system' => true,
                'sort_order' => 20,
                'sections' => [
                    'effective_date' => 'January 1, 2026',
                    'summary' => 'By registering a workspace or using the platform, you agree to maintain accurate account credentials, respect plan quotas and acceptable use rules, and retain full ownership of your organization data.',
                    'contact_note' => 'Questions regarding these Terms & Conditions can be directed to our legal and support contacts.',
                ],
                'body' => "## Acceptance of Terms\n\nBy accessing our website, registering a company workspace, or using the platform services, you agree to be bound by these Terms & Conditions on behalf of yourself and the organization you represent.\n\n## Accounts & Workspaces\n\n- You are responsible for safeguarding account passwords and managing user permissions inside your workspace.\n- Workspace owners and administrators must ensure that all invited personnel have authorization to access company asset records.\n- You must provide accurate billing and contact information when subscribing to paid plans.\n\n## Subscriptions & Billing\n\nPaid plans are billed in advance on a monthly or annual cycle according to the active pricing published at checkout. Failure to settle overdue invoices may result in workspace suspension until payment is completed.\n\n## Acceptable Use\n\nYou agree not to misuse the platform, attempt unauthorized access to other workspaces, bypass plan quotas, distribute malicious payloads, or interfere with service availability.\n\n## Data Ownership & Intellectual Property\n\nYour organization retains 100% ownership of all asset records, license keys, employee data, and uploaded documents stored in your workspace. We retain all rights, title, and interest in the platform software, design, and documentation.\n\n## Service Availability & Warranties\n\nWe strive to provide continuous, dependable service availability and timely maintenance updates. Except where prohibited by law, the service is provided on an \"as available\" basis without implied warranties.\n\n## Limitation of Liability\n\nTo the maximum extent permitted by applicable law, neither party shall be liable for indirect, incidental, or consequential damages, and aggregate liability relating to the service shall not exceed the fees paid by your workspace during the preceding twelve months.\n\n## Termination\n\nYou may terminate your use of the service at any time by canceling your subscription and exporting your workspace records. We may suspend or terminate access for material breach of these terms following reasonable notice where practicable.\n\n## Governing Law\n\nThese Terms & Conditions shall be governed by and construed in accordance with applicable commercial law in the operator's primary jurisdiction, without regard to conflict-of-law principles.",
            ],
        ];
    }

    /**
     * Get default definition for a single page slug.
     *
     * @return array<string, mixed>|null
     */
    public static function get(string $slug): ?array
    {
        return self::all()[$slug] ?? null;
    }

    /**
     * Get all built-in page slugs.
     *
     * @return array<int, string>
     */
    public static function slugs(): array
    {
        return array_keys(self::all());
    }
}
