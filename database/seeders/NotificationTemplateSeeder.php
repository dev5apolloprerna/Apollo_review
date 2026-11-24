<?php

namespace Database\Seeders;

use App\Models\NotificationTemplate;
use Illuminate\Database\Seeder;

class NotificationTemplateSeeder extends Seeder
{
    public function run(): void
    {
        $c = 'customer';
        $r = 'reseller';
        $a = 'admin';
        $t = [
            // Customer
            ['trial_activated', $c, 'Your Apollo Review free trial has started', "Hi {{name}},\n\nYour QR campaign is live and your free trial is active until {{expires_on}} with {{ai_allowance}} AI review drafts.\n\nPrint or display your QR code to start collecting genuine feedback."],
            ['trial_nearing_expiry', $c, 'Your free trial ends in {{days}} days', "Hi {{name}},\n\nYour free trial ends on {{expires_on}}. Upgrade to keep AI review drafting active — your QR code, questions and data are preserved."],
            ['trial_ai_almost_exhausted', $c, '{{remaining}} AI review draft left in your trial', "Hi {{name}},\n\nYou have {{remaining}} AI review draft left in your free trial. Upgrade anytime to continue."],
            ['trial_expired', $c, 'Your Apollo Review free trial has ended', "Hi {{name}},\n\nYour trial has ended because {{reason}}. Your QR code keeps working — customers can still go directly to your Google review page. Upgrade to re-enable AI drafting."],
            ['subscription_purchased', $c, 'Payment received — subscription active', "Hi {{name}},\n\nThank you! Order {{order}} for {{amount}} is confirmed and your subscription is active. Your GST tax invoice has been emailed separately."],
            ['additional_qr_purchased', $c, 'Your additional QR campaign is active', "Hi {{name}},\n\nOrder {{order}} ({{amount}}) is confirmed. Your additional QR campaign is now active."],
            ['ai_package_purchased', $c, 'AI generations added', "Hi {{name}},\n\nOrder {{order}} ({{amount}}) is confirmed and the AI generations have been added to your subscription."],
            ['renewal_successful', $c, 'Renewal successful', "Hi {{name}},\n\nYour renewal (order {{order}}, {{amount}}) was successful. Your existing QR code continues to work."],
            ['subscription_renewal_reminder', $c, 'Your subscription for {{campaign}} expires in {{days}} days', "Hi {{name}},\n\nYour Apollo Review subscription for \"{{campaign}}\" expires on {{expires_on}}. Renew to keep AI review drafting active. Your printed QR code never needs replacing."],
            ['auto_renewal_reminder', $c, 'Upcoming auto-renewal for {{campaign}}', "Hi {{name}},\n\nYour subscription for \"{{campaign}}\" will auto-renew on {{expires_on}} using your authorised payment method. You can cancel auto-renew anytime from My Subscriptions."],
            ['payment_failed', $c, 'Payment failed', "Hi {{name}},\n\nWe could not process the payment for {{order}}. Please retry from your dashboard. Your access continues during any grace period."],
            ['subscription_expired', $c, 'Your subscription for {{campaign}} has expired', "Hi {{name}},\n\nAI drafting is paused for \"{{campaign}}\". Your QR code, questions and history are preserved, and customers can still review you directly on Google. Renew anytime to reactivate."],
            ['subscription_extended', $c, 'Your subscription has been extended', "Hi {{name}},\n\nGood news — your subscription for \"{{campaign}}\" has been extended. New expiry date: {{expires_on}}."],
            ['complimentary_granted', $c, 'A complimentary benefit has been added', "Hi {{name}},\n\nWe have added {{what}} to your account at no charge."],
            ['ai_allowance_increased', $c, 'AI allowance increased', "Hi {{name}},\n\n{{credits}} additional AI generations have been added for \"{{campaign}}\"."],
            ['refund_requested', $c, 'Refund request received', "Hi {{name}},\n\nA refund of {{amount}} for order {{order}} is being reviewed."],
            ['refund_processed', $c, 'Refund processed', "Hi {{name}},\n\nA refund of {{amount}} for order {{order}} has been processed. A GST credit note is available in Billing & Invoices. Banks may take 5–7 working days to credit it."],
            ['stand_order_confirmed', $c, 'Your acrylic stand order is confirmed', "Hi {{name}},\n\nOrder {{order}} is confirmed. We will print your approved artwork, check the QR scan quality and dispatch it soon."],
            ['stand_dispatched', $c, 'Your acrylic stand has been dispatched', "Hi {{name}},\n\nOrder {{order}} was dispatched via {{courier}}. Tracking number: {{tracking}}. {{tracking_url}}"],
            ['stand_delivered', $c, 'Your acrylic stand has been delivered', "Hi {{name}},\n\nOrder {{order}} has been delivered. Place it where customers can easily scan it."],
            ['customer_invitation', $c, '{{reseller}} has set up your Apollo Review account', "Hi {{name}},\n\n{{reseller}} has invited you to Apollo Review. Click below to set your own password and complete setup. Your partner never sees your password."],
            ['payment_link', $c, 'Payment link for your Apollo Review extension', "Hi {{name}},\n\nPlease complete the payment of {{amount}} using the secure link below. Your extension applies as soon as payment is verified."],
            ['support_ticket_updated', $c, 'Update on your support ticket: {{subject}}', "Your support ticket \"{{subject}}\" is now {{status}}. Log in to view the reply."],
            // Reseller
            ['reseller_application_received', $r, 'We received your Apollo Review partner application', "Hi {{name}},\n\nThank you for applying. Our team will review your application and notify you once a decision is made."],
            ['reseller_approved', $r, 'Welcome to the Apollo Review Partner Program', "Hi {{name}},\n\nYour application is approved. Your partner code is {{code}} and your referral link is {{referral_url}}. Please promote Apollo Review accurately — no guarantees of Google rankings, reviews or income."],
            ['reseller_rejected', $r, 'Update on your partner application', "Hi {{name}},\n\nUnfortunately we are unable to approve your application at this time. Reason: {{reason}}"],
            ['reseller_suspended', $r, 'Your partner account has been suspended', "Hi {{name}},\n\nYour partner account has been suspended. Reason: {{reason}}. Your customers' accounts are not affected."],
            ['reseller_customer_registered', $r, 'New customer registered: {{customer}}', '{{customer}} registered through your referral.'],
            ['reseller_customer_converted', $r, '{{customer}} became a paying customer', '{{customer}} completed a purchase.'],
            ['reseller_customer_renewal_upcoming', $r, 'Upcoming renewal: {{customer}}', '{{customer}}\'s subscription for "{{campaign}}" expires on {{expires_on}}.'],
            ['reseller_customer_expired', $r, 'Subscription expired: {{customer}}', '{{customer}}\'s subscription for "{{campaign}}" has expired.'],
            ['reseller_customer_payment_failed', $r, 'Auto-renewal failed: {{customer}}', 'An auto-renewal payment for {{customer}} failed. You may want to follow up.'],
            ['reseller_commission_pending', $r, 'New commission pending: {{amount}}', 'A commission of {{amount}} was recorded for {{customer}}. It becomes available after {{release_on}}, subject to refunds.'],
            ['reseller_commission_approved', $r, 'Commission approved: {{amount}}', 'A commission of {{amount}} is now available for payout.'],
            ['reseller_commission_reversed', $r, 'Commission adjusted: {{amount}}', 'A commission of {{amount}} was reversed due to a customer refund.'],
            ['payout_approved', $r, 'Payout approved', 'Your payout of {{amount}} has been approved and will be processed shortly.'],
            ['payout_paid', $r, 'Payout sent: {{amount}}', 'Your payout of {{amount}} has been paid. Reference: {{reference}}.'],
            ['payout_failed', $r, 'Payout could not be completed', 'Your payout could not be completed. {{notes}} The amount has been returned to your available balance.'],
            ['wallet_funded', $r, 'Wallet funded: {{amount}}', 'Your purchasing balance was credited with {{amount}} (order {{order}}). A receipt voucher is available in Documents.'],
            ['wallet_low_balance', $r, 'Low wallet balance', 'Your purchasing balance is {{balance}}. Top up to continue purchasing for your customers.'],
            ['reseller_purchase_completed', $r, 'Purchase completed for {{customer}}', 'Order {{order}} ({{amount}}) for {{customer}} is complete and the entitlement is active.'],
            // Admin
            ['payout_requested', $a, 'Payout requested by {{reseller}}', '{{reseller}} requested a payout of {{amount}}.'],
            ['ai_budget_alert', $a, 'AI cost alert ({{period}})', 'AI spend {{period}} is ₹{{spent}}, reaching the alert threshold of ₹{{limit}}.'],
        ];
        foreach ($t as [$key, $aud, $subject, $body]) {
            NotificationTemplate::firstOrCreate(['key' => $key], ['audience' => $aud, 'subject' => $subject, 'body' => $body, 'channels' => ['mail', 'database'], 'is_active' => true]);
        }
    }
}
