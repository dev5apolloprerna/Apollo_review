-- Apollo Review, 21 December 2026 (third part): all legal pages of the footer with full content and dynamic details.
-- Same result as: php artisan migrate --force --path=database/migrations/2026_12_21_000003_publish_dynamic_legal_policies.php. Use ONE of the two.
-- How to run: back up the database, open it in phpMyAdmin, then Import this file. Safe to run again (a page already showing this text is skipped).
-- Each page gets a NEW version; older versions are kept. Words like {{company}} are filled in on the website from
-- Admin -> Website CMS & Policies -> Site identity & footer and Admin -> System Settings.
-- Only the Reseller Agreement and Reseller Terms ask resellers to accept again (their content is new).

-- acceptable-use-policy
SET @page = (SELECT `id` FROM `policy_pages` WHERE `slug` = 'acceptable-use-policy' LIMIT 1);
SET @content = '<p>This policy sets out what you may and may not do when using {{product}}. It applies to businesses, their staff, resellers and anyone using the Service, and is part of our <a href="/policies/terms-and-conditions">Terms and Conditions</a>.</p>

<h2>1. Honest reviews only</h2>
<ul>
<li>Ask every customer for feedback, not only happy ones. Do not filter, hide or discourage unhappy customers from leaving a public review.</li>
<li>Never offer money, discounts, gifts or any other reward for a review or for a good rating.</li>
<li>Do not write reviews yourself, ask staff, friends or family to review your own business, or post reviews for a customer.</li>
<li>Follow the review rules of Google and of any other platform where reviews are posted. The customer must decide what to write and must post the review from their own account.</li>
</ul>

<h2>2. Use of AI drafts</h2>
<ul>
<li>AI drafts are only a writing aid based on the customer''s own answers. The customer must read, change and approve the text. Do not use the Service to produce fake, copied or bulk reviews.</li>
<li>Do not try to make the AI produce false, hateful, defamatory, sexual or unlawful content. See our <a href="/policies/ai-usage-disclaimer">AI Usage Disclaimer</a>.</li>
</ul>

<h2>3. WhatsApp and other messages</h2>
<ul>
<li>Send a review link on WhatsApp only to people who agreed to receive it, and only about a real visit or purchase.</li>
<li>Do not send spam or repeated messages. Anyone who replies STOP will not get further messages.</li>
<li>Follow WhatsApp''s Business and Commerce policies. Misuse can lead to the sending number being limited for everyone.</li>
</ul>

<h2>4. Your content and data</h2>
<ul>
<li>Upload only logos, names and text you have the right to use. Questions must not collect sensitive personal data (such as health, financial or identity numbers) unless the law allows it and the customer agrees.</li>
<li>Use customer feedback only to improve your business and reply to customers, and protect it as required by law.</li>
</ul>

<h2>5. Security and fair use</h2>
<ul>
<li>Keep your password and API keys secret. Do not share logins between businesses.</li>
<li>Do not try to break, overload, scrape, copy or reverse-engineer the Service, get around limits or plans, or access another account''s data.</li>
<li>Do not use the Service for anything unlawful, misleading or harmful.</li>
</ul>

<h2>6. What happens if this policy is broken</h2>
<p>We may remove content, pause WhatsApp sending, suspend or close the account, and report unlawful activity. Fees already paid are not refunded in such a case.</p>

<h2>7. Reporting misuse</h2>
<p>To report misuse, use our {{contact_page}} or write to {{email_link}}.</p>
';
SET @same = (SELECT COUNT(*) FROM `policy_pages` p JOIN `policy_versions` v ON v.`id` = p.`current_version_id` WHERE p.`id` = @page AND CAST(TRIM(v.`content`) AS BINARY) = CAST(TRIM(@content) AS BINARY));
INSERT INTO `policy_versions` (`policy_page_id`, `version`, `content`, `effective_date`, `requires_reacceptance`, `created_at`, `updated_at`)
SELECT @page, (SELECT COALESCE(MAX(`version`), 0) + 1 FROM (SELECT `version` FROM `policy_versions` WHERE `policy_page_id` = @page) v), @content, CURDATE(), 0, NOW(), NOW()
FROM DUAL WHERE @page IS NOT NULL AND @same = 0;
UPDATE `policy_pages` SET `current_version_id` = (SELECT MAX(`id`) FROM (SELECT `id` FROM `policy_versions` WHERE `policy_page_id` = @page) x), `is_published` = 1, `show_in_footer` = 1, `updated_at` = NOW()
WHERE `id` = @page AND @same = 0;
-- account-deletion-policy
SET @page = (SELECT `id` FROM `policy_pages` WHERE `slug` = 'account-deletion-policy' LIMIT 1);
SET @content = '<p>This policy explains how to delete a business profile or your whole {{product}} account, and what happens to your data.</p>

<h2>1. Deleting one business profile</h2>
<p>In <strong>Business Profiles</strong>, choose <strong>Delete</strong> on the business and type its name to confirm (or ask us through Help &amp; Support). It is deleted <strong>permanently</strong> together with its QR codes, questions, products and services, feedback, ratings, AI drafts and logo. Printed QR codes of that business then show "QR code no longer active".</p>

<h2>2. Deleting your whole account</h2>
<ul>
<li>The account owner can request deletion in <strong>Profile &amp; Password → Delete account</strong>, or by writing to {{email_link}} from the account''s email address.</li>
<li>We may contact you to confirm the request. We complete it within 30 days.</li>
<li>All business profiles are deleted permanently as described above, every login of the account is disabled, and any auto-renewal is stopped.</li>
</ul>

<h2>3. What we keep</h2>
<p>Orders, invoices, payments, credit notes and reseller commissions are kept as required by tax law, with the account marked as deleted. See our <a href="/policies/data-retention-policy">Data Retention Policy</a>.</p>

<h2>4. Before you delete</h2>
<ul>
<li>Download any reports or invoices you need; deleted feedback cannot be recovered.</li>
<li>Time left on a paid plan is not refunded (see our <a href="/policies/refund-and-cancellation-policy">Refund and Cancellation Policy</a>).</li>
<li>Reviews already posted on Google by your customers are on Google and are not affected; only the customer or Google can remove them.</li>
</ul>

<h2>5. Resellers</h2>
<p>To close a reseller account, contact us. Earned commission is handled as explained in the <a href="/policies/reseller-payout-policy">Reseller Payout Policy</a>.</p>

<h2>6. Contact</h2>
<p>{{contact_block}}</p>
';
SET @same = (SELECT COUNT(*) FROM `policy_pages` p JOIN `policy_versions` v ON v.`id` = p.`current_version_id` WHERE p.`id` = @page AND CAST(TRIM(v.`content`) AS BINARY) = CAST(TRIM(@content) AS BINARY));
INSERT INTO `policy_versions` (`policy_page_id`, `version`, `content`, `effective_date`, `requires_reacceptance`, `created_at`, `updated_at`)
SELECT @page, (SELECT COALESCE(MAX(`version`), 0) + 1 FROM (SELECT `version` FROM `policy_versions` WHERE `policy_page_id` = @page) v), @content, CURDATE(), 0, NOW(), NOW()
FROM DUAL WHERE @page IS NOT NULL AND @same = 0;
UPDATE `policy_pages` SET `current_version_id` = (SELECT MAX(`id`) FROM (SELECT `id` FROM `policy_versions` WHERE `policy_page_id` = @page) x), `is_published` = 1, `show_in_footer` = 1, `updated_at` = NOW()
WHERE `id` = @page AND @same = 0;
-- ai-usage-disclaimer
SET @page = (SELECT `id` FROM `policy_pages` WHERE `slug` = 'ai-usage-disclaimer' LIMIT 1);
SET @content = '<p>{{product}} uses artificial intelligence (AI) to help businesses and their customers. This disclaimer explains what the AI does and what it does not do.</p>

<h2>1. What the AI is used for</h2>
<ul>
<li><strong>Questions:</strong> suggesting feedback questions for a business, based on its industry, products and services.</li>
<li><strong>Review drafts:</strong> turning a customer''s own star rating and answers into a short draft review, which the customer can edit or regenerate.</li>
<li><strong>Replies:</strong> suggesting replies a business can send to reviews.</li>
</ul>

<h2>2. The customer decides</h2>
<ul>
<li>A draft is only a suggestion. The customer must read it, change anything that is not true or not in their words, and decide whether to post it.</li>
<li>Only the customer posts a review, from their own Google account. {{company}} never posts reviews on anyone''s behalf.</li>
<li><strong>AI review generation will not be fetched by Google.</strong> Drafts stay in our system; the pages that create them are marked so that search engines do not read or list them. Google only sees a review if the customer posts it.</li>
</ul>

<h2>3. Limits of AI</h2>
<ul>
<li>AI can make mistakes, misunderstand an answer or produce text that is not accurate. Always check it before using it.</li>
<li>We do not promise any number of reviews, any rating, or any position in Google search or Maps.</li>
<li>The number of AI drafts and regenerations depends on the plan and the free trial.</li>
</ul>

<h2>4. Data used by the AI</h2>
<ul>
<li>To create a draft, we send the business details and the customer''s answers to our AI provider through its business API. We do not send passwords or payment details.</li>
<li>Customers should not type personal or sensitive information (such as phone numbers, health or financial details) into free-text answers.</li>
<li>More details are in our <a href="/policies/privacy-policy">Privacy Policy</a>.</li>
</ul>

<h2>5. Responsible use</h2>
<p>Using AI to create fake, misleading or rewarded reviews is not allowed; see our <a href="/policies/acceptable-use-policy">Acceptable Use Policy</a>.</p>

<h2>6. Contact</h2>
<p>Questions about AI use: {{email_link}}.</p>
';
SET @same = (SELECT COUNT(*) FROM `policy_pages` p JOIN `policy_versions` v ON v.`id` = p.`current_version_id` WHERE p.`id` = @page AND CAST(TRIM(v.`content`) AS BINARY) = CAST(TRIM(@content) AS BINARY));
INSERT INTO `policy_versions` (`policy_page_id`, `version`, `content`, `effective_date`, `requires_reacceptance`, `created_at`, `updated_at`)
SELECT @page, (SELECT COALESCE(MAX(`version`), 0) + 1 FROM (SELECT `version` FROM `policy_versions` WHERE `policy_page_id` = @page) v), @content, CURDATE(), 0, NOW(), NOW()
FROM DUAL WHERE @page IS NOT NULL AND @same = 0;
UPDATE `policy_pages` SET `current_version_id` = (SELECT MAX(`id`) FROM (SELECT `id` FROM `policy_versions` WHERE `policy_page_id` = @page) x), `is_published` = 1, `show_in_footer` = 1, `updated_at` = NOW()
WHERE `id` = @page AND @same = 0;
-- auto-renewal-policy
SET @page = (SELECT `id` FROM `policy_pages` WHERE `slug` = 'auto-renewal-policy' LIMIT 1);
SET @content = '<p>Auto-renewal lets a plan on {{product}} renew by itself, so your QR code keeps working without a break. It is optional. This policy is part of our <a href="/policies/terms-and-conditions">Terms and Conditions</a> and <a href="/policies/subscription-policy">Subscription Policy</a>.</p>

<h2>1. Switching it on</h2>
<ul>
<li>At checkout, for plans that allow it, you can choose auto-renewal and authorise a card or UPI mandate with our payment partner, Razorpay. We never see or store your full card details.</li>
<li>By switching it on, you authorise {{company}} to charge the renewal amount shown at checkout at the end of each term, until you switch it off.</li>
</ul>

<h2>2. How renewal works</h2>
<ul>
<li>We remind you by email {{reminder_days}} days before each renewal.</li>
<li>On the renewal date, the plan''s renewal price is charged and the plan is extended for another term. A tax invoice is emailed to you.</li>
<li>An introductory plan may renew as a regular plan at its regular price; this is shown at checkout.</li>
<li>A mandate allows a limited number of renewals; after that, you are asked to authorise it again.</li>
</ul>

<h2>3. If a renewal payment fails</h2>
<p>If the charge fails, your plan stays active for a grace period of {{grace_days}} days, so you can update the payment method or pay the renewal from <strong>My Subscriptions</strong>. If it is not paid by then, the plan ends and the QR code stops collecting new feedback.</p>

<h2>4. Switching it off</h2>
<ul>
<li>Switch off auto-renewal at any time in <strong>My Subscriptions</strong>. You can also cancel the mandate from your bank or UPI app.</li>
<li>Do this before the renewal date. The plan keeps working until the end of the term you already paid for.</li>
<li>A renewal that was already charged is not refunded (see our <a href="/policies/refund-and-cancellation-policy">Refund and Cancellation Policy</a>). If you were charged twice, we return the extra amount.</li>
</ul>

<h2>5. Contact</h2>
<p>{{contact_block}}</p>
';
SET @same = (SELECT COUNT(*) FROM `policy_pages` p JOIN `policy_versions` v ON v.`id` = p.`current_version_id` WHERE p.`id` = @page AND CAST(TRIM(v.`content`) AS BINARY) = CAST(TRIM(@content) AS BINARY));
INSERT INTO `policy_versions` (`policy_page_id`, `version`, `content`, `effective_date`, `requires_reacceptance`, `created_at`, `updated_at`)
SELECT @page, (SELECT COALESCE(MAX(`version`), 0) + 1 FROM (SELECT `version` FROM `policy_versions` WHERE `policy_page_id` = @page) v), @content, CURDATE(), 0, NOW(), NOW()
FROM DUAL WHERE @page IS NOT NULL AND @same = 0;
UPDATE `policy_pages` SET `current_version_id` = (SELECT MAX(`id`) FROM (SELECT `id` FROM `policy_versions` WHERE `policy_page_id` = @page) x), `is_published` = 1, `show_in_footer` = 1, `updated_at` = NOW()
WHERE `id` = @page AND @same = 0;
-- contact-and-grievance-information
SET @page = (SELECT `id` FROM `policy_pages` WHERE `slug` = 'contact-and-grievance-information' LIMIT 1);
SET @content = '<p>We want to resolve every question and complaint about {{product}} quickly and fairly.</p>

<h2>1. Contact details</h2>
<p>{{contact_block}}<br>Website: {{website_link}}</p>
<p>Signed-in businesses and resellers can also open a ticket in <strong>Help &amp; Support</strong>, which lets you follow every reply in one place.</p>

<h2>2. Grievance Officer</h2>
<p>In line with the Information Technology Act, 2000, the rules made under it and the Consumer Protection (E-Commerce) Rules, 2020, complaints can be sent to our Grievance Officer:</p>
<p><strong>{{grievance_officer}}</strong><br>{{company}}, {{address}}<br>Email: {{email_link}}</p>

<h2>3. How complaints are handled</h2>
<ol>
<li>Send your complaint with your name, registered email or mobile number, and any order, invoice or ticket number.</li>
<li>We acknowledge it within 48 hours.</li>
<li>We aim to resolve it within one month and tell you the outcome.</li>
</ol>

<h2>4. Reviews and content on Google</h2>
<p>Reviews are posted by customers on Google, not by us. For a review on Google, use Google''s own reporting tools; we can help a business with the steps.</p>
';
SET @same = (SELECT COUNT(*) FROM `policy_pages` p JOIN `policy_versions` v ON v.`id` = p.`current_version_id` WHERE p.`id` = @page AND CAST(TRIM(v.`content`) AS BINARY) = CAST(TRIM(@content) AS BINARY));
INSERT INTO `policy_versions` (`policy_page_id`, `version`, `content`, `effective_date`, `requires_reacceptance`, `created_at`, `updated_at`)
SELECT @page, (SELECT COALESCE(MAX(`version`), 0) + 1 FROM (SELECT `version` FROM `policy_versions` WHERE `policy_page_id` = @page) v), @content, CURDATE(), 0, NOW(), NOW()
FROM DUAL WHERE @page IS NOT NULL AND @same = 0;
UPDATE `policy_pages` SET `current_version_id` = (SELECT MAX(`id`) FROM (SELECT `id` FROM `policy_versions` WHERE `policy_page_id` = @page) x), `is_published` = 1, `show_in_footer` = 1, `updated_at` = NOW()
WHERE `id` = @page AND @same = 0;
-- cookie-policy
SET @page = (SELECT `id` FROM `policy_pages` WHERE `slug` = 'cookie-policy' LIMIT 1);
SET @content = '<p>This policy explains the cookies used on {{website_link}} and in {{product}}. A cookie is a small file a website stores in your browser.</p>

<h2>1. Cookies we use</h2>
<p>We use only cookies that are needed for the website and the Service to work, plus one cookie for our reseller programme. We do <strong>not</strong> use advertising cookies.</p>
<ul>
<li><strong>Login session:</strong> keeps you signed in. The business portal, the reseller portal and the admin panel each use their own session cookie, which ends when you log out or after a period of no activity.</li>
<li><strong>Security:</strong> a cookie that protects forms against misuse (cross-site request forgery).</li>
<li><strong>Remember me:</strong> only if you tick "remember me" when signing in, so you stay signed in on that device.</li>
<li><strong>Reseller referral:</strong> if you open a reseller''s referral link, we remember that reseller''s code for {{referral_days}} days, so your signup is linked to them. It contains only the reseller''s code.</li>
</ul>

<h2>2. Cookies of other services</h2>
<ul>
<li><strong>Payments:</strong> Razorpay may set its own cookies in the payment window to process the payment securely and prevent fraud.</li>
<li><strong>Google sign-in:</strong> if you choose "Continue with Google", Google may set its own cookies.</li>
<li><strong>Fonts and libraries:</strong> some pages load fonts or scripts from other providers, who receive your IP address to deliver them.</li>
</ul>
<p>These providers'' own policies apply to their cookies.</p>

<h2>3. Managing cookies</h2>
<p>You can block or delete cookies in your browser settings. If you block essential cookies, you will not be able to sign in or pay.</p>

<h2>4. Contact</h2>
<p>Questions: {{email_link}}. See also our <a href="/policies/privacy-policy">Privacy Policy</a>.</p>
';
SET @same = (SELECT COUNT(*) FROM `policy_pages` p JOIN `policy_versions` v ON v.`id` = p.`current_version_id` WHERE p.`id` = @page AND CAST(TRIM(v.`content`) AS BINARY) = CAST(TRIM(@content) AS BINARY));
INSERT INTO `policy_versions` (`policy_page_id`, `version`, `content`, `effective_date`, `requires_reacceptance`, `created_at`, `updated_at`)
SELECT @page, (SELECT COALESCE(MAX(`version`), 0) + 1 FROM (SELECT `version` FROM `policy_versions` WHERE `policy_page_id` = @page) v), @content, CURDATE(), 0, NOW(), NOW()
FROM DUAL WHERE @page IS NOT NULL AND @same = 0;
UPDATE `policy_pages` SET `current_version_id` = (SELECT MAX(`id`) FROM (SELECT `id` FROM `policy_versions` WHERE `policy_page_id` = @page) x), `is_published` = 1, `show_in_footer` = 1, `updated_at` = NOW()
WHERE `id` = @page AND @same = 0;
-- data-retention-policy
SET @page = (SELECT `id` FROM `policy_pages` WHERE `slug` = 'data-retention-policy' LIMIT 1);
SET @content = '<p>This policy explains how long {{company}} keeps the information held in {{product}}, and when it is deleted. It supports our <a href="/policies/privacy-policy">Privacy Policy</a>.</p>

<h2>1. How long we keep data</h2>
<table>
<thead><tr><th>Information</th><th>How long it is kept</th></tr></thead>
<tbody>
<tr><td>Account details (name, email, mobile, business name)</td><td>While the account is active. When the account is deleted, login is disabled and the account is kept only as a closed record linked to its invoices.</td></tr>
<tr><td>Business profiles, QR campaigns, questions, logos</td><td>Until the business profile or the account is deleted.</td></tr>
<tr><td>Completed customer feedback, ratings, AI review drafts</td><td>Until the business profile they belong to is deleted.</td></tr>
<tr><td>Unfinished feedback (a customer started but did not submit)</td><td>Deleted automatically after {{retention_days}} days.</td></tr>
<tr><td>WhatsApp clients and messages</td><td>Until the business profile or account is deleted. A STOP reply is kept so that the person is not messaged again.</td></tr>
<tr><td>Email and message logs</td><td>Deleted automatically after 180 days.</td></tr>
<tr><td>Report exports</td><td>Download links expire; the files are then deleted.</td></tr>
<tr><td>Orders, invoices, payments, credit notes, refunds, reseller commissions and payouts</td><td>For as long as Indian tax and accounting laws require (usually 8 years), even after the account is deleted.</td></tr>
<tr><td>Security and audit logs</td><td>As long as needed to protect the Service and meet legal duties.</td></tr>
</tbody>
</table>

<h2>2. Backups</h2>
<p>Deleted data may remain in secure backups for a short time until those backups are replaced in the normal cycle. Backups are not used for any other purpose.</p>

<h2>3. Deleting data earlier</h2>
<p>You can delete a business profile, or ask us to delete your whole account, as explained in our <a href="/policies/account-deletion-policy">Account Deletion Policy</a>. A customer who wants their feedback removed can ask the business, or contact us.</p>

<h2>4. Contact</h2>
<p>{{contact_block}}</p>
';
SET @same = (SELECT COUNT(*) FROM `policy_pages` p JOIN `policy_versions` v ON v.`id` = p.`current_version_id` WHERE p.`id` = @page AND CAST(TRIM(v.`content`) AS BINARY) = CAST(TRIM(@content) AS BINARY));
INSERT INTO `policy_versions` (`policy_page_id`, `version`, `content`, `effective_date`, `requires_reacceptance`, `created_at`, `updated_at`)
SELECT @page, (SELECT COALESCE(MAX(`version`), 0) + 1 FROM (SELECT `version` FROM `policy_versions` WHERE `policy_page_id` = @page) v), @content, CURDATE(), 0, NOW(), NOW()
FROM DUAL WHERE @page IS NOT NULL AND @same = 0;
UPDATE `policy_pages` SET `current_version_id` = (SELECT MAX(`id`) FROM (SELECT `id` FROM `policy_versions` WHERE `policy_page_id` = @page) x), `is_published` = 1, `show_in_footer` = 1, `updated_at` = NOW()
WHERE `id` = @page AND @same = 0;
-- privacy-policy
SET @page = (SELECT `id` FROM `policy_pages` WHERE `slug` = 'privacy-policy' LIMIT 1);
SET @content = '<p>This Privacy Policy explains how {{company}} ("we", "us", "our") collects, uses, stores, shares and deletes information when you use {{product}} at {{website_link}} (the "Service"). {{product}} helps business owners read the Google reviews of their Google Business Profiles, draft replies with AI, and post the replies they approve.</p>

<h2>1. Information we collect</h2>
<h3>a) Information from Google Sign-In</h3>
<p>When you sign in with Google we receive your Google account ID, name, email address and profile photo URL (the <code>openid</code>, <code>email</code> and <code>profile</code> scopes). We use these to create your account, sign you in and show who is signed in.</p>

<h3>b) Information from the Google Business Profile API</h3>
<p>With your permission we use the Google Business Profile API with the <code>https://www.googleapis.com/auth/business.manage</code> scope. Through it we access:</p>
<ul>
    <li>The Business Profile accounts and locations you manage: business name, address, primary category, website, Place ID and Google Maps link.</li>
    <li>Reviews of the locations you choose to manage: reviewer display name and profile photo URL (as published on Google), star rating, review text, review dates, and any existing owner reply.</li>
    <li>Average rating and total review count for those locations.</li>
</ul>
<p>We use this scope only to list your business profiles, read their reviews, and post, update or delete an owner reply <strong>when you click to do so</strong>. We never change your business information, and we never post a reply without your action.</p>

<h3>c) OAuth tokens</h3>
<p>Google gives us an access token and a refresh token so the Service can keep working without asking you to sign in every hour. Both tokens are <strong>encrypted (AES-256) before they are stored in our database</strong> and are never shown in the app, sent to any third party or used for any other purpose. We also store the token expiry time and the list of permissions you granted.</p>

<h3>d) Information you enter</h3>
<p>Reply settings for each business profile (SEO keywords, tone, signature), AI-drafted replies, replies you edit and post, and an activity log of drafts generated and replies posted or deleted.</p>

<h3>e) Technical information</h3>
<p>Session data needed to keep you signed in, including your IP address and browser user agent, and standard server and error logs.</p>

<h3>WhatsApp review requests</h3>
<p>When a business shares its review link, it gives us its client''s name and mobile number. We store them with the date, the link type, the delivery status and whether the link was opened, and send them to Meta (WhatsApp) to deliver the message. The business can delete a client at any time. A client can reply STOP to receive no more messages; we keep the number only to respect that request.</p>

<h2>2. How we use information</h2>
<ul>
    <li>To sign you in and keep your account secure.</li>
    <li>To show your business profiles and reviews inside the Service.</li>
    <li>To draft reply suggestions with AI when you click "Generate".</li>
    <li>To post, update or delete replies on Google when you click to do so.</li>
    <li>To keep your connection to Google working by refreshing the access token.</li>
    <li>To troubleshoot errors, prevent abuse and comply with the law.</li>
</ul>
<p>We do not use your information for advertising, we do not sell it, and we do not build user profiles for any purpose other than providing the Service.</p>

<h2>3. AI reply drafts (OpenAI)</h2>
<p>When you ask for an AI draft, we send the following to OpenAI''s API so it can write a suggested reply: the review text, star rating and reviewer display name, the business name, category and address, and your reply settings (keywords, tone, signature, and any extra instruction you type). We do not send your OAuth tokens, your email address or any other account data. OpenAI processes this data as our service provider under its API terms; according to OpenAI''s API data policy, data sent through the API is not used to train OpenAI''s models by default and may be kept by OpenAI for a limited time (up to 30 days) for abuse monitoring. A draft is only a suggestion: nothing is posted to Google until you review it and click "Post reply".</p>

<h2>4. Google API Services User Data Policy and Limited Use</h2>
<blockquote><p>{{product}}'' use and transfer to any other app of information received from Google APIs will adhere to the <a href="https://developers.google.com/terms/api-services-user-data-policy" target="_blank" rel="noreferrer noopener">Google API Services User Data Policy</a>, including the Limited Use requirements.</p></blockquote>
<p>In particular:</p>
<ul>
    <li>We use Google user data only to provide and improve the user-facing features of the Service described in this policy.</li>
    <li>We transfer Google user data to others only as needed to provide those features (for example, review text to OpenAI to draft a reply you asked for), to comply with applicable law, or as part of a merger or acquisition with notice to you.</li>
    <li>We do not use or transfer Google user data for serving advertisements, including retargeting, personalised or interest-based advertising.</li>
    <li>We do not sell Google user data, and we do not use it to determine credit-worthiness or for lending purposes.</li>
    <li>We do not allow humans to read Google user data unless you give us explicit permission (for example, when you ask for support), it is necessary for security purposes such as investigating abuse, or it is required to comply with law.</li>
    <li>We do not use Google user data to develop, improve or train generalised artificial intelligence or machine learning models, and we do not allow our AI provider to do so.</li>
</ul>

<h2>5. How we share information</h2>
<p>We share information only with:</p>
<ul>
    <li><strong>Google</strong>, to read your business profiles and reviews and to post the replies you approve.</li>
    <li><strong>OpenAI</strong>, to draft reply suggestions as described in section 3.</li>
    <li><strong>Our hosting provider</strong>, which stores the Service''s database and files on our behalf.</li>
    <li><strong>Authorities</strong>, when required by law, court order or to protect the rights, safety and security of our users or the Service.</li>
</ul>

<h2>6. Storage and security</h2>
<p>All traffic to the Service uses HTTPS. OAuth access and refresh tokens are encrypted at rest with an application key that is kept outside the database. Access to the server and database is limited to authorised administrators. No method of transmission or storage is completely secure, but we take reasonable measures to protect your information.</p>

<h2>7. Data retention</h2>
<ul>
    <li>We keep your account data, connected Google accounts, business profiles, reviews, drafts and reply settings for as long as your account is active.</li>
    <li>Review data is refreshed from Google each time you sync, so it reflects what is currently on Google.</li>
    <li>If you disconnect a Google account in the Service, its tokens, business profiles and saved reviews are deleted immediately.</li>
    <li>If you delete your account, all of your data and tokens are deleted immediately from our live database (see section 8). Copies in server backups are overwritten within 30 days.</li>
    <li>Server and error logs are kept for up to 30 days.</li>
    <li>If an account is inactive for 12 months, we may delete it and all related data.</li>
</ul>

<h2>8. Your choices: revoke access or delete your account</h2>
<h3>Delete my account</h3>
<p>Sign in and open <strong>Account → Delete my account</strong>. This immediately:</p>
<ul>
    <li>revokes the Service''s access tokens with Google for every connected Google account,</li>
    <li>deletes all stored access and refresh tokens,</li>
    <li>deletes your user account, connected Google accounts, business profiles, saved reviews, AI drafts, reply settings and activity logs, and</li>
    <li>signs you out of all sessions.</li>
</ul>
<p>Replies you already posted on Google stay on Google, because they are part of your public Business Profile. You can delete them on Google, or delete them in the Service before deleting your account. If you cannot sign in, email us at {{email_link}} from the email address of your Google account and we will delete your data within 30 days.</p>

<h3>Revoke Google access</h3>
<p>You can remove {{product}}'' access to your Google account at any time at <a href="https://myaccount.google.com/permissions" target="_blank" rel="noreferrer noopener">https://myaccount.google.com/permissions</a>. After you revoke access the Service can no longer read your reviews or post replies. Revoking access does not delete the data already stored with us; use "Delete my account" for that.</p>

<h3>Other rights</h3>
<p>You may ask us for a copy of your information, ask us to correct it, or withdraw your consent at any time by emailing {{email_link}}. We will respond within 30 days.</p>

<h2>9. Cookies</h2>
<p>We use only essential cookies: a session cookie to keep you signed in, a security (CSRF) cookie, and an optional "remember me" cookie. We do not use advertising or analytics cookies. The Google sign-in button loads Google''s script from accounts.google.com, which is governed by <a href="https://policies.google.com/privacy" target="_blank" rel="noreferrer noopener">Google''s Privacy Policy</a>.</p>

<h2>10. International processing</h2>
<p>Your information may be processed in countries other than your own, including the country where our servers are hosted and the United States (where Google and OpenAI process data). We rely on these providers'' safeguards for such transfers.</p>

<h2>11. Children</h2>
<p>The Service is meant for businesses and is not directed to anyone under 18. We do not knowingly collect data from children.</p>

<h2>12. Changes to this policy</h2>
<p>We may update this policy. We will change the effective date above and, for material changes, notify you in the Service or by email before the change applies.</p>

<h2>13. Contact us</h2>
<p>{{company}}<br>
    {{address}}<br>
    Email: {{email_link}}<br>
    Website: {{website_link}}</p>

<p>See also our <a href="/policies/terms-and-conditions">Terms of Service</a>.</p>
';
SET @same = (SELECT COUNT(*) FROM `policy_pages` p JOIN `policy_versions` v ON v.`id` = p.`current_version_id` WHERE p.`id` = @page AND CAST(TRIM(v.`content`) AS BINARY) = CAST(TRIM(@content) AS BINARY));
INSERT INTO `policy_versions` (`policy_page_id`, `version`, `content`, `effective_date`, `requires_reacceptance`, `created_at`, `updated_at`)
SELECT @page, (SELECT COALESCE(MAX(`version`), 0) + 1 FROM (SELECT `version` FROM `policy_versions` WHERE `policy_page_id` = @page) v), @content, CURDATE(), 0, NOW(), NOW()
FROM DUAL WHERE @page IS NOT NULL AND @same = 0;
UPDATE `policy_pages` SET `current_version_id` = (SELECT MAX(`id`) FROM (SELECT `id` FROM `policy_versions` WHERE `policy_page_id` = @page) x), `is_published` = 1, `show_in_footer` = 1, `updated_at` = NOW()
WHERE `id` = @page AND @same = 0;
-- refund-and-cancellation-policy
SET @page = (SELECT `id` FROM `policy_pages` WHERE `slug` = 'refund-and-cancellation-policy' LIMIT 1);
SET @content = '<p><strong>No refund.</strong> {{company}} gives every new business a <strong>free trial of {{trial_days}} days</strong> of {{product}}, so you can try the Service fully before you pay. Because of this free trial, <strong>no payment is refunded</strong>. This policy is part of our <a href="/policies/terms-and-conditions">Terms and Conditions</a>. Please read it before you pay.</p>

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
<p>{{contact_block}}</p>
';
SET @same = (SELECT COUNT(*) FROM `policy_pages` p JOIN `policy_versions` v ON v.`id` = p.`current_version_id` WHERE p.`id` = @page AND CAST(TRIM(v.`content`) AS BINARY) = CAST(TRIM(@content) AS BINARY));
INSERT INTO `policy_versions` (`policy_page_id`, `version`, `content`, `effective_date`, `requires_reacceptance`, `created_at`, `updated_at`)
SELECT @page, (SELECT COALESCE(MAX(`version`), 0) + 1 FROM (SELECT `version` FROM `policy_versions` WHERE `policy_page_id` = @page) v), @content, CURDATE(), 0, NOW(), NOW()
FROM DUAL WHERE @page IS NOT NULL AND @same = 0;
UPDATE `policy_pages` SET `current_version_id` = (SELECT MAX(`id`) FROM (SELECT `id` FROM `policy_versions` WHERE `policy_page_id` = @page) x), `is_published` = 1, `show_in_footer` = 1, `updated_at` = NOW()
WHERE `id` = @page AND @same = 0;
-- reseller-agreement
SET @page = (SELECT `id` FROM `policy_pages` WHERE `slug` = 'reseller-agreement' LIMIT 1);
SET @content = '<p>This Reseller Agreement is between {{company}} ("we", "us") and the business or person appointed as a reseller of {{product}} ("you"). It applies together with the <a href="/policies/reseller-terms-and-conditions">Reseller Terms and Conditions</a>, the <a href="/policies/reseller-commission-policy">Reseller Commission Policy</a>, the <a href="/policies/reseller-payout-policy">Reseller Payout Policy</a> and, if the wallet is switched on for you, the <a href="/policies/reseller-wallet-and-wholesale-purchase-policy">Reseller Wallet and Wholesale Purchase Policy</a>. You accept it when you first sign in to the reseller portal.</p>

<h2>1. Appointment</h2>
<ul>
<li>Resellers are appointed only by us; there is no public sign-up. Your account, commercial terms and enabled features (commission, product discounts, wallet) are set by us and shown in your portal.</li>
<li>The appointment is non-exclusive and has no fixed territory. You act as an independent business, not as our employee, agent or partner, and you may not sign contracts or make promises in our name.</li>
</ul>

<h2>2. What you do</h2>
<ul>
<li>Introduce businesses to {{product}} through your referral link, QR code or referral code, or add them yourself in the portal.</li>
<li>Help your customers set up their business profile, questions and QR code, and pay for plans on their behalf if you wish.</li>
<li>Describe the Service honestly, using our current prices and our marketing materials. Never promise reviews, ratings or search positions, and never suggest fake or rewarded reviews.</li>
</ul>

<h2>3. Customers linked to you</h2>
<ul>
<li>A business is linked to you when it signs up with your referral link (remembered for {{referral_days}} days) or code, or when you add it. It stays linked {{attribution}}, unless we move it after a valid request or a breach.</li>
<li>A business can be linked to only one reseller. You may not add yourself or your own business as a customer.</li>
<li>Customers contract with us for the Service; our Terms, Privacy Policy and Refund Policy apply to them.</li>
</ul>

<h2>4. Earnings and payments</h2>
<p>You earn commission and receive payouts as set out in the Reseller Commission Policy and Reseller Payout Policy. Product discounts you get when paying for a customer, and wallet / wholesale prices if enabled, are shown in <strong>My Prices &amp; Discounts</strong>.</p>

<h2>5. Data protection and confidentiality</h2>
<ul>
<li>Use customer data you see in the portal only to serve that customer, keep it secure, and follow applicable data protection law.</li>
<li>Keep our non-public prices, terms and systems confidential.</li>
</ul>

<h2>6. Brand</h2>
<p>You may use our name and logo only as provided in Marketing Materials and only to promote {{product}}. You may not register domains, social accounts or ads that could be mistaken for ours.</p>

<h2>7. Term, suspension and ending</h2>
<ul>
<li>This agreement continues until either side ends it with 30 days'' written notice.</li>
<li>We may suspend or end it immediately for a breach, misleading selling, fake reviews, fraud or unlawful conduct.</li>
<li>After it ends, available commission earned before the end is paid under the Payout Policy, unless the ending was for fraud or serious breach. Commission on later refunds is reversed.</li>
</ul>

<h2>8. Liability and law</h2>
<p>To the extent the law allows, neither side is liable for indirect losses, and our total liability is limited to the commission paid to you in the previous three months. This agreement is governed by the laws of India, and the courts in Gujarat have jurisdiction.</p>

<h2>9. Changes and contact</h2>
<p>We may update this agreement; you will be asked to accept a new version in the portal before you continue. Contact: {{contact_block}}</p>
';
SET @same = (SELECT COUNT(*) FROM `policy_pages` p JOIN `policy_versions` v ON v.`id` = p.`current_version_id` WHERE p.`id` = @page AND CAST(TRIM(v.`content`) AS BINARY) = CAST(TRIM(@content) AS BINARY));
INSERT INTO `policy_versions` (`policy_page_id`, `version`, `content`, `effective_date`, `requires_reacceptance`, `created_at`, `updated_at`)
SELECT @page, (SELECT COALESCE(MAX(`version`), 0) + 1 FROM (SELECT `version` FROM `policy_versions` WHERE `policy_page_id` = @page) v), @content, CURDATE(), 1, NOW(), NOW()
FROM DUAL WHERE @page IS NOT NULL AND @same = 0;
UPDATE `policy_pages` SET `current_version_id` = (SELECT MAX(`id`) FROM (SELECT `id` FROM `policy_versions` WHERE `policy_page_id` = @page) x), `is_published` = 1, `show_in_footer` = 1, `updated_at` = NOW()
WHERE `id` = @page AND @same = 0;
-- reseller-commission-policy
SET @page = (SELECT `id` FROM `policy_pages` WHERE `slug` = 'reseller-commission-policy' LIMIT 1);
SET @content = '<p>This policy explains how resellers of {{product}} earn commission. It applies to resellers with commission switched on and is part of the <a href="/policies/reseller-agreement">Reseller Agreement</a>.</p>

<h2>1. What earns commission</h2>
<ul>
<li>Paid orders of businesses linked to you: new subscription plans, additional QR plans, AI credit packs, WhatsApp message packages and acrylic stands, as set in your commission rules.</li>
<li>Renewals, if renewal commission is switched on for you.</li>
<li>Orders paid from your reseller wallet {{wallet_commission}}.</li>
<li>Free trials, free (complimentary) plans, orders of your own business and unpaid or failed orders do not earn commission.</li>
</ul>

<h2>2. How it is calculated</h2>
<ul>
<li>Each commission rule is either a percentage of the taxable value of the item (the price without GST) or a fixed amount per unit. A rule may be general or set only for you, for one product or plan.</li>
<li>Where a rule says so, payment gateway fees are deducted from the amount commission is calculated on.</li>
<li>Your current rules are shown in <strong>My Prices &amp; Discounts</strong>. A change of rule applies only to orders paid after the change.</li>
</ul>

<h2>3. When it can be paid</h2>
<ol>
<li><strong>Pending:</strong> every new commission is held for {{hold_days}} days after payment.</li>
<li><strong>Available:</strong> after the hold period it becomes available for payout (some may need our approval first).</li>
<li><strong>On hold:</strong> we may hold a commission while we check a complaint, refund or suspected misuse.</li>
<li><strong>Paid:</strong> once included in a payout.</li>
</ol>

<h2>4. Refunds and reversals</h2>
<p>If an order is refunded, its commission is reversed. If that commission was already paid, the amount is deducted from your next available commission.</p>

<h2>5. Statements</h2>
<p>Every commission is listed in <strong>Commissions</strong>, with the order, amount and status. You can download a commission statement at any time.</p>

<h2>6. Payout</h2>
<p>Available commission is paid as explained in the <a href="/policies/reseller-payout-policy">Reseller Payout Policy</a>.</p>
';
SET @same = (SELECT COUNT(*) FROM `policy_pages` p JOIN `policy_versions` v ON v.`id` = p.`current_version_id` WHERE p.`id` = @page AND CAST(TRIM(v.`content`) AS BINARY) = CAST(TRIM(@content) AS BINARY));
INSERT INTO `policy_versions` (`policy_page_id`, `version`, `content`, `effective_date`, `requires_reacceptance`, `created_at`, `updated_at`)
SELECT @page, (SELECT COALESCE(MAX(`version`), 0) + 1 FROM (SELECT `version` FROM `policy_versions` WHERE `policy_page_id` = @page) v), @content, CURDATE(), 0, NOW(), NOW()
FROM DUAL WHERE @page IS NOT NULL AND @same = 0;
UPDATE `policy_pages` SET `current_version_id` = (SELECT MAX(`id`) FROM (SELECT `id` FROM `policy_versions` WHERE `policy_page_id` = @page) x), `is_published` = 1, `show_in_footer` = 1, `updated_at` = NOW()
WHERE `id` = @page AND @same = 0;
-- reseller-payout-policy
SET @page = (SELECT `id` FROM `policy_pages` WHERE `slug` = 'reseller-payout-policy' LIMIT 1);
SET @content = '<p>This policy explains how resellers of {{product}} receive their commission. It is part of the <a href="/policies/reseller-agreement">Reseller Agreement</a>.</p>

<h2>1. Before your first payout</h2>
<ul>
<li>Add your bank account in <strong>Payouts → Bank Details</strong>. It is stored encrypted.</li>
<li>We verify the bank details before paying. Any change must be verified again before the next payout.</li>
</ul>

<h2>2. Requesting a payout</h2>
<ul>
<li>You can request a payout when your available commission is at least <strong>{{min_payout}}</strong>.</li>
<li>A request covers your full available balance at that time.</li>
<li>Pending or on-hold commission cannot be paid out until it becomes available (see the <a href="/policies/reseller-commission-policy">Reseller Commission Policy</a>).</li>
</ul>

<h2>3. Processing</h2>
<ol>
<li><strong>Requested</strong> → <strong>Under review</strong>: we check the commissions and bank details.</li>
<li><strong>Approved</strong> → <strong>Processing</strong>: we send the bank transfer.</li>
<li><strong>Paid</strong>: the bank reference is shown in Payouts.</li>
</ol>
<p>A payout may be <strong>rejected</strong> (for example, unverified bank details or a commission under review) or <strong>failed</strong> (for example, the bank returned the transfer). The amount then becomes available again, and you can request it after the problem is fixed.</p>

<h2>4. Taxes</h2>
<ul>
<li>TDS is deducted where Indian tax law requires it, and GST is added for GST-registered resellers where applicable, at the rates approved by our chartered accountant.</li>
<li>Each payout has a statement showing gross amount, GST, TDS and net amount paid, which you can download from Payouts.</li>
</ul>

<h2>5. After the reseller account ends</h2>
<p>Available commission earned before the end is paid under this policy, unless the account was ended for fraud or serious breach.</p>

<h2>6. Contact</h2>
<p>Payout questions: open a ticket in <strong>Support Tickets</strong> or contact {{email_link}}.</p>
';
SET @same = (SELECT COUNT(*) FROM `policy_pages` p JOIN `policy_versions` v ON v.`id` = p.`current_version_id` WHERE p.`id` = @page AND CAST(TRIM(v.`content`) AS BINARY) = CAST(TRIM(@content) AS BINARY));
INSERT INTO `policy_versions` (`policy_page_id`, `version`, `content`, `effective_date`, `requires_reacceptance`, `created_at`, `updated_at`)
SELECT @page, (SELECT COALESCE(MAX(`version`), 0) + 1 FROM (SELECT `version` FROM `policy_versions` WHERE `policy_page_id` = @page) v), @content, CURDATE(), 0, NOW(), NOW()
FROM DUAL WHERE @page IS NOT NULL AND @same = 0;
UPDATE `policy_pages` SET `current_version_id` = (SELECT MAX(`id`) FROM (SELECT `id` FROM `policy_versions` WHERE `policy_page_id` = @page) x), `is_published` = 1, `show_in_footer` = 1, `updated_at` = NOW()
WHERE `id` = @page AND @same = 0;
-- reseller-terms-and-conditions
SET @page = (SELECT `id` FROM `policy_pages` WHERE `slug` = 'reseller-terms-and-conditions' LIMIT 1);
SET @content = '<p>These terms apply to your use of the {{product}} reseller portal. They are part of the <a href="/policies/reseller-agreement">Reseller Agreement</a>.</p>

<h2>1. Your account</h2>
<ul>
<li>Your login is created by us and emailed to you with a temporary password, which you must change at first sign-in.</li>
<li>Keep your login secret; you are responsible for everything done with it. Tell us at once if you think someone else used it.</li>
<li>Keep your company, GST and contact details up to date in <strong>Profile</strong>.</li>
</ul>

<h2>2. Adding customers</h2>
<ul>
<li>Add a business only with its owner''s permission, and give its correct name, owner name, email and mobile number.</li>
<li>Each email and mobile number can be registered only once in {{product}}. If a business is already registered, contact us; you may not create a second account for it.</li>
<li>The customer''s login details are shown to you once and emailed to the customer. Share them only with the customer.</li>
</ul>

<h2>3. Setting up customers and paying for them</h2>
<ul>
<li>You may set up a customer''s business profile, questions and QR code. The content must be true and the customer must agree with it.</li>
<li>When you pay online for a customer''s plan or package, your product discount (if any) is taken off the price. The invoice is issued to you.</li>
<li>You may charge your customer your own price, but you may not charge more than any maximum resale price we set, or add hidden charges.</li>
</ul>

<h2>4. Taxes</h2>
<p>You are responsible for your own taxes and registrations. Applicable GST and TDS on commission are handled as explained in the <a href="/policies/reseller-payout-policy">Reseller Payout Policy</a>.</p>

<h2>5. Not allowed</h2>
<ul>
<li>Misleading claims, spam, fake or rewarded reviews, or messaging people without consent.</li>
<li>Creating customers or orders to earn commission without a real customer.</li>
<li>Using another reseller''s referral link or code, or trying to take over another reseller''s customers.</li>
</ul>

<h2>6. Suspension</h2>
<p>We may suspend portal access, commission or payouts while we check a suspected breach, and end the account under the Reseller Agreement.</p>

<h2>7. Changes</h2>
<p>We may update these terms. When we publish a new version that needs your acceptance, the portal asks you to accept it before you continue.</p>

<h2>8. Contact</h2>
<p>Open a ticket in <strong>Support Tickets</strong> in the portal, or contact {{email_link}}.</p>
';
SET @same = (SELECT COUNT(*) FROM `policy_pages` p JOIN `policy_versions` v ON v.`id` = p.`current_version_id` WHERE p.`id` = @page AND CAST(TRIM(v.`content`) AS BINARY) = CAST(TRIM(@content) AS BINARY));
INSERT INTO `policy_versions` (`policy_page_id`, `version`, `content`, `effective_date`, `requires_reacceptance`, `created_at`, `updated_at`)
SELECT @page, (SELECT COALESCE(MAX(`version`), 0) + 1 FROM (SELECT `version` FROM `policy_versions` WHERE `policy_page_id` = @page) v), @content, CURDATE(), 1, NOW(), NOW()
FROM DUAL WHERE @page IS NOT NULL AND @same = 0;
UPDATE `policy_pages` SET `current_version_id` = (SELECT MAX(`id`) FROM (SELECT `id` FROM `policy_versions` WHERE `policy_page_id` = @page) x), `is_published` = 1, `show_in_footer` = 1, `updated_at` = NOW()
WHERE `id` = @page AND @same = 0;
-- reseller-wallet-and-wholesale-purchase-policy
SET @page = (SELECT `id` FROM `policy_pages` WHERE `slug` = 'reseller-wallet-and-wholesale-purchase-policy' LIMIT 1);
SET @content = '<p>This policy applies only to resellers for whom {{company}} has switched on the reseller wallet. It is part of the <a href="/policies/reseller-agreement">Reseller Agreement</a>.</p>

<h2>1. What the wallet is</h2>
<ul>
<li>The wallet is a prepaid balance you use to buy plans, packages and stands for your customers at your wholesale price.</li>
<li>It can be used only for purchases in {{product}}. It cannot be withdrawn as cash or transferred to another reseller.</li>
</ul>

<h2>2. Adding money</h2>
<ul>
<li>Top up online from <strong>Wallet</strong>. Each top-up must be between {{min_topup}} and {{max_topup}}.</li>
<li>A top-up is an advance payment. You receive a receipt voucher for it; the tax invoice is issued when you buy something with it.</li>
<li>You get an alert when the balance is low.</li>
</ul>

<h2>3. Buying for customers</h2>
<ul>
<li>When you buy for a customer from the wallet, your wholesale price (from the price list assigned to you, shown in <strong>My Prices &amp; Discounts</strong>) is taken from the balance, and a tax invoice is issued to you.</li>
<li>The purchase is activated for the customer at once.</li>
<li>Wholesale prices can change for future purchases; a change never affects purchases already made.</li>
<li>You may resell to your customer at your own price, but not above any maximum resale price we set.</li>
<li>Orders paid from the wallet {{wallet_commission}} (see the <a href="/policies/reseller-commission-policy">Reseller Commission Policy</a>).</li>
</ul>

<h2>4. Statement and corrections</h2>
<ul>
<li>Every top-up, purchase and adjustment is recorded in the wallet statement, which you can download.</li>
<li>We may correct the balance only with a recorded reason and reference (for example, a payment error), and you can see every correction in the statement.</li>
</ul>

<h2>5. Refunds and closing the wallet</h2>
<p>Wallet purchases are not refunded (see our <a href="/policies/refund-and-cancellation-policy">Refund and Cancellation Policy</a>). If your wallet or reseller account is closed, any remaining balance is handled as required by law; contact us.</p>

<h2>6. Contact</h2>
<p>{{contact_block}}</p>
';
SET @same = (SELECT COUNT(*) FROM `policy_pages` p JOIN `policy_versions` v ON v.`id` = p.`current_version_id` WHERE p.`id` = @page AND CAST(TRIM(v.`content`) AS BINARY) = CAST(TRIM(@content) AS BINARY));
INSERT INTO `policy_versions` (`policy_page_id`, `version`, `content`, `effective_date`, `requires_reacceptance`, `created_at`, `updated_at`)
SELECT @page, (SELECT COALESCE(MAX(`version`), 0) + 1 FROM (SELECT `version` FROM `policy_versions` WHERE `policy_page_id` = @page) v), @content, CURDATE(), 0, NOW(), NOW()
FROM DUAL WHERE @page IS NOT NULL AND @same = 0;
UPDATE `policy_pages` SET `current_version_id` = (SELECT MAX(`id`) FROM (SELECT `id` FROM `policy_versions` WHERE `policy_page_id` = @page) x), `is_published` = 1, `show_in_footer` = 1, `updated_at` = NOW()
WHERE `id` = @page AND @same = 0;
-- shipping-and-delivery-policy
SET @page = (SELECT `id` FROM `policy_pages` WHERE `slug` = 'shipping-and-delivery-policy' LIMIT 1);
SET @content = '<p>This policy explains how {{company}} delivers what you buy on {{product}}. Most purchases are online services and are delivered instantly. The only physical product is the printed acrylic QR stand.</p>

<h2>1. Online services (instant delivery)</h2>
<p>Subscription plans, renewals, additional QR plans, AI credit packs and WhatsApp message packages are delivered online. They are activated in your account as soon as the payment is confirmed, usually within a few minutes. You get a confirmation and a tax invoice by email, and the purchase appears in <strong>My Orders</strong> and <strong>Invoices</strong>. Nothing is shipped for these purchases.</p>
<p>If a paid service is not active in your account within 24 hours, please contact us (see section 6).</p>

<h2>2. Acrylic QR stands: how an order is made</h2>
<ul>
<li>You order the stand from <strong>Order Acrylic Stand</strong> (a reseller can also order it for you). The stand shows your business name, logo and QR code.</li>
<li>We prepare the artwork. Please check the name, logo and QR code before printing; we print what was approved.</li>
<li>The stand is then printed, packed and handed to a courier.</li>
</ul>

<h2>3. Dispatch and delivery time</h2>
<ul>
<li>The expected dispatch time is shown on the product page before you pay.</li>
<li>After dispatch, the delivery time depends on your location and the courier. Remote areas can take longer.</li>
<li>Delays caused by the courier, holidays, weather or events outside our control can happen; we will help you track the parcel.</li>
</ul>

<h2>4. Shipping area and charges</h2>
<ul>
<li>We currently deliver only to addresses in India.</li>
<li>The delivery charge, if any, is shown at checkout before you pay and is included in your invoice.</li>
<li>Please give a complete address, PIN code and a reachable mobile number. If a parcel is returned because the address was wrong or nobody accepted it, sending it again may be charged.</li>
</ul>

<h2>5. Tracking and receiving the parcel</h2>
<ul>
<li>When the stand is dispatched, the courier name and tracking number are shown in <strong>My Orders</strong>, with a tracking link when the courier provides one.</li>
<li>Please check the parcel when you receive it. If it is damaged, or the stand is different from the approved artwork, tell us within 7 days of delivery with your order number and clear photos. We will replace it free of charge, as explained in our <a href="/policies/refund-and-cancellation-policy">Refund and Cancellation Policy</a>.</li>
</ul>

<h2>6. Contact</h2>
<p>For delivery questions, open a ticket in Help &amp; Support with your order number, or use our {{contact_page}}.</p>
<p>{{contact_block}}</p>
';
SET @same = (SELECT COUNT(*) FROM `policy_pages` p JOIN `policy_versions` v ON v.`id` = p.`current_version_id` WHERE p.`id` = @page AND CAST(TRIM(v.`content`) AS BINARY) = CAST(TRIM(@content) AS BINARY));
INSERT INTO `policy_versions` (`policy_page_id`, `version`, `content`, `effective_date`, `requires_reacceptance`, `created_at`, `updated_at`)
SELECT @page, (SELECT COALESCE(MAX(`version`), 0) + 1 FROM (SELECT `version` FROM `policy_versions` WHERE `policy_page_id` = @page) v), @content, CURDATE(), 0, NOW(), NOW()
FROM DUAL WHERE @page IS NOT NULL AND @same = 0;
UPDATE `policy_pages` SET `current_version_id` = (SELECT MAX(`id`) FROM (SELECT `id` FROM `policy_versions` WHERE `policy_page_id` = @page) x), `is_published` = 1, `show_in_footer` = 1, `updated_at` = NOW()
WHERE `id` = @page AND @same = 0;
-- subscription-policy
SET @page = (SELECT `id` FROM `policy_pages` WHERE `slug` = 'subscription-policy' LIMIT 1);
SET @content = '<p>This policy explains how plans work on {{product}}, provided by {{company}}. It is part of our <a href="/policies/terms-and-conditions">Terms and Conditions</a>.</p>

<h2>1. Free trial</h2>
<ul>
<li>Every new business gets one free trial of <strong>{{trial_days}} days or {{trial_ai}} AI review drafts, whichever comes first</strong>. No card is needed.</li>
<li>The trial starts when your first QR campaign goes live. It includes {{trial_whatsapp}} free WhatsApp messages, which can be used during the trial.</li>
<li>The trial is given once per business. When it ends, the QR code stops collecting feedback until a plan is bought.</li>
</ul>

<h2>2. What a plan covers</h2>
<ul>
<li>Each QR campaign (QR code / review link) of a business profile runs on its own plan.</li>
<li>The plan page shows what is included: duration, number of QR codes and business profiles, AI review drafts per term, and any WhatsApp messages included. Extra QR codes, AI credit packs and WhatsApp message packages can be bought separately.</li>
<li>AI allowances are counted per term (or per month, if the plan says so). Unused allowances do not carry forward to the next term.</li>
</ul>

<h2>3. Start, end and renewal</h2>
<ul>
<li>A paid plan starts as soon as the payment is confirmed. A renewal paid before the end date is added after the current end date, so no days are lost.</li>
<li>We send renewal reminders {{reminder_days}} days before the end date.</li>
<li>When a plan ends and is not renewed, the QR code stops collecting new feedback. Your existing feedback and reviews stay in your account.</li>
<li>Plans can renew automatically if you switch on auto-renewal; see our <a href="/policies/auto-renewal-policy">Auto-Renewal Policy</a>.</li>
</ul>

<h2>4. Prices</h2>
<ul>
<li>Prices are shown on the Pricing page and at checkout, including GST where it applies. A tax invoice is issued for every payment.</li>
<li>We may change prices or plans for the future. A change never affects a term you have already paid for. Introductory offers may be limited in time or number and may renew at the regular price; this is shown at checkout.</li>
</ul>

<h2>5. Plans bought through a reseller</h2>
<p>A reseller can buy a plan for your business. The same plan rules apply. Payment questions about such a plan should first go to that reseller.</p>

<h2>6. Cancellation and refunds</h2>
<p>You can stop auto-renewal at any time; your plan keeps working until its end date. Payments are not refunded, because every business can use the free trial first. See our <a href="/policies/refund-and-cancellation-policy">Refund and Cancellation Policy</a>.</p>

<h2>7. Contact</h2>
<p>{{contact_block}}</p>
';
SET @same = (SELECT COUNT(*) FROM `policy_pages` p JOIN `policy_versions` v ON v.`id` = p.`current_version_id` WHERE p.`id` = @page AND CAST(TRIM(v.`content`) AS BINARY) = CAST(TRIM(@content) AS BINARY));
INSERT INTO `policy_versions` (`policy_page_id`, `version`, `content`, `effective_date`, `requires_reacceptance`, `created_at`, `updated_at`)
SELECT @page, (SELECT COALESCE(MAX(`version`), 0) + 1 FROM (SELECT `version` FROM `policy_versions` WHERE `policy_page_id` = @page) v), @content, CURDATE(), 0, NOW(), NOW()
FROM DUAL WHERE @page IS NOT NULL AND @same = 0;
UPDATE `policy_pages` SET `current_version_id` = (SELECT MAX(`id`) FROM (SELECT `id` FROM `policy_versions` WHERE `policy_page_id` = @page) x), `is_published` = 1, `show_in_footer` = 1, `updated_at` = NOW()
WHERE `id` = @page AND @same = 0;
-- terms-and-conditions
SET @page = (SELECT `id` FROM `policy_pages` WHERE `slug` = 'terms-and-conditions' LIMIT 1);
SET @content = '<p>These Terms of Service ("Terms") govern your use of {{product}} at {{website_link}} (the "Service"), operated by {{company}} ("we", "us", "our"). By signing in or using the Service you agree to these Terms and to our <a href="/policies/privacy-policy">Privacy Policy</a>. If you do not agree, do not use the Service.</p>

<h2>1. The Service</h2>
<p>{{product}} connects to your Google Business Profile through Google''s official API. It lets you see the reviews of the business profiles you manage, generate suggested replies with artificial intelligence (AI), edit them, and post, update or delete owner replies on Google.</p>

<h2>2. Eligibility and authority</h2>
<p>You must be at least 18 years old and able to enter a binding contract. You may connect only Google accounts and Business Profiles that you own or are authorised to manage. If you use the Service for a business or a client, you confirm that you have the authority to accept these Terms on their behalf.</p>

<h2>3. Your account and Google access</h2>
<ul>
    <li>You sign in with Google. You are responsible for keeping your Google account secure and for all activity under your account.</li>
    <li>You grant the Service permission to manage your Business Profile (the <code>business.manage</code> scope). We use this permission only to list your profiles, read reviews and post, update or delete replies when you choose to.</li>
    <li>OAuth tokens are stored encrypted. You can revoke access at any time at <a href="https://myaccount.google.com/permissions" target="_blank" rel="noreferrer noopener">https://myaccount.google.com/permissions</a>, disconnect a Google account in the Service, or delete your account.</li>
</ul>

<h2>4. AI-generated replies</h2>
<ul>
    <li>Reply drafts are created by a third-party AI provider (OpenAI) from the review and your settings. AI output can be inaccurate, incomplete or unsuitable.</li>
    <li>Drafts are suggestions only. Nothing is posted to Google until you review it and click to post. <strong>You are solely responsible for every reply posted from your account</strong>, including its accuracy and its compliance with law.</li>
    <li>Replies must follow Google''s <a href="https://support.google.com/contributionpolicy/answer/7400114" target="_blank" rel="noreferrer noopener">contribution and content policies</a>.</li>
</ul>

<h2>5. Acceptable use</h2>
<p>You agree not to:</p>
<ul>
    <li>use the Service for profiles you are not authorised to manage;</li>
    <li>post replies that are false, misleading, defamatory, harassing, hateful, spam, or that disclose personal information of reviewers or others;</li>
    <li>offer incentives for reviews, post fake reviews or otherwise manipulate ratings;</li>
    <li>break, probe or overload the Service, bypass its security or rate limits, or access other users'' data;</li>
    <li>use the Service in violation of Google''s terms, the <a href="https://developers.google.com/terms/api-services-user-data-policy" target="_blank" rel="noreferrer noopener">Google API Services User Data Policy</a>, OpenAI''s usage policies, or any applicable law.</li>
</ul>

<h2>6. Third-party services</h2>
<p>The Service relies on Google and OpenAI. Your use of Google services is also governed by <a href="https://policies.google.com/terms" target="_blank" rel="noreferrer noopener">Google''s Terms of Service</a>. We are not responsible for the availability, changes, limits or decisions of these third parties, including Google''s moderation of replies. {{product}} is not affiliated with, endorsed by or sponsored by Google LLC or OpenAI. Google and Google Business Profile are trademarks of Google LLC.</p>

<h2>7. Your data</h2>
<p>You keep all rights in your business information, reviews data and replies. You allow us to process them only to provide the Service, as described in our <a href="/policies/privacy-policy">Privacy Policy</a>. Our use of information received from Google APIs adheres to the Google API Services User Data Policy, including the Limited Use requirements.</p>

<h2>8. Fees</h2>
<p>New accounts may get a free trial of {{trial_days}} days. Paid plans are charged only when you choose to buy one, and the price and applicable GST are shown before you pay. Payments are not refundable, except as stated in our <a href="/policies/refund-and-cancellation-policy">Refund and Cancellation Policy</a>.</p>

<h2>9. Our intellectual property</h2>
<p>The Service, including its software, design and content (excluding your data), belongs to {{company}}. We grant you a limited, non-exclusive, non-transferable right to use the Service under these Terms.</p>

<h2>10. Termination and account deletion</h2>
<ul>
    <li>You may stop using the Service at any time. You can delete your account from <strong>Account → Delete my account</strong>. This revokes our Google access, deletes all stored tokens and deletes all of your data from our database, as described in the Privacy Policy. Replies already posted on Google remain on Google.</li>
    <li>We may suspend or terminate your access if you breach these Terms, if required by law, or if Google revokes the Service''s API access. Where reasonable we will tell you in advance.</li>
</ul>

<h2>11. Disclaimer</h2>
<p>The Service is provided "as is" and "as available". To the fullest extent permitted by law, we disclaim all warranties, express or implied, including fitness for a particular purpose, accuracy of AI output, and uninterrupted or error-free operation. We do not guarantee any effect on your ratings, rankings or search visibility.</p>

<h2>12. Limitation of liability</h2>
<p>To the fullest extent permitted by law, {{company}} will not be liable for any indirect, incidental, special, consequential or punitive damages, or for loss of profits, revenue, data or goodwill, arising from your use of the Service or any reply posted from your account. Our total liability for any claim relating to the Service is limited to the amount you paid us for the Service in the 12 months before the claim, or INR 1,000 if you paid nothing.</p>

<h2>13. Indemnity</h2>
<p>You agree to indemnify and hold harmless {{company}} from claims, damages and expenses (including reasonable legal fees) arising from your replies, your use of the Service, or your breach of these Terms.</p>

<h2>14. Changes to these Terms</h2>
<p>We may update these Terms. We will change the effective date above and, for material changes, notify you in the Service or by email before they apply. Continuing to use the Service after that means you accept the updated Terms.</p>

<h2>15. Governing law</h2>
<p>These Terms are governed by the laws of India, and the courts in Gujarat, India have exclusive jurisdiction over any dispute, subject to any mandatory consumer protections where you live.</p>

<h2>16. Contact</h2>
<p>{{company}}<br>
    {{address}}<br>
    Email: {{email_link}}<br>
    Website: {{website_link}}</p>
';
SET @same = (SELECT COUNT(*) FROM `policy_pages` p JOIN `policy_versions` v ON v.`id` = p.`current_version_id` WHERE p.`id` = @page AND CAST(TRIM(v.`content`) AS BINARY) = CAST(TRIM(@content) AS BINARY));
INSERT INTO `policy_versions` (`policy_page_id`, `version`, `content`, `effective_date`, `requires_reacceptance`, `created_at`, `updated_at`)
SELECT @page, (SELECT COALESCE(MAX(`version`), 0) + 1 FROM (SELECT `version` FROM `policy_versions` WHERE `policy_page_id` = @page) v), @content, CURDATE(), 0, NOW(), NOW()
FROM DUAL WHERE @page IS NOT NULL AND @same = 0;
UPDATE `policy_pages` SET `current_version_id` = (SELECT MAX(`id`) FROM (SELECT `id` FROM `policy_versions` WHERE `policy_page_id` = @page) x), `is_published` = 1, `show_in_footer` = 1, `updated_at` = NOW()
WHERE `id` = @page AND @same = 0;
INSERT INTO `migrations` (`migration`, `batch`)
SELECT s.* FROM (SELECT '2026_12_21_000003_publish_dynamic_legal_policies' AS m, (SELECT COALESCE(MAX(`batch`), 0) + 1 FROM `migrations`) AS b) s
WHERE NOT EXISTS (SELECT 1 FROM (SELECT `migration` FROM `migrations`) x WHERE x.`migration` = '2026_12_21_000003_publish_dynamic_legal_policies');
