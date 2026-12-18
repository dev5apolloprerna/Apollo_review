<?php

namespace App\Admin;

/**
 * Every Admin-editable commercial/operational setting with its seeded default.
 * Money values are paise. "restricted" settings need the tax.settings permission (statutory/accounting).
 */
class SettingsSchema
{
    public static function all(): array
    {
        return [
            'Free trial' => [
                'trial.enabled' => ['Free trial enabled', 'bool', true],
                'trial.days' => ['Trial duration (days)', 'int', 7],
                'trial.ai_generations' => ['Successful AI generations in trial', 'int', 5],
                'trial.business_profiles' => ['Business profiles in trial', 'int', 1],
                'profiles.max_per_account' => ['Maximum business profiles per account (each profile needs its own paid plan after the trial)', 'int', 20],
                'trial.regenerations_per_session' => ['Regenerations per feedback session (trial)', 'int', 1],
                'trial.notify_days_before' => ['Notify owner N days before trial expiry', 'int', 2],
                'trial.notify_ai_remaining' => ['Notify when N AI generations remain', 'int', 1],
            ],
            'Google reviews' => [
                'google.customer_access' => ['Show Google login and the Google menu to customers (when off, new customers sign up with the email form)', 'bool', false],
                'google.free_ai_replies_per_month' => ['Free AI review replies per business account per month (after that, AI credits of an active plan are used)', 'int', 30],
                'google.reply_uses_plan_credits' => ['When free replies are used up, use the AI credits of an active plan', 'bool', true],
                'google.reply_default_language' => ['Reply language for rating-only reviews (code, e.g. en, hi, gu)', 'string', 'en'],
                'google.first_sync_pages' => ['Pages of 50 reviews read on the first sync of a profile', 'int', 10],
                'google.sync_pages' => ['Pages of 50 reviews read on each scheduled sync', 'int', 2],
            ],
            'Subscriptions' => [
                'subscription.grace_days' => ['Grace period after failed auto-renewal (days)', 'int', 3],
                'subscription.reminder_days' => ['Renewal reminder days before expiry (comma list)', 'intlist', [7, 3, 1]],
                'subscription.auto_renew_cycles' => ['Max auto-renew cycles per mandate', 'int', 10],
                'commerce.intro_renews_as_plan_code' => ['Introductory plan renews as plan code', 'string', 'annual'],
                'commerce.combos' => ['Combination offers (JSON: code,name,plan_code,product_slug,price in paise,active)', 'json', [
                    ['code' => 'ANNUAL_STAND', 'name' => 'Annual subscription + Premium Acrylic Desk Stand', 'plan_code' => 'annual', 'product_slug' => 'premium-acrylic-desk-stand', 'price' => 179900, 'active' => true],
                    ['code' => 'INTRO_STAND', 'name' => 'Introductory annual + Premium Acrylic Desk Stand', 'plan_code' => 'intro_annual', 'product_slug' => 'premium-acrylic-desk-stand', 'price' => 129900, 'active' => true],
                ]],
            ],
            'Resellers' => [
                'reseller.auto_approve' => ['Auto-approve reseller applications', 'bool', false],
                'reseller.referral_cookie_days' => ['Referral cookie duration (days)', 'int', 30],
                'reseller.attribution_months' => ['Attribution duration in months (0 = lifetime)', 'int', 0],
                'reseller.commission_hold_days' => ['Commission hold period (days)', 'int', 15],
                'reseller.auto_approve_commissions' => ['Auto-approve commissions after hold', 'bool', true],
                'reseller.min_payout' => ['Minimum payout (paise)', 'money', 50000],
                'reseller.commission_on_wallet_orders' => ['Also pay commission on wallet (wholesale) orders', 'bool', false],
                'reseller.invite_valid_days' => ['Customer invitation validity (days)', 'int', 7],
                'reseller.show_public_rates' => ['Show commission rates on public reseller page', 'bool', false],
            ],
            'Reseller tax (CA-approved)' => [
                'reseller.commission_gst_rate' => ['GST rate on commission for GST-registered resellers (%)', 'decimal', '0', true],
                'reseller.tds_rate' => ['TDS rate on commission (%)', 'decimal', '0', true],
                'reseller.tds_threshold' => ['TDS annual threshold (paise)', 'money', 0, true],
            ],
            'Reseller wallet' => [
                'wallet.min_topup' => ['Minimum top-up (paise)', 'money', 100000],
                'wallet.max_topup' => ['Maximum top-up (paise)', 'money', 50000000],
                'wallet.low_balance_alert' => ['Low-balance alert threshold (paise)', 'money', 200000],
            ],
            'Tax & invoicing' => [
                // GST optional. OFF → listed prices are charged as-is with 0% GST, invoices are titled "Invoice"
                // (no CGST/SGST/IGST columns) and a company GSTIN is not required for live invoicing.
                'gst.enabled' => ['Charge GST on sales (turn OFF if GST should not be charged)', 'bool', true, true],
                'tax.shipping_follows_principal' => ['Shipping taxed as part of the principal supply (composite)', 'bool', true, true],
                'gst.b2cl_threshold' => ['B2C (large) inter-state invoice threshold for GSTR-1 (paise)', 'money', 10000000, true],
            ],
            'Finance planning assumptions' => [
                'finance.ai_cost_per_generation' => ['AI cost budget per generation (paise)', 'money', 20],
                'finance.support_cost_per_customer_month' => ['Support allocation per customer per month (paise)', 'money', 1500],
                'finance.fixed_infra_month' => ['Fixed infrastructure per month (paise)', 'money', 500000],
                'finance.gateway_fee_percent' => ['Planning gateway fee (%)', 'decimal', '2'],
                'finance.gateway_fee_gst_percent' => ['GST on gateway fee (%)', 'decimal', '18'],
            ],
            'Questionnaire' => [
                'questionnaire.min_questions' => ['Minimum active questions to publish', 'int', 3],
                'questionnaire.default_questions' => ['Default number of AI-generated questions', 'int', 5],
                'questionnaire.max_questions' => ['Maximum questions asked to everyone', 'int', 8],
                'questionnaire.ai_questions_per_rating' => ['AI questions per rating group — Good / Average / Poor (always kept between 3 and 5)', 'int', 4],
                'questionnaire.max_text_chars' => ['Maximum characters for text answers', 'int', 500],
                'questionnaire.auto_apply_default_template' => ['Automatically apply the default question template of a business\'s industry / category / services to new questionnaires', 'bool', true],
            ],
            'WhatsApp' => [
                'whatsapp.show_error_details' => ['Show businesses the real reason when a WhatsApp message fails (turn OFF after setup is finished)', 'bool', true],
                'whatsapp.trial_messages' => ['Free WhatsApp messages given when a free trial starts (once per business; 0 = none)', 'int', 5],
            ],
            'Security & retention' => [
                'admin.require_2fa' => ['Require two-factor authentication for admins', 'bool', true, true],
                'abuse.register_per_ip_per_hour' => ['Signup attempts allowed per IP per hour', 'int', 30],
                'retention.incomplete_feedback_days' => ['Delete incomplete feedback sessions after (days)', 'int', 30],
            ],
        ];
    }

    public static function flat(): array
    {
        $out = [];
        foreach (self::all() as $group => $items) {
            foreach ($items as $k => $def) {
                $out[$k] = ['group' => $group, 'label' => $def[0], 'type' => $def[1], 'default' => $def[2], 'restricted' => $def[3] ?? false];
            }
        }

        return $out;
    }
}
