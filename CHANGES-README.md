# My AI Reviews — update (11 Dec 2026)

Copy every folder in this zip over your Laravel project root (same paths), then run the steps under **Deploy**.

## What changed

| # | Request | Files |
|---|---------|-------|
| 1 | Verification email renamed to **My AI Reviews**, logo + brand colours, subject **"Verify Email Address For My AI Reviews"** | `app/Notifications/VerifyEmailAddress.php`, `app/Support/Brand.php`, `resources/views/emails/*`, `resources/views/vendor/mail/html/header.blade.php`, `button.blade.php`, `app/Models/User.php` |
| 2 | **Cancel** button on "Add a question" and "Edit question" forms | `resources/views/customer/partials/question-form.blade.php` |
| 3 | Every account must accept Terms & Conditions (new signups at signup; reseller-created at "set password"; any account without a record is asked once after login) | `app/Http/Middleware/EnsureTermsAccepted.php`, `routes/customer.php`, `resources/views/auth/customer/terms.blade.php`, `app/Http/Controllers/Auth/CustomerAuthController.php` |
| 4 | IP address, date/time (and browser) of acceptance stored on the user and per policy version; shown in Admin → Customer → Users | migration, `app/Services/PolicyService.php`, `app/Models/User.php`, `resources/views/admin/customers/show.blade.php` |
| 5 | Business owner gets an email for every new review: stars, review text, comments, answers, product/service + "View full feedback" button | `app/Notifications/NewReviewReceived.php`, `app/Services/ReviewAlertService.php`, `app/Models/FeedbackSession.php`, `resources/views/emails/new-review*.blade.php`, `routes/console.php` |
| 6 | Email delay / missing emails (see below) | `routes/console.php`, `CustomerAuthController.php`, `VerifyEmailAddress.php`, `User.php` |

Other emails (password reset, invoices, template notifications) now also use the My AI Reviews name, logo header and plum button.

## Deploy

1. In the server `.env` (NOT the local one) set:
   ```
   APP_NAME="My AI Reviews"
   MAIL_FROM_NAME="My AI Reviews"
   APP_URL=https://getdemo.in/apollo_review
   ```
   `APP_URL` must be the real https address, otherwise the logo and links in emails break.
2. `php artisan migrate --force`
3. `php artisan optimize:clear`
4. Make sure the cPanel cron job exists (every minute):
   `* * * * * cd /path/to/project && php artisan schedule:run >> /dev/null 2>&1`
5. Test: `php artisan apollo:mail-test your@gmail.com`
6. Optional new logo: upload it as `public/assets/home/images/my-ai-reviews-logo.png` — emails pick it up automatically.

Note: the first time the queue worker runs it sends any emails that were stuck in the `jobs` table.

## Why verification emails took 1–2 hours or never arrived

**Found in the code**
- Queued emails (TemplateNotification, invoices, reminders) were never sent automatically: `QUEUE_CONNECTION=database` but nothing ran `queue:work`. → The scheduler now starts a worker every minute.
- The verification link expired after **60 minutes** (Laravel default). When delivery was late the link was already dead. → Now valid **24 hours**.
- If the mail server failed during signup, the customer got a 500 error page. → Signup now always succeeds; the customer sees a clear message and can press "Resend". Failures are logged in `storage/logs/laravel.log`.
- Each verification send is logged with the time the mail server took (`Verification email handed to mail server … ms`).

**On the mail server (cPanel — must be checked there; code cannot fix this)**
The app hands the email to `mail.getdemo.in` within a second or two. A delay of 1–2 hours after that happens in the mail server or at Gmail:
1. **cPanel → Email Deliverability** for `getdemo.in`: SPF and DKIM must show **Valid**. Click "Repair" if not.
2. Add a **DMARC** DNS record: `_dmarc.getdemo.in  TXT  "v=DMARC1; p=none; rua=mailto:info@getdemo.in"`
3. **cPanel → Track Delivery**: look for "deferred" / "rate limit" messages. Shared hosting has a **max emails per hour** limit; extra emails wait in the Exim queue for hours. Ask the host to raise it.
4. Gmail greylists / spam-filters new shared-hosting IPs. For reliable instant delivery use a transactional SMTP service (Brevo, Amazon SES, Zoho ZeptoMail, Mailgun) — only `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD` change in `.env`.
5. Use a sending domain you control in production (e.g. `no-reply@myaireviews.com`) with SPF/DKIM/DMARC, rather than `getdemo.in`.

Run `php artisan apollo:mail-test someone@gmail.com` and compare "accepted in … ms" with the time the email arrives: if accepted fast but arrives late, it's points 1–4.

## Review alert emails
- Sent the moment the customer submits / posts their review (after the page responds, so customers never wait).
- Customers who rated but left without writing a review: emailed by `apollo:review-alerts` (every 5 minutes, after 15 minutes).
- Each feedback is emailed once (`feedback_sessions.owner_notified_at`). Old feedback is marked as already notified by the migration, so no flood after deploy.
- Recipient: the business account owner.
