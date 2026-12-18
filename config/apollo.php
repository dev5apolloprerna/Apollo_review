<?php

/*
 * Only infrastructure constants live here. Every commercial value (prices, trial limits,
 * AI allowances, GST rates, commissions, payout thresholds, shipping...) lives in the
 * database and is managed from Super Admin. See database/seeders/SettingsSeeder.php.
 */
return [
    'documents_disk' => env('DOCUMENTS_DISK', 'local'),
    // Copy (CC) of the "Terms & Conditions accepted" email sent to customers and resellers.
    // Set TERMS_ACCEPTANCE_CC in .env (several addresses: comma-separated). Empty = no copy.
    'terms_acceptance_cc' => env('TERMS_ACCEPTANCE_CC', ''),
    'portal_cookies' => [
        'admin' => 'apollo_admin_session',
        'reseller' => 'apollo_reseller_session',
        'customer' => 'apollo_session',
    ],
    'supported_languages' => ['en' => 'English', 'hi' => 'हिन्दी', 'gu' => 'ગુજરાતી'],
    'question_types' => [
        'single_select', 'multi_select', 'star_rating', 'like_dislike', 'yes_no',
        'emoji_rating', 'dropdown', 'short_text', 'long_text',
    ],
    'admin_permissions' => [
        'customers.view', 'customers.manage', 'subscriptions.extend', 'entitlements.grant',
        'resellers.view', 'resellers.manage', 'commissions.approve', 'payouts.process', 'wallets.adjust',
        'finance.view', 'finance.manage', 'invoices.manage', 'refunds.manage', 'tax.settings',
        'orders.manage', 'cms.manage', 'ai.manage', 'plans.manage', 'settings.manage',
        'admins.manage', 'audit.view', 'reports.export', 'support.manage',
    ],
];
