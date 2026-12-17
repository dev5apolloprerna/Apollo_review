-- Publish Terms and Conditions, Privacy Policy and the no-refund policy on the website (17 Dec 2026)
-- Use ONE of the two: php artisan migrate --force, OR import this file once in phpMyAdmin. Back up the database first.
-- Older versions are kept. Contact details here point to the Contact us page. Safe to import again: it then does nothing.

SET NAMES utf8mb4;
SET @todo := (SELECT COUNT(*) = 0 FROM `migrations` WHERE `migration` = '2026_12_17_000002_publish_website_policies');

INSERT INTO `policy_versions` (`policy_page_id`, `version`, `content`, `effective_date`, `requires_reacceptance`, `created_at`, `updated_at`)
SELECT p.`id`, (SELECT COALESCE(MAX(v.`version`), 0) + 1 FROM `policy_versions` v WHERE v.`policy_page_id` = p.`id`),
'<p>These Terms of Service ("Terms") govern your use of My AI Reviews at <a href="https://myaireviews.in">https://myaireviews.in</a> (the "Service"), operated by Apollo Infotech ("we", "us", "our"). By signing in or using the Service you agree to these Terms and to our <a href="/policies/privacy-policy">Privacy Policy</a>. If you do not agree, do not use the Service.</p>

<h2>1. The Service</h2>
<p>My AI Reviews connects to your Google Business Profile through Google''s official API. It lets you see the reviews of the business profiles you manage, generate suggested replies with artificial intelligence (AI), edit them, and post, update or delete owner replies on Google.</p>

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
<p>The Service relies on Google and OpenAI. Your use of Google services is also governed by <a href="https://policies.google.com/terms" target="_blank" rel="noreferrer noopener">Google''s Terms of Service</a>. We are not responsible for the availability, changes, limits or decisions of these third parties, including Google''s moderation of replies. My AI Reviews is not affiliated with, endorsed by or sponsored by Google LLC or OpenAI. Google and Google Business Profile are trademarks of Google LLC.</p>

<h2>7. Your data</h2>
<p>You keep all rights in your business information, reviews data and replies. You allow us to process them only to provide the Service, as described in our <a href="/policies/privacy-policy">Privacy Policy</a>. Our use of information received from Google APIs adheres to the Google API Services User Data Policy, including the Limited Use requirements.</p>

<h2>8. Fees</h2>
<p>New accounts may get a free trial of 7 days. Paid plans are charged only when you choose to buy one, and the price and applicable GST are shown before you pay. Payments are not refundable, except as stated in our <a href="/policies/refund-and-cancellation-policy">Refund and Cancellation Policy</a>.</p>

<h2>9. Our intellectual property</h2>
<p>The Service, including its software, design and content (excluding your data), belongs to Apollo Infotech. We grant you a limited, non-exclusive, non-transferable right to use the Service under these Terms.</p>

<h2>10. Termination and account deletion</h2>
<ul>
    <li>You may stop using the Service at any time. You can delete your account from <strong>Account → Delete my account</strong>. This revokes our Google access, deletes all stored tokens and deletes all of your data from our database, as described in the Privacy Policy. Replies already posted on Google remain on Google.</li>
    <li>We may suspend or terminate your access if you breach these Terms, if required by law, or if Google revokes the Service''s API access. Where reasonable we will tell you in advance.</li>
</ul>

<h2>11. Disclaimer</h2>
<p>The Service is provided "as is" and "as available". To the fullest extent permitted by law, we disclaim all warranties, express or implied, including fitness for a particular purpose, accuracy of AI output, and uninterrupted or error-free operation. We do not guarantee any effect on your ratings, rankings or search visibility.</p>

<h2>12. Limitation of liability</h2>
<p>To the fullest extent permitted by law, Apollo Infotech will not be liable for any indirect, incidental, special, consequential or punitive damages, or for loss of profits, revenue, data or goodwill, arising from your use of the Service or any reply posted from your account. Our total liability for any claim relating to the Service is limited to the amount you paid us for the Service in the 12 months before the claim, or INR 1,000 if you paid nothing.</p>

<h2>13. Indemnity</h2>
<p>You agree to indemnify and hold harmless Apollo Infotech from claims, damages and expenses (including reasonable legal fees) arising from your replies, your use of the Service, or your breach of these Terms.</p>

<h2>14. Changes to these Terms</h2>
<p>We may update these Terms. We will change the effective date above and, for material changes, notify you in the Service or by email before they apply. Continuing to use the Service after that means you accept the updated Terms.</p>

<h2>15. Governing law</h2>
<p>These Terms are governed by the laws of India, and the courts in Gujarat, India have exclusive jurisdiction over any dispute, subject to any mandatory consumer protections where you live.</p>

<h2>16. Contact</h2>
<p>Apollo Infotech<br>
    Gujarat, India<br>
    Contact: <a href="/contact">Contact us page</a><br>
    Website: <a href="https://myaireviews.in">https://myaireviews.in</a></p>
',
CURDATE(), 1, NOW(), NOW() FROM `policy_pages` p WHERE p.`slug` = 'terms-and-conditions' AND @todo = 1;
UPDATE `policy_pages` p SET p.`is_published` = 1, p.`show_in_footer` = 1, p.`updated_at` = NOW(),
  p.`current_version_id` = (SELECT v.`id` FROM `policy_versions` v WHERE v.`policy_page_id` = p.`id` ORDER BY v.`version` DESC LIMIT 1)
WHERE p.`slug` = 'terms-and-conditions' AND @todo = 1;

INSERT INTO `policy_versions` (`policy_page_id`, `version`, `content`, `effective_date`, `requires_reacceptance`, `created_at`, `updated_at`)
SELECT p.`id`, (SELECT COALESCE(MAX(v.`version`), 0) + 1 FROM `policy_versions` v WHERE v.`policy_page_id` = p.`id`),
'<p>This Privacy Policy explains how Apollo Infotech ("we", "us", "our") collects, uses, stores, shares and deletes information when you use My AI Reviews at <a href="https://myaireviews.in">https://myaireviews.in</a> (the "Service"). My AI Reviews helps business owners read the Google reviews of their Google Business Profiles, draft replies with AI, and post the replies they approve.</p>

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
<blockquote><p>My AI Reviews'' use and transfer to any other app of information received from Google APIs will adhere to the <a href="https://developers.google.com/terms/api-services-user-data-policy" target="_blank" rel="noreferrer noopener">Google API Services User Data Policy</a>, including the Limited Use requirements.</p></blockquote>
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
<p>Replies you already posted on Google stay on Google, because they are part of your public Business Profile. You can delete them on Google, or delete them in the Service before deleting your account. If you cannot sign in, write to us through our <a href="/contact">Contact us page</a> from the email address of your Google account and we will delete your data within 30 days.</p>

<h3>Revoke Google access</h3>
<p>You can remove My AI Reviews'' access to your Google account at any time at <a href="https://myaccount.google.com/permissions" target="_blank" rel="noreferrer noopener">https://myaccount.google.com/permissions</a>. After you revoke access the Service can no longer read your reviews or post replies. Revoking access does not delete the data already stored with us; use "Delete my account" for that.</p>

<h3>Other rights</h3>
<p>You may ask us for a copy of your information, ask us to correct it, or withdraw your consent at any time through our <a href="/contact">Contact us page</a>. We will respond within 30 days.</p>

<h2>9. Cookies</h2>
<p>We use only essential cookies: a session cookie to keep you signed in, a security (CSRF) cookie, and an optional "remember me" cookie. We do not use advertising or analytics cookies. The Google sign-in button loads Google''s script from accounts.google.com, which is governed by <a href="https://policies.google.com/privacy" target="_blank" rel="noreferrer noopener">Google''s Privacy Policy</a>.</p>

<h2>10. International processing</h2>
<p>Your information may be processed in countries other than your own, including the country where our servers are hosted and the United States (where Google and OpenAI process data). We rely on these providers'' safeguards for such transfers.</p>

<h2>11. Children</h2>
<p>The Service is meant for businesses and is not directed to anyone under 18. We do not knowingly collect data from children.</p>

<h2>12. Changes to this policy</h2>
<p>We may update this policy. We will change the effective date above and, for material changes, notify you in the Service or by email before the change applies.</p>

<h2>13. Contact us</h2>
<p>Apollo Infotech<br>
    Gujarat, India<br>
    Contact: <a href="/contact">Contact us page</a><br>
    Website: <a href="https://myaireviews.in">https://myaireviews.in</a></p>

<p>See also our <a href="/policies/terms-and-conditions">Terms of Service</a>.</p>
',
CURDATE(), 1, NOW(), NOW() FROM `policy_pages` p WHERE p.`slug` = 'privacy-policy' AND @todo = 1;
UPDATE `policy_pages` p SET p.`is_published` = 1, p.`show_in_footer` = 1, p.`updated_at` = NOW(),
  p.`current_version_id` = (SELECT v.`id` FROM `policy_versions` v WHERE v.`policy_page_id` = p.`id` ORDER BY v.`version` DESC LIMIT 1)
WHERE p.`slug` = 'privacy-policy' AND @todo = 1;

INSERT INTO `policy_versions` (`policy_page_id`, `version`, `content`, `effective_date`, `requires_reacceptance`, `created_at`, `updated_at`)
SELECT p.`id`, (SELECT COALESCE(MAX(v.`version`), 0) + 1 FROM `policy_versions` v WHERE v.`policy_page_id` = p.`id`),
'<p><strong>All sales are final. We do not offer returns, refunds or exchanges</strong> on any purchase from Apollo Infotech for My AI Reviews, except in the few cases listed in section 4. This policy is part of our <a href="/policies/terms-and-conditions">Terms and Conditions</a>. Please read it before you pay.</p>

<h2>1. Try before you pay</h2>
<p>New accounts may get a free trial of 7 days. Please use it to check that the Service suits your business before you buy.</p>

<h2>2. No refund</h2>
<p>Once a payment is made, it is not refundable. This applies to:</p>
<ul>
<li>subscription plans, additional QR plans and renewals, including auto-renewal;</li>
<li>AI credit packs and WhatsApp message packages, whether used, partly used or unused;</li>
<li>printed acrylic stands, because each one is made with your own name, logo and QR code.</li>
</ul>
<p>We do not give a refund if you:</p>
<ul>
<li>changed your mind, chose the wrong plan, or did not use the Service;</li>
<li>closed your account or stopped using the Service before your plan ended;</li>
<li>did not get a particular number of reviews, rating or search position;</li>
<li>had a review, reply or message delayed, removed or restricted by Google or WhatsApp;</li>
<li>had your account suspended for breaking our Terms.</li>
</ul>

<h2>3. No return or exchange</h2>
<p>Printed stands cannot be returned or exchanged. Please check the name, logo, QR code and artwork carefully before you approve printing. We are not responsible for a mistake in artwork that you approved.</p>

<h2>4. The only exceptions</h2>
<ul>
<li><strong>Payment error:</strong> you were charged twice or charged the wrong amount. We return the extra amount.</li>
<li><strong>Plan not activated:</strong> you paid, but we could not activate what you bought.</li>
<li><strong>Faulty stand:</strong> your stand arrived damaged, defective or different from the approved artwork. Contact us within 7 days of delivery with your order number and clear photos, and we will replace it free of charge.</li>
<li><strong>Required by law:</strong> any other case where the law gives you a right to a return or refund. Nothing in this policy takes away that right.</li>
</ul>
<p>Any amount due in these cases is sent to the original payment method. Banks usually take 5 to 7 working days to credit it.</p>

<h2>5. Cancelling a subscription</h2>
<ul>
<li>You can switch off auto-renewal at any time in My Subscriptions. Do this before the renewal date, because a renewal charge is not refunded.</li>
<li>After you cancel, your plan keeps working until the end of the period you paid for. The unused part is not refunded.</li>
</ul>

<h2>6. Purchases through a reseller</h2>
<p>The same policy applies to a plan bought through a reseller. If you paid a reseller directly, please contact the reseller first.</p>

<h2>7. Contact</h2>
<p>To report a case under section 4, use our <a href="/contact">Contact us page</a> or open a ticket in Help &amp; Support with your order or invoice number. We will acknowledge it within 48 hours and aim to resolve it within one month.</p>
<p>Apollo Infotech<br>Gujarat, India<br>Contact: <a href="/contact">Contact us page</a></p>
',
CURDATE(), 0, NOW(), NOW() FROM `policy_pages` p WHERE p.`slug` = 'refund-and-cancellation-policy' AND @todo = 1;
UPDATE `policy_pages` p SET p.`is_published` = 1, p.`show_in_footer` = 1, p.`updated_at` = NOW(),
  p.`current_version_id` = (SELECT v.`id` FROM `policy_versions` v WHERE v.`policy_page_id` = p.`id` ORDER BY v.`version` DESC LIMIT 1)
WHERE p.`slug` = 'refund-and-cancellation-policy' AND @todo = 1;

INSERT INTO `migrations` (`migration`, `batch`)
SELECT '2026_12_17_000002_publish_website_policies', COALESCE(MAX(`batch`), 0) + 1 FROM `migrations` HAVING @todo = 1;
