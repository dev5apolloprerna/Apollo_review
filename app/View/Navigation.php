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

    private static function reseller(): array
    {
        $r = current_reseller();
        $items = [
            'Overview' => [['Dashboard', 'reseller.dashboard'], ['Referral Link & QR', 'reseller.referral']],
            'Customers' => [['My Customers', 'reseller.customers.index'], ['Add Customer', 'reseller.customers.create'], ['Customer Logins', 'reseller.customers.invitations'],
                ['Customer Subscriptions', 'reseller.subscriptions'], ['Expiring Subscriptions', 'reseller.expiring'], ['Renewals & Commission', 'reseller.renewals'], ['WhatsApp Packages', 'reseller.whatsapp.index']],
            'Sales' => [['Additional QR Sales', 'reseller.sales', ['type' => 'additional_qr']], ['AI Package Sales', 'reseller.sales', ['type' => 'ai_package']],
                ['WhatsApp Package Sales', 'reseller.sales', ['type' => 'whatsapp_package']], ['Acrylic Stand Sales', 'reseller.sales', ['type' => 'acrylic_stand']], ['Orders', 'reseller.orders'], ['My Pricing & Discounts', 'reseller.pricing']],
        ];
        if ($r?->commission_enabled) {
            $items['Earnings'] = [['Commission Earnings', 'reseller.commissions'], ['Payouts', 'reseller.payouts'], ['Payout Details', 'reseller.payout-profile']];
        }
        if ($r?->wallet_enabled) {
            $items['Wallet'] = [['Reseller Wallet', 'reseller.wallet']];
        }
        $items['Resources'] = [['Invoices & Statements', 'reseller.documents'], ['Marketing Materials', 'reseller.marketing'], ['Notifications', 'reseller.notifications'], ['Support', 'reseller.support.index'], ['Profile', 'reseller.profile']];

        return $items;
    }

    private static function admin(): array
    {
        $m = fn ($key, $label) => [$label, 'admin.resources.index', ['resource' => $key]];

        return [
            'Overview' => [['Dashboard', 'admin.dashboard'], ['My Profile & Password', 'admin.profile']],
            'Customers' => [['Customers', 'admin.customers.index', [], 'customers.view'], ['Feedback & Reviews', 'admin.feedback.index', [], 'customers.view'], ['WhatsApp Clients', 'admin.whatsapp.index', [], 'customers.view'], ['WhatsApp Purchases', 'admin.whatsapp.purchases', [], 'customers.view'], ['Business Profiles', 'admin.profiles.index', [], 'customers.view'], ['QR Campaigns', 'admin.campaigns.index', [], 'customers.view'],
                ['Customer Subscriptions', 'admin.subscriptions.index', [], 'customers.view'], ['Subscription Extensions', 'admin.extensions.index', [], 'customers.view'], ['Complimentary', 'admin.complimentary.index', [], 'customers.view']],
            'Catalogue' => [$m('industries', 'Industries') + [3 => 'cms.manage'], $m('question_templates', 'Question Templates') + [3 => 'cms.manage'], ['AI Management', 'admin.ai.index', [], 'ai.manage'],
                $m('plans', 'Subscription Plans') + [3 => 'plans.manage'], $m('ai_packages', 'AI Packages') + [3 => 'plans.manage'], $m('whatsapp_packages', 'WhatsApp Message Packages') + [3 => 'plans.manage'], $m('coupons', 'Coupons') + [3 => 'plans.manage'],
                $m('physical_products', 'Acrylic Stand Product') + [3 => 'orders.manage'], ['Free Trial & Settings', 'admin.settings.index', [], 'settings.manage']],
            // Resellers are created only by Admin ("Add Reseller"); the public "Applications" queue is gone.
            'Resellers' => [['Reseller Dashboard', 'admin.resellers.dashboard', [], 'resellers.view'], ['Add Reseller', 'admin.resellers.create', [], 'resellers.manage'],
                ['All Resellers', 'admin.resellers.index', [], 'resellers.view'], $m('pricing_profiles', 'Pricing Profiles') + [3 => 'resellers.manage'], $m('plan_prices', 'Wholesale Prices') + [3 => 'resellers.manage'],
                $m('commission_rules', 'Commission Rules') + [3 => 'commissions.approve'], ['Commissions', 'admin.commissions.index', [], 'resellers.view'], ['Payouts', 'admin.payouts.index', [], 'resellers.view'],
                ['Wallets', 'admin.wallets.index', [], 'resellers.view'], $m('marketing', 'Marketing Materials') + [3 => 'cms.manage']],
            'Finance' => [['Finance Dashboard', 'admin.finance.dashboard', [], 'finance.view'], ['Orders', 'admin.orders.index', [], 'finance.view'], ['Payments', 'admin.payments.index', [], 'finance.view'],
                ['Tax Invoices', 'admin.invoices.index', [], 'finance.view'], ['Credit Notes', 'admin.credit-notes.index', [], 'finance.view'], ['Refunds', 'admin.refunds.index', [], 'finance.view'],
                ['Settlements', 'admin.settlements.index', [], 'finance.view'], $m('expenses', 'Expenses') + [3 => 'finance.manage'], $m('expense_categories', 'Expense Categories') + [3 => 'finance.manage'],
                ['GST Reports', 'admin.reports.gst', [], 'finance.view'], ['Reports & Exports', 'admin.reports.index', [], 'finance.view'],
                ['GST & Invoice Settings', 'admin.tax.profile', [], 'tax.settings'], $m('tax_categories', 'GST Categories') + [3 => 'tax.settings']],
            'Fulfilment' => [['Physical Orders', 'admin.physical.index', [], 'orders.manage']],
            'Content' => [$m('blogs', 'Blog') + [3 => 'cms.manage'], $m('blog_categories', 'Blog Categories') + [3 => 'cms.manage'], ['Website CMS & Policies', 'admin.policies.index', [], 'cms.manage'],
                $m('faqs', 'FAQs') + [3 => 'cms.manage'], $m('testimonials', 'Testimonials') + [3 => 'cms.manage'], ['Contact Enquiries', 'admin.enquiries.index', [], 'cms.manage'],
                $m('notification_templates', 'Notification Templates') + [3 => 'cms.manage']],
            'System' => [['Support Tickets', 'admin.support.index', [], 'support.manage'], ['Admin Users & Roles', 'admin.admins.index', [], 'admins.manage'],
                ['System Settings', 'admin.settings.index', [], 'settings.manage'], ['Audit Logs', 'admin.audit.index', [], 'audit.view']],
        ];
    }
}
