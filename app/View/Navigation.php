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

    private static function customer(): array
    {
        return [
            'Overview' => [['Dashboard', 'dashboard'], ['Business Profiles', 'profiles.index'], ['My QR Campaigns', 'campaigns.index']],
            'Feedback' => [['Customer Feedback', 'feedback.index'], ['Review Draft Activity', 'feedback.drafts'], ['Analytics', 'analytics'], ['AI Usage', 'ai-usage']],
            'Plans & orders' => [['My Subscriptions', 'subscriptions.index'], ['Buy Additional QR', 'buy.qr'], ['Buy Additional AI', 'buy.ai'], ['Order Acrylic Stand', 'stand.index'], ['My Orders', 'orders.index']],
            'Billing' => [['Billing & Invoices', 'billing.index'], ['Payment History', 'billing.payments'], ['Billing Profiles', 'billing-profiles.index']],
            'Account' => [['Notifications', 'notifications'], ['Profile Settings', 'settings'], ['Help & Support', 'support.index']],
        ];
    }

    private static function reseller(): array
    {
        $r = current_reseller();
        $items = [
            'Overview' => [['Dashboard', 'reseller.dashboard'], ['Referral Link & QR', 'reseller.referral']],
            'Customers' => [['My Customers', 'reseller.customers.index'], ['Add Customer', 'reseller.customers.create'], ['Customer Invitations', 'reseller.customers.invitations'],
                ['Customer Subscriptions', 'reseller.subscriptions'], ['Expiring Subscriptions', 'reseller.expiring'], ['Renewals', 'reseller.renewals']],
            'Sales' => [['Additional QR Sales', 'reseller.sales', ['type' => 'additional_qr']], ['AI Package Sales', 'reseller.sales', ['type' => 'ai_package']],
                ['Acrylic Stand Sales', 'reseller.sales', ['type' => 'acrylic_stand']], ['Orders', 'reseller.orders'], ['Reseller Pricing', 'reseller.pricing']],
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
            'Customers' => [['Customers', 'admin.customers.index', [], 'customers.view'], ['Business Profiles', 'admin.profiles.index', [], 'customers.view'], ['QR Campaigns', 'admin.campaigns.index', [], 'customers.view'],
                ['Customer Subscriptions', 'admin.subscriptions.index', [], 'customers.view'], ['Subscription Extensions', 'admin.extensions.index', [], 'customers.view'], ['Complimentary', 'admin.complimentary.index', [], 'customers.view']],
            'Catalogue' => [$m('industries', 'Industries') + [3 => 'cms.manage'], $m('question_templates', 'Question Templates') + [3 => 'cms.manage'], ['AI Management', 'admin.ai.index', [], 'ai.manage'],
                $m('plans', 'Subscription Plans') + [3 => 'plans.manage'], $m('ai_packages', 'AI Packages') + [3 => 'plans.manage'], $m('coupons', 'Coupons') + [3 => 'plans.manage'],
                $m('physical_products', 'Acrylic Stand Product') + [3 => 'orders.manage'], ['Free Trial & Settings', 'admin.settings.index', [], 'settings.manage']],
            'Resellers' => [['Reseller Dashboard', 'admin.resellers.dashboard', [], 'resellers.view'], ['Applications', 'admin.resellers.index', ['status' => 'pending_approval'], 'resellers.view'],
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
