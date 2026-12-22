<?php

namespace App\Support;

use App\Models\Page;
use App\Models\Setting;

/**
 * Dynamic policy text. Published policy versions may contain {{placeholders}}; they are filled in every time the
 * page is shown, from Admin → Website CMS & Policies → Site identity & footer and from Admin → System Settings.
 * So a change of company name, address, support email / phone, trial days, hold period or minimum payout shows on
 * every policy at once, without publishing new versions. Old versions without placeholders are shown unchanged.
 */
final class PolicyContent
{
    /** Placeholders an admin can use when writing a policy (shown on the policy edit page). */
    public const HELP = [
        '{{company}}' => 'Company name', '{{product}}' => 'Product name', '{{address}}' => 'Postal address',
        '{{email_link}}' => 'Support email as a link (Contact page link while no real email is set)', '{{phone}}' => 'Support phone (empty if not set)',
        '{{contact_block}}' => 'Company, address, email and phone, one per line', '{{contact_page}}' => 'Link to the Contact us page',
        '{{website_link}}' => 'Website address as a link', '{{grievance_officer}}' => 'Grievance Officer name (site setting "grievance_officer")',
        '{{trial_days}}' => 'Free trial days', '{{trial_ai}}' => 'AI drafts in the free trial', '{{trial_whatsapp}}' => 'Free WhatsApp messages at trial start',
        '{{grace_days}}' => 'Grace days after a failed auto-renewal', '{{reminder_days}}' => 'Renewal reminder days', '{{hold_days}}' => 'Commission hold days',
        '{{min_payout}}' => 'Minimum payout', '{{min_topup}}' => 'Minimum wallet top-up', '{{max_topup}}' => 'Maximum wallet top-up',
        '{{referral_days}}' => 'Referral cookie days', '{{attribution}}' => 'How long a referred customer stays with the reseller',
        '{{retention_days}}' => 'Days after which unfinished feedback is deleted', '{{wallet_commission}}' => '"also earn commission" / "do not earn commission" on wallet orders',
    ];

    /** Demo values the seeder puts in the site settings; they are never shown as real contact details. */
    private const PLACEHOLDERS = ['support@example.com', 'Gujarat, India', ''];

    public static function render(?string $html): string
    {
        $html = (string) $html;
        if (! str_contains($html, '{{')) {
            return $html;
        }

        return strtr($html, self::values());
    }

    /** @return array<string,string> placeholder => HTML */
    public static function values(): array
    {
        return once(function () {
            $site = Page::where('key', 'site')->first()?->content ?? [];
            $get = fn (string $k, string $default = '') => trim((string) ($site[$k] ?? '')) !== '' ? trim((string) $site[$k]) : $default;
            $company = e($get('company', 'Apollo Infotech'));
            $address = e($get('address', 'Gujarat, India'));
            $email = $get('support_email');
            $phone = $get('support_phone');
            $contactPage = '<a href="/contact">Contact us page</a>';
            $emailLink = $email !== '' && ! in_array($email, self::PLACEHOLDERS, true) && filter_var($email, FILTER_VALIDATE_EMAIL)
                ? '<a href="mailto:'.e($email).'">'.e($email).'</a>' : $contactPage;
            $website = rtrim((string) config('app.url'), '/');
            $days = array_values((array) Setting::get('subscription.reminder_days', [7, 3, 1]));
            $months = Setting::int('reseller.attribution_months', 0);
            $inr = fn (string $key, int $default) => e('₹'.(($p = (int) Setting::get($key, $default)) % 100 === 0 ? number_format(intdiv($p, 100)) : Money::format($p, false)));

            return [
                '{{company}}' => $company,
                '{{product}}' => e(Brand::NAME),
                '{{address}}' => $address,
                '{{email_link}}' => $emailLink,
                '{{phone}}' => e($phone),
                '{{contact_page}}' => $contactPage,
                '{{contact_block}}' => $company.'<br>'.$address.'<br>Email: '.$emailLink.($phone !== '' ? '<br>Phone: '.e($phone) : ''),
                '{{website_link}}' => '<a href="'.e($website).'">'.e($website).'</a>',
                '{{grievance_officer}}' => e($get('grievance_officer', 'Grievance Officer, '.$get('company', 'Apollo Infotech'))),
                '{{trial_days}}' => (string) Setting::int('trial.days', 7),
                '{{trial_ai}}' => (string) Setting::int('trial.ai_generations', 5),
                '{{trial_whatsapp}}' => (string) Setting::int('whatsapp.trial_messages', 5),
                '{{grace_days}}' => (string) Setting::int('subscription.grace_days', 3),
                '{{reminder_days}}' => e(count($days) > 1 ? implode(', ', array_slice($days, 0, -1)).' and '.end($days) : (string) ($days[0] ?? 7)),
                '{{hold_days}}' => (string) Setting::int('reseller.commission_hold_days', 15),
                '{{min_payout}}' => $inr('reseller.min_payout', 50000),
                '{{min_topup}}' => $inr('wallet.min_topup', 100000),
                '{{max_topup}}' => $inr('wallet.max_topup', 50000000),
                '{{referral_days}}' => (string) Setting::int('reseller.referral_cookie_days', 30),
                '{{attribution}}' => $months > 0 ? "for {$months} months after the customer signs up" : 'for as long as the customer account exists',
                '{{retention_days}}' => (string) Setting::int('retention.incomplete_feedback_days', 30),
                '{{wallet_commission}}' => Setting::bool('reseller.commission_on_wallet_orders') ? 'also earn commission' : 'do not earn commission',
            ];
        });
    }
}
