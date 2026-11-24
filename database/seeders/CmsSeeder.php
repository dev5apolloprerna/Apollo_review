<?php

namespace Database\Seeders;

use App\Models\Faq;
use App\Models\Page;
use App\Models\PolicyPage;
use App\Models\PolicyVersion;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * CMS defaults. Policy texts are EDITABLE TEMPLATES that must be reviewed and approved by Apollo's legal advisor;
 * they are not claimed to be compliant as-is. No testimonials, customer counts or achievements are seeded.
 */
class CmsSeeder extends Seeder
{
    public function run(): void
    {
        Page::firstOrCreate(['key' => 'site'], ['content' => [
            'company' => 'Apollo Infotech', 'product' => 'Apollo Review', 'address' => 'Gujarat, India',
            'support_email' => 'support@example.com', 'support_phone' => '', 'social' => ['linkedin' => '', 'instagram' => '', 'facebook' => ''],
        ]]);
        Page::firstOrCreate(['key' => 'home'], ['content' => [
            'hero_title' => 'Turn Real Customer Experiences Into Meaningful Reviews With AI.',
            'hero_text' => 'Create intelligent customer questionnaires, generate AI-assisted review drafts and help customers share their genuine experiences using a simple QR code.',
            'how' => ['Register your business.', 'Add products and services.', 'Generate questions using AI.', 'Download and display your QR code.', 'Customers answer simple questions.', 'AI helps customers write their reviews.', 'Customers choose whether to publish their reviews on Google.'],
            'features' => ['AI-generated industry questions', 'Custom questionnaire builder', 'Multiple question types', 'AI review writing assistance', 'Multilingual support', 'Dynamic QR codes', 'Multiple business profiles', 'Multiple QR campaigns', 'Google review redirection', 'Feedback analytics', 'Subscription automation', 'GST tax invoices', 'Premium Acrylic Desk Stand'],
            'reseller_title' => 'Grow Your Business With the Apollo Review Partner Program.',
            'reseller_points' => ['Promote Apollo Review to businesses.', 'Onboard customers.', 'Earn eligible commissions.', 'Earn recurring renewal commissions where enabled.', 'Manage customer accounts from a dedicated reseller dashboard.'],
        ]]);
        Page::firstOrCreate(['key' => 'about'], ['title' => 'About Us', 'content' => ['body_html' => '<p>Apollo Review is a product of Apollo Infotech, Gujarat, India. We help businesses collect genuine feedback and make it easy for their customers to share honest reviews.</p>']]);
        Page::firstOrCreate(['key' => 'features'], ['title' => 'Features', 'content' => ['body_html' => '']]);
        Page::firstOrCreate(['key' => 'how_it_works'], ['title' => 'How It Works', 'content' => ['body_html' => '']]);
        Page::firstOrCreate(['key' => 'contact'], ['title' => 'Contact Us', 'content' => ['body_html' => '<p>Write to us and our team will respond within one business day.</p>']]);
        Page::firstOrCreate(['key' => 'reseller_program'], ['title' => 'Reseller Program', 'content' => [
            'intro_html' => '<p>Agencies, freelancers, IT and digital-marketing companies can partner with Apollo Infotech to offer Apollo Review to their clients.</p>',
            'benefits' => ['Dedicated partner dashboard', 'Unique referral link and QR', 'Commission on eligible sales and renewals (where enabled)', 'Ready-to-use marketing material'],
            'disclaimer' => 'Earnings depend entirely on your own sales. Apollo Infotech does not guarantee any income.',
        ]]);

        $policies = [
            ['Terms and Conditions', true, true, true], ['Privacy Policy', true, true, false], ['Refund and Cancellation Policy', false, false, true],
            ['Shipping and Delivery Policy', false, false, false], ['Subscription Policy', false, false, true], ['Auto-Renewal Policy', false, false, false],
            ['Acceptable Use Policy', false, false, false], ['AI Usage Disclaimer', false, false, false], ['Cookie Policy', false, false, false],
            ['Data Retention Policy', false, false, false], ['Account Deletion Policy', false, false, false], ['Contact and Grievance Information', false, false, false],
            ['Reseller Agreement', false, true, false], ['Reseller Terms and Conditions', false, true, false], ['Reseller Commission Policy', false, false, false],
            ['Reseller Payout Policy', false, false, false], ['Reseller Wallet and Wholesale Purchase Policy', false, false, false],
        ];
        foreach ($policies as $i => [$title, $signup, $resellerSignup, $checkout]) {
            $p = PolicyPage::firstOrCreate(['slug' => Str::slug($title)], ['title' => $title, 'require_customer_signup' => $signup, 'require_reseller_signup' => $resellerSignup, 'require_checkout' => $checkout, 'sort_order' => $i]);
            if (! $p->current_version_id) {
                $v = PolicyVersion::create(['policy_page_id' => $p->id, 'version' => 1, 'effective_date' => now()->toDateString(), 'content' =>
                    '<p><strong>Draft template — pending legal review.</strong> This '.e($title).' for Apollo Review (a product of Apollo Infotech, Gujarat, India) must be reviewed and approved by Apollo Infotech\'s legal advisor before publication. Replace this text from Admin → Policies.</p>']);
                $p->update(['current_version_id' => $v->id]);
            }
        }

        $faqs = [
            ['general', 'Does Apollo Review post reviews on Google for my customers?', 'No. Customers always review you themselves. Apollo Review helps them put their genuine experience into words; they choose whether to publish it and select their own star rating on Google.'],
            ['general', 'Can unhappy customers still leave a Google review?', 'Yes. Every customer can go directly to your Google review page at any time, whatever they answered. Apollo Review never filters out negative feedback.'],
            ['general', 'Will Apollo Review improve my Google ranking?', 'We do not guarantee any ranking or SEO outcome. Apollo Review makes it easier for real customers to share genuine feedback.'],
            ['general', 'Which languages are supported?', 'English, Hindi and Gujarati, with more languages planned.'],
            ['pricing', 'Are prices inclusive of GST?', 'Yes. All listed prices include applicable GST, and you receive a GST tax invoice for every purchase.'],
            ['pricing', 'What happens when my subscription expires?', 'AI drafting pauses, but your QR code, questions and data are kept and customers can still go directly to Google. Renew anytime to reactivate the same QR.'],
            ['reseller', 'How are commissions calculated?', 'Commissions are calculated on the eligible GST-exclusive sale value after discounts, after the customer\'s payment is verified, and are subject to the hold period and refund rules in the Reseller Commission Policy.'],
            ['reseller', 'Is any income guaranteed?', 'No. Earnings depend entirely on your own sales.'],
        ];
        foreach ($faqs as $i => [$aud, $q, $a]) {
            Faq::firstOrCreate(['question' => $q], ['answer' => $a, 'audience' => $aud, 'sort_order' => $i]);
        }
    }
}
