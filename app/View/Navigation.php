<?php

namespace App\View;

/** Sidebar definitions per portal. Items are hidden when the user lacks the permission — backend checks still apply. */
class Navigation
{
    public static function for(string $portal): array
    {
        return match ($portal) {
            'customer' => self::customer(),
            'reseller' => self::reseller(),
            'admin' => self::admin(),
        };
    }

    /**
     * Business (customer) login menu. Item format: [label, route, route params, admin permission, icon].
     * Ordered the way a business works: set up → collect reviews → see feedback → plan & billing → account.
     */
    private static function customer(): array
    {
        $menu = [
            'Home' => [
                ['Dashboard', 'dashboard', [], null, '🏠'],
            ],
            'Google reviews' => [
                ['Google Reviews', 'google.reviews.index', [], null, '⭐'],
                ['Unreplied Reviews', 'google.reviews.index', ['status' => 'unreplied'], null, '💭'],
                ['Google Profiles', 'google.locations.index', [], null, '📍'],
            ],
            'Set up' => [
                ['Business Profiles', 'profiles.index', [], null, '🏢'],
                ['QR Campaigns', 'campaigns.index', [], null, '📱'],
                ['Questions & Rating Flow', 'questionnaire.index', [], null, '❓'],
            ],
            'WhatsApp' => [
                ['WhatsApp Clients', 'whatsapp.clients', [], null, '📲'],
                ['WhatsApp Message Plans', 'whatsapp.plans', [], null, '🛒'],
                ['WhatsApp Message Usage', 'whatsapp.usage', [], null, '📈'],
            ],
            'Reviews & feedback' => [
                ['Feedback & Reviews', 'feedback.index', [], null, '💬'],
                ['Poor Ratings to Fix', 'feedback.index', ['rating' => 'poor'], null, '⚠️'],
                ['AI Review Drafts', 'feedback.drafts', [], null, '✍️'],
                ['Analytics', 'analytics', [], null, '📊'],
                ['AI Usage', 'ai-usage', [], null, '🤖'],
            ],
            'Plan & orders' => [
                ['My Subscriptions', 'subscriptions.index', [], null, '⭐'],
                ['Buy Additional QR', 'buy.qr', [], null, '➕'],
                ['Buy AI Credits', 'buy.ai', [], null, '⚡'],
                ['Order Acrylic Stand', 'stand.index', [], null, '🪧'],
                ['My Orders', 'orders.index', [], null, '📦'],
            ],
            'Billing' => [
                ['Invoices', 'billing.index', [], null, '🧾'],
                ['Payment History', 'billing.payments', [], null, '💳'],
                ['Billing Profiles (GST)', 'billing-profiles.index', [], null, '🏷️'],
            ],
            'Account' => [
                ['Profile & Password', 'settings', [], null, '👤'],
                ['Notifications', 'notifications', [], null, '🔔'],
                ['API Access', 'api-keys.index', [], null, '🔌'],
                ['Help & Support', 'support.index', [], null, '🛟'],
            ],
        ];
        // Admin → System Settings → Google reviews. The pages themselves keep working for anyone who has the link.
        if (! \App\Models\Setting::bool('google.customer_access')) {
            unset($menu['Google reviews']);
        }
        // Hidden from the Business Login side menu only. Pages, routes, data and the Admin menu are unchanged.
        foreach ($menu as $group => $items) {
            $menu[$group] = array_values(array_filter($items, fn ($item) => ! in_array($item[0], self::HIDDEN_FOR_BUSINESS, true)));
            if (! $menu[$group]) {
                unset($menu[$group]);
            }
        }

        return $menu;
    }

    /** Business side menu items that are hidden (not removed): their pages still work from links inside the app. */
    public const HIDDEN_FOR_BUSINESS = [
        'WhatsApp Message Usage', 'AI Review Drafts', 'Analytics', 'AI Usage', 'Buy Additional QR', 'API Access', 'QR Campaigns', 'Questions & Rating Flow',
    ];

    /**
     * Reseller portal menu (simplified 21 Dec 2026). Related pages are hubs with tabs (see resellerHubs()), like Admin.
     * Earnings shows only with commission switched on, Wallet only with wallet purchasing switched on (as before).
     * Item format: [label, route, route params, (unused), icon, hub key].
     */
    private static function reseller(): array
    {
        $r = current_reseller();
        $items = [
            'Overview' => [['Dashboard', 'reseller.dashboard'], ['Referral Link & QR', 'reseller.referral']],
            'Customers' => array_values(array_filter([self::hubItem('customers', 'reseller'), self::hubItem('subscriptions', 'reseller'), ['WhatsApp Packages', 'reseller.whatsapp.index']])),
            'Sales' => array_values(array_filter([['Buy Acrylic Stand', 'reseller.stand.index'], self::hubItem('sales', 'reseller'), ['My Prices & Discounts', 'reseller.pricing']])),
        ];
        if ($r?->commission_enabled) {
            $items['Earnings'] = array_values(array_filter([['Commissions', 'reseller.commissions'], self::hubItem('payouts', 'reseller')]));
        }
        if ($r?->wallet_enabled) {
            $items['Wallet'] = [['Wallet', 'reseller.wallet']];
        }
        $items['Help & Documents'] = [['Marketing Materials', 'reseller.marketing'], ['Invoices & Statements', 'reseller.documents'], ['Support Tickets', 'reseller.support.index']];
        $items['Account'] = [['Notifications', 'reseller.notifications'], ['Profile', 'reseller.profile']];

        return $items;
    }

    /** Reseller portal hubs. Tab "permission" = a feature the reseller must have switched on: commission | wallet | null. */
    public static function resellerHubs(): array
    {
        return [
            'customers' => [
                'title' => 'My Customers', 'icon' => '👥',
                'intro' => 'Businesses you brought in. Add a customer, share their login, then open them to set up the profile, questions and QR, and to pay for their plan.',
                'tabs' => [
                    ['All Customers', 'reseller.customers.index', [], null, 'Every customer assigned to you. Open one to set it up, pay for its plan or see its reviews.', ['reseller.customers.index', 'reseller.customers.show']],
                    ['Add Customer', 'reseller.customers.create', [], null, 'Creates the customer\'s login. Their login details are shown once and emailed to them.', ['reseller.customers.create']],
                    ['Logins Not Used Yet', 'reseller.customers.invitations', [], null, 'Customers who have not set their own password yet. Resend their login from here.', ['reseller.customers.invitations']],
                ],
            ],
            'subscriptions' => [
                'title' => 'Subscriptions & Renewals', 'icon' => '⭐',
                'intro' => 'The plans of your customers: what is running, what expires soon, and the renewals they paid (with your commission).',
                'tabs' => [
                    ['All Subscriptions', 'reseller.subscriptions', [], null, 'Every running, trial and expired subscription of your customers.', ['reseller.subscriptions']],
                    ['Expiring Soon', 'reseller.expiring', [], null, 'Subscriptions ending in the next 30 days. Remind the customer or pay the renewal for them.', ['reseller.expiring']],
                    ['Paid Renewals', 'reseller.renewals', [], null, 'Renewals your customers paid, with the commission each one earned.', ['reseller.renewals']],
                ],
            ],
            'sales' => [
                'title' => 'Orders & Sales', 'icon' => '🧾',
                'intro' => 'Everything bought by you or by your customers through you. Use the tabs to see one kind of product.',
                'tabs' => [
                    ['All Orders', 'reseller.orders', [], null, 'Every order linked to you, with its invoice.', ['reseller.orders']],
                    ['Additional QR', 'reseller.sales', ['type' => 'additional_qr'], null, 'Extra QR codes bought by your customers.', ['reseller.sales']],
                    ['AI Packages', 'reseller.sales', ['type' => 'ai_package'], null, 'AI review-draft packages bought by your customers.', ['reseller.sales']],
                    ['WhatsApp Packages', 'reseller.sales', ['type' => 'whatsapp_package'], null, 'WhatsApp message packages bought for your customers.', ['reseller.sales']],
                    ['Acrylic Stands', 'reseller.sales', ['type' => 'acrylic_stand'], null, 'Acrylic QR stands ordered for your customers. Apollo prints and ships them.', ['reseller.sales']],
                ],
            ],
            'payouts' => [
                'title' => 'Payouts', 'icon' => '🏦',
                'intro' => 'Withdraw your available commission to your bank account.',
                'tabs' => [
                    ['Payouts', 'reseller.payouts', [], 'commission', 'Request the available commission and see every payout with its TDS / GST and statement.', ['reseller.payouts']],
                    ['Bank Details', 'reseller.payout-profile', [], 'commission', 'The bank account payouts are paid to. Apollo verifies it again after every change.', ['reseller.payout-profile']],
                ],
            ],
        ];
    }

    /**
     * Admin sidebar. Item format: [label, route, route params, permission, icon, hub key].
     * Related pages are grouped into "hubs" (Subscription Management, Customer Management, Billing & Invoices,
     * Reseller Management): one sidebar entry each, and the pages of a hub are shown as tabs (see adminHubs()).
     * Every page keeps its own URL, route name and permission, so links, bookmarks and backend checks are unchanged.
     */
    private static function admin(): array
    {
        $m = fn ($key, $label) => [$label, 'admin.resources.index', ['resource' => $key]];

        return array_filter([
            'Overview' => [['Dashboard', 'admin.dashboard'], ['My Profile & Password', 'admin.profile']],
            'Customers' => array_values(array_filter([self::hubItem('customers'), ['Feedback & Reviews', 'admin.feedback.index', [], 'customers.view']])),
            'Subscriptions & Billing' => array_values(array_filter([self::hubItem('subscriptions'), self::hubItem('billing')])),
            'Resellers' => array_values(array_filter([self::hubItem('resellers')])),
            'Finance & Tax' => [['Finance Dashboard', 'admin.finance.dashboard', [], 'finance.view'], ['Razorpay Settlements', 'admin.settlements.index', [], 'finance.view'],
                $m('expenses', 'Expenses') + [3 => 'finance.manage'], $m('expense_categories', 'Expense Categories') + [3 => 'finance.manage'],
                ['GST Reports', 'admin.reports.gst', [], 'finance.view'], ['Reports & Exports', 'admin.reports.index', [], 'finance.view'],
                ['GST & Invoice Settings', 'admin.tax.profile', [], 'tax.settings'], $m('tax_categories', 'GST Categories') + [3 => 'tax.settings']],
            // "AI Packages" was removed from this menu (19 Dec 2026 request). AI Management (models, prompts, limits) stays.
            'Catalogue' => [$m('industries', 'Industries') + [3 => 'cms.manage'], $m('question_templates', 'Question Templates') + [3 => 'cms.manage'], ['AI Management', 'admin.ai.index', [], 'ai.manage'],
                $m('physical_products', 'Acrylic Stand Product') + [3 => 'orders.manage'], ['Acrylic Stand Orders', 'admin.physical.index', [], 'orders.manage']],
            'Content' => [$m('blogs', 'Blog') + [3 => 'cms.manage'], $m('blog_categories', 'Blog Categories') + [3 => 'cms.manage'], ['Website CMS & Policies', 'admin.policies.index', [], 'cms.manage'],
                $m('faqs', 'FAQs') + [3 => 'cms.manage'], $m('testimonials', 'Testimonials') + [3 => 'cms.manage'], ['Contact Enquiries', 'admin.enquiries.index', [], 'cms.manage'],
                $m('notification_templates', 'Notification Templates') + [3 => 'cms.manage']],
            'System' => [['Support Tickets', 'admin.support.index', [], 'support.manage'], ['Admin Users & Roles', 'admin.admins.index', [], 'admins.manage'],
                ['System Settings', 'admin.settings.index', [], 'settings.manage'], ['Audit Logs', 'admin.audit.index', [], 'audit.view']],
        ]);
    }

    /**
     * Admin hubs: one menu entry, several tabs. Tab format: [label, route, params, permission, description, route patterns].
     * A tab is "current" when the request's route matches one of its patterns (default: its own route) and every param
     * matches (route parameter or query string). Tabs the admin has no permission for are not shown.
     */
    public static function adminHubs(): array
    {
        $res = fn (string $key, string $label, string $permission, string $help) => [$label, 'admin.resources.index', ['resource' => $key], $permission, $help, ['admin.resources.*']];

        return [
            'customers' => [
                'title' => 'Customer Management', 'icon' => '👥',
                'intro' => 'A customer (business account) owns one or more business profiles. Open a customer to see and manage their business profiles, subscriptions, orders and WhatsApp balance together.',
                'tabs' => [
                    ['Customers', 'admin.customers.index', [], 'customers.view', 'Business accounts that signed up or were added by a reseller. Open a customer for their business profiles, QR campaigns, subscriptions, orders and WhatsApp balance.', ['admin.customers.*']],
                    ['Business Profiles', 'admin.profiles.index', [], 'customers.view', 'The businesses (shops, clinics, branches…) of every customer, with the customer they belong to. Click a customer name to open that customer, or use the count on the Customers tab to see one customer\'s business profiles.', ['admin.profiles.*']],
                    // 'compact': only the tab bar above this page (it shows just the client list).
                    ['WhatsApp Clients', 'admin.whatsapp.index', [], 'customers.view', 'People the customers sent a WhatsApp review link to, with the delivery status of every message.', ['admin.whatsapp.index'], ['compact' => true]],
                ],
            ],
            'subscriptions' => [
                'title' => 'Subscription Management', 'icon' => '🗂️',
                'intro' => 'Every kind of subscription in one place: customer subscriptions (free trial, free, paid, bought by a reseller), plans, free subscriptions, extensions and WhatsApp subscriptions. Invoices and payments are in Billing & Invoices.',
                'tabs' => [
                    ['Customer Subscriptions', 'admin.subscriptions.index', [], 'customers.view', 'Every subscription of every customer. Use the type buttons (Free trial, Free, Paid online, Paid from reseller wallet) to filter. Open one to see its payments and invoices, extend it, or add AI credits.', ['admin.subscriptions.*']],
                    $res('plans', 'Subscription Plans', 'plans.manage', 'Paid plans customers and resellers buy (price, duration, QR / business profile / AI allowance, WhatsApp messages included). A price change never alters subscriptions already paid.'),
                    ['Free Trial & Renewals', 'admin.settings.index', ['group' => 'subscriptions'], 'settings.manage', 'Free trial length and allowances, free WhatsApp messages at trial start, renewal reminders and auto-renew rules.', ['admin.settings.index']],
                    ['Free Subscriptions', 'admin.complimentary.index', [], 'customers.view', 'Free (complimentary) subscriptions and QR codes given by Admin. Give one from a customer\'s page → QR campaigns → "Comp. sub".', ['admin.complimentary.*']],
                    ['Extensions', 'admin.extensions.index', [], 'customers.view', 'Free and paid extensions of existing subscriptions. Extend a subscription from Customer Subscriptions → Open.', ['admin.extensions.*']],
                    $res('whatsapp_packages', 'WhatsApp Packages', 'plans.manage', 'WhatsApp message packs businesses (or resellers for them) can buy: number of messages, price and validity.'),
                    ['WhatsApp Subscriptions', 'admin.whatsapp.purchases', [], 'customers.view', 'Every WhatsApp message balance: purchased packages, free trial messages and messages included with a plan, with used / available counts.', ['admin.whatsapp.purchases']],
                    $res('coupons', 'Coupons', 'plans.manage', 'Discount codes for plans and other purchases (limits, expiry, reseller-specific codes).'),
                ],
            ],
            'billing' => [
                'title' => 'Billing & Invoices', 'icon' => '🧾',
                'intro' => 'Everything customers were billed for: invoices, payments, transactions (orders), credit notes and refunds. Subscriptions are in Subscription Management.',
                'tabs' => [
                    ['All Invoices', 'admin.invoices.index', [], 'finance.view', 'GST tax invoices issued for paid orders. Download a PDF or a ZIP of many.', ['admin.invoices.*']],
                    ['Payment History', 'admin.payments.index', [], 'finance.view', 'Every Razorpay / wallet payment attempt with its status, method and gateway reference.', ['admin.payments.*']],
                    ['Transactions', 'admin.orders.index', [], 'finance.view', 'Every order (what was bought, by whom, amount, status). Open one for its items, payments, invoice and to request a refund.', ['admin.orders.*']],
                    ['Credit Notes', 'admin.credit-notes.index', [], 'finance.view', 'Credit notes issued against invoices when a refund is approved.', ['admin.credit-notes.*']],
                    ['Refunds', 'admin.refunds.index', [], 'finance.view', 'Refund requests waiting for approval and refunds already processed.', ['admin.refunds.*']],
                ],
            ],
            'resellers' => [
                'title' => 'Reseller Management', 'icon' => '🤝',
                'intro' => 'How it works: a reseller\'s customer pays → a commission is recorded (Commissions, pending during the hold period) → it becomes available → the reseller requests a payout (Payouts) → Admin pays it. Wallet & Wholesale Prices appears only when a reseller uses wallet purchasing.',
                'tabs' => [
                    ['Overview', 'admin.resellers.dashboard', [], 'resellers.view', 'Sales, customers and commission totals of every reseller at a glance.', ['admin.resellers.dashboard']],
                    ['Reseller List', 'admin.resellers.index', [], 'resellers.view', 'All resellers. Open one to set commission, product discounts, wallet, payout details and status. Use "Add Reseller" to create one (there is no public sign-up).', ['admin.resellers.index', 'admin.resellers.show', 'admin.resellers.create']],
                    ['Commissions', 'admin.commissions.index', [], 'resellers.view', 'What each reseller earned on their customers\' purchases. New earnings are pending during the hold period, then become available for payout. Approve or hold them here.', ['admin.commissions.*'],
                        ['also' => [['admin.resources.*', ['resource' => 'commission_rules']]], 'links' => [['Commission rules (how much is paid)', 'admin.resources.index', ['resource' => 'commission_rules'], 'commissions.approve']]]],
                    ['Payouts', 'admin.payouts.index', [], 'resellers.view', 'Payout requests: resellers ask to withdraw their available commission; Admin reviews, pays and records the bank reference.', ['admin.payouts.*']],
                    ['Wallet & Wholesale Prices', 'admin.wallets.index', [], 'resellers.view', 'Only for resellers with wallet purchasing on: they top up a prepaid balance and buy plans for their customers at the wholesale price of their pricing profile.', ['admin.wallets.*'],
                        ['when' => fn () => self::walletInUse(),
                            'also' => [['admin.resources.*', ['resource' => 'pricing_profiles']], ['admin.resources.*', ['resource' => 'plan_prices']]],
                            'links' => [['Pricing profiles', 'admin.resources.index', ['resource' => 'pricing_profiles'], 'resellers.manage'], ['Wholesale prices', 'admin.resources.index', ['resource' => 'plan_prices'], 'resellers.manage']]]],
                    $res('marketing', 'Marketing Materials', 'cms.manage', 'Brochures, images and videos resellers can download from their portal (Marketing Materials).'),
                ],
            ],
        ];
    }

    /** True when wallet purchasing is used: a reseller has it on, or wallet / wholesale data exists. Then its menu is shown. */
    public static function walletInUse(): bool
    {
        return once(fn () => \App\Models\Reseller::where('wallet_enabled', true)->exists()
            || \App\Models\ResellerPricingProfile::exists() || \App\Models\ResellerPlanPrice::exists() || \App\Models\ResellerWalletTransaction::exists());
    }

    public static function hubs(string $portal): array
    {
        return $portal === 'reseller' ? self::resellerHubs() : self::adminHubs();
    }

    /** Tabs of a hub the signed-in admin may open (admin) or the reseller has switched on (reseller). */
    public static function visibleHubTabs(string $key, string $portal = 'admin'): array
    {
        $admin = $portal === 'admin' ? auth('admin')->user() : null;
        $reseller = $portal === 'reseller' ? current_reseller() : null;
        $allowed = fn ($t) => match (true) {
            isset($t[6]['when']) && ! ($t[6]['when'])() => false,
            ! $t[3] => true,
            $portal === 'reseller' => (bool) ($reseller?->{$t[3].'_enabled'}),
            default => $admin && $admin->hasPermission($t[3]),
        };

        return array_values(array_filter(self::hubs($portal)[$key]['tabs'] ?? [], $allowed));
    }

    /** Sidebar entry of a hub: opens the first tab that may be seen; hidden when there is none. */
    private static function hubItem(string $key, string $portal = 'admin'): ?array
    {
        $tabs = self::visibleHubTabs($key, $portal);
        if (! $tabs) {
            return null;
        }
        $hub = self::hubs($portal)[$key];

        return [$hub['title'], $tabs[0][1], $tabs[0][2], null, $portal === 'admin' ? $hub['icon'] : null, $key];
    }

    /** The hub and tab of the current page: ['key' => …, 'hub' => …, 'tabs' => visible tabs, 'active' => tab index] or null. */
    public static function currentHub(string $portal): ?array
    {
        $request = request();
        $route = $request->route();
        if (! $route || ! in_array($portal, ['admin', 'reseller'], true)) {
            return null;
        }
        $matches = function (array $patterns, array $params) use ($request, $route) {
            if (! $request->routeIs(...$patterns)) {
                return false;
            }
            foreach ($params as $param => $value) {
                $actual = $route->parameter($param) ?? $request->query($param);
                if (! is_scalar($actual) || (string) $actual !== (string) $value) {
                    return false;
                }
            }

            return true;
        };
        foreach (self::hubs($portal) as $key => $hub) {
            $tabs = self::visibleHubTabs($key, $portal);
            foreach ($tabs as $i => $tab) {
                $also = $tab[6]['also'] ?? [];
                if ($matches($tab[5] ?? [$tab[1]], $tab[2]) || collect($also)->contains(fn ($a) => $matches((array) $a[0], $a[1]))) {
                    return ['key' => $key, 'hub' => $hub, 'tabs' => $tabs, 'active' => $i, 'portal' => $portal];
                }
            }
        }

        return null;
    }

    public static function currentAdminHub(): ?array
    {
        return self::currentHub('admin');
    }
}
