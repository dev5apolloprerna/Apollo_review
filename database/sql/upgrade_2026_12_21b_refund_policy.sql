-- Apollo Review, 21 December 2026 (second part): revised Refund and Cancellation Policy - no refund, because of the free trial.
-- Same result as: php artisan migrate --force --path=database/migrations/2026_12_21_000002_publish_revised_refund_policy.php. Use ONE of the two.
-- How to run: back up the database, open it in phpMyAdmin, then Import this file. Safe to run again (it adds the version only once).
-- It adds a NEW version of the policy and makes it the current one. Older versions are kept. Nobody is asked to accept it again.

SET @page = (SELECT `id` FROM `policy_pages` WHERE `slug` = 'refund-and-cancellation-policy' LIMIT 1);
SET @done = (SELECT COUNT(*) FROM `policy_versions` WHERE `policy_page_id` = @page AND `content` LIKE '%Because of this free trial%');

INSERT INTO `policy_versions` (`policy_page_id`, `version`, `content`, `effective_date`, `requires_reacceptance`, `created_at`, `updated_at`)
SELECT @page, (SELECT COALESCE(MAX(`version`), 0) + 1 FROM (SELECT `version` FROM `policy_versions` WHERE `policy_page_id` = @page) v), '<p><strong>No refund.</strong> Apollo Infotech gives every new business a <strong>free trial of 7 days</strong> of My AI Reviews, so you can try the Service fully before you pay. Because of this free trial, <strong>no payment is refunded</strong>. This policy is part of our <a href="/policies/terms-and-conditions">Terms and Conditions</a>. Please read it before you pay.</p>

<h2>1. Use the free trial first</h2>
<p>Please use the free trial to check that the Service suits your business: set up your business profile, questions and QR code, and collect feedback. Buy a plan only when you are satisfied.</p>

<h2>2. No refund on any purchase</h2>
<p>Once a payment is made, it is not refundable. This applies to:</p>
<ul>
<li>subscription plans, additional QR plans and renewals, including auto-renewal;</li>
<li>AI credit packs and WhatsApp message packages, whether used, partly used or unused;</li>
<li>printed acrylic stands, because each one is made with your own name, logo and QR code.</li>
</ul>
<p>There is no refund if you changed your mind, chose the wrong plan, did not use the Service, closed your account early, did not get a particular number of reviews, rating or search position, or had your account suspended for breaking our Terms.</p>

<h2>3. Cancelling a subscription</h2>
<ul>
<li>You can switch off auto-renewal at any time in My Subscriptions. Do this before the renewal date, because a renewal charge is not refunded.</li>
<li>After you cancel, your plan keeps working until the end of the period you paid for. The unused part is not refunded.</li>
</ul>

<h2>4. Acrylic stands</h2>
<p>Printed stands cannot be returned or exchanged. Please check the name, logo, QR code and artwork carefully before you approve printing. If a stand arrives damaged, contact us within 7 days of delivery with your order number and clear photos, and we will replace it (a replacement, not a refund).</p>

<h2>5. Payment errors</h2>
<p>If you were charged twice or charged the wrong amount for the same purchase, we return only the extra amount to the original payment method. This is a correction of a payment error, not a refund of a purchase. Nothing in this policy takes away a right that the law gives you.</p>

<h2>6. Purchases through a reseller</h2>
<p>The same policy applies to a plan bought through a reseller.</p>

<h2>7. Contact</h2>
<p>For a payment error or a damaged stand, use our <a href="/contact">Contact us page</a> or open a ticket in Help &amp; Support with your order or invoice number.</p>
<p>Apollo Infotech<br>Gujarat, India<br>Contact: <a href="/contact">Contact us page</a></p>
', CURDATE(), 0, NOW(), NOW()
FROM DUAL WHERE @page IS NOT NULL AND @done = 0;

UPDATE `policy_pages` SET `current_version_id` = (SELECT MAX(`id`) FROM (SELECT `id` FROM `policy_versions` WHERE `policy_page_id` = @page) x), `is_published` = 1, `updated_at` = NOW()
WHERE `id` = @page AND @done = 0;

INSERT INTO `migrations` (`migration`, `batch`)
SELECT s.* FROM (SELECT '2026_12_21_000002_publish_revised_refund_policy' AS m, (SELECT COALESCE(MAX(`batch`), 0) + 1 FROM `migrations`) AS b) s
WHERE NOT EXISTS (SELECT 1 FROM (SELECT `migration` FROM `migrations`) x WHERE x.`migration` = '2026_12_21_000002_publish_revised_refund_policy');
