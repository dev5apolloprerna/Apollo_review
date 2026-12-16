# Google login + Google review replies with AI

## What changed for the customer

1. **No signup form.** The login page has a **Continue with Google** button.
   - First visit: the business account and owner user are created from the Google profile. The email counts as verified, and no password is set.
   - Existing customer with the same email: Google is linked to that login, and their password still works.
   - Reseller referral (`/signup?ref=CODE` or `?ref=` on any page) is still credited to the reseller.
   - Terms & Conditions are accepted on the next screen (the existing `EnsureTermsAccepted` step records IP and date/time).
2. **Profile access.** The same Google consent screen asks for `business.manage`. The customer's Business Profiles and their first page of reviews are loaded right away.
3. **Review list** (`/google/reviews`). Reviews from every connected profile. Filters: profile, replied or not, star rating, text search.
4. **Reply with AI.** On an unreplied review, **✨ Reply with AI** calls ChatGPT through the app's existing `OpenAiClient` (same key and model, and the same budget and usage log). It writes an SEO-friendly reply that:
   - mentions the business name once
   - includes one or two natural keywords (the service, category or city)
   - matches the star rating
   - is written in the review's own language
   The customer can edit the reply, regenerate it, or write their own, then click **Post reply to Google**. Replies already posted can be edited or deleted.
5. **Multiple profiles.** **+ Connect Google account** adds more Google accounts to the same business account. Every location under every account is listed on `/google/profiles`, and each one can be shown or hidden.
6. Reviews re-sync **hourly** (`apollo:google-sync`). There is also **Sync reviews** per profile and **Refresh profile list** per Google account.

AI credits: each business account gets `google.free_ai_replies_per_month` free replies (default 30). After that, one AI credit of an active plan is used (reserve, then consume, or release if it fails). When neither is available, the customer is asked to buy AI credits. Admins can change this under **Settings → Google reviews**, and can edit the reply prompt under **AI Management**.

## Database changes — `2026_12_14_000001_google_login_and_reviews.php`

| Table | Change |
|---|---|
| `users` | **+ `google_id`** varchar(64) nullable unique, **+ `avatar_url`** varchar(500) nullable. (`password` was already nullable.) |
| `google_accounts` (new) | `business_account_id` FK cascade, `user_id` FK null, `google_id`, `email`, `name`, `avatar_url`, `access_token` (encrypted), `refresh_token` (encrypted), `token_expires_at`, `scopes`, `status` (active / reconnect_required), `last_error`, `locations_synced_at`. Unique (`business_account_id`, `google_id`) |
| `google_locations` (new) | `business_account_id`, `google_account_id` FK cascade, `business_profile_id` FK null (optional link to a QR profile), `account_name` (accounts/…), `location_name` (locations/…), `title`, `address`, `city`, `category`, `place_id`, `review_url`, `maps_url`, `is_enabled`, `average_rating`, `total_review_count`, `last_synced_at`, `sync_error`. Unique (`google_account_id`, `location_name`) |
| `google_reviews` (new) | `business_account_id`, `google_location_id` FK cascade, `review_id`, `review_name` (full v4 path), `reviewer_name`, `reviewer_photo_url`, `is_anonymous`, `star_rating` 1–5, `comment`, `review_created_at`, `review_updated_at`, `has_reply`, `reply_comment`, `reply_updated_at`, `replied_via` (google / app), `replied_by_user_id`, `ai_reply_draft`, `ai_draft_generated_at`, `ai_draft_count`. Unique (`google_location_id`, `review_id`) |

Run: `php artisan migrate`

## Files

**New**
- `app/Http/Controllers/Auth/GoogleAuthController.php` — sign in / create account, connect another Google account, callback, disconnect
- `app/Http/Controllers/Customer/GoogleReviewController.php` — review list, AI reply, post / edit / delete reply, profiles, sync
- `app/Models/GoogleAccount.php`, `GoogleLocation.php`, `GoogleReview.php`
- `app/Services/Google/GoogleOAuth.php` — OAuth URL, code exchange, token refresh and revoke (no extra composer package)
- `app/Services/Google/GoogleBusinessClient.php` — all Business Profile API calls (accounts, locations, reviews, reply)
- `app/Services/Google/GoogleReviewSync.php` — saves profiles and reviews (incremental)
- `app/Services/Google/GoogleApiException.php`
- `app/Services/Ai/ReviewReplyGenerator.php` — the SEO reply, plus free quota and plan credits
- `resources/views/customer/google/reviews.blade.php`, `locations.blade.php`
- `database/migrations/2026_12_14_000001_google_login_and_reviews.php`
- `tests/Feature/GoogleLoginAndReviewsTest.php` (9 tests)

**Changed**
- `routes/web.php` — `/auth/google`, `/auth/google/callback`. `POST /signup` removed; `GET /signup` now goes to the login page.
- `routes/customer.php` — `/google/...` routes. They sit outside the `onboarded` group, so reviews work before the QR setup is finished.
- `routes/console.php` — `apollo:google-sync`, run hourly
- `app/Http/Controllers/Auth/CustomerAuthController.php` — `register()` removed; `showRegister()` redirects to login
- `app/Http/Controllers/Customer/AccountController.php` — Google-only users can set a password without a current one, and mobile is optional for them
- `app/Models/User.php`, `BusinessAccount.php` — relations, `hasPassword()`
- `app/Services/Ai/Prompts.php` — `REVIEW_REPLY` prompt (`review_reply` purpose)
- `app/Http/Controllers/Admin/AiController.php`, `resources/views/admin/ai.blade.php` — the reply prompt can be edited
- `app/Admin/SettingsSchema.php` — "Google reviews" settings group
- `app/View/Navigation.php` — "Google reviews" menu
- `config/services.php`, `.env.example` — `GOOGLE_CLIENT_ID`, `GOOGLE_CLIENT_SECRET`, `GOOGLE_REDIRECT_URI`
- `resources/views/auth/customer/login.blade.php` — Google button; "Start free trial" link removed
- `resources/views/customer/settings.blade.php`, `layouts/partials/flash.blade.php` — `warning` flash
- `tests/Feature/ResellerAttributionTest.php` — the old signup-form test was replaced by the Google one
- **Deleted:** `resources/views/auth/customer/register.blade.php`

## Setup

1. Google Cloud → APIs & Services: enable **My Business Account Management API**, **My Business Business Information API** and **Google My Business API** (v4 reviews). The project must have **Business Profile API access approved**; until then the quota is 0.
2. Create an OAuth client of type **Web application** and add this authorised redirect URI: `https://YOUR-DOMAIN/auth/google/callback`
3. OAuth consent screen: add the scopes `openid`, `email`, `profile` and `https://www.googleapis.com/auth/business.manage`. `business.manage` is a sensitive scope, so publish the app and complete Google's verification. Until then, only test users can sign in.
4. Put the following in `.env`, then run `php artisan config:clear && php artisan migrate && npm run build`:
   - `GOOGLE_CLIENT_ID`
   - `GOOGLE_CLIENT_SECRET`
   - `GOOGLE_REDIRECT_URI`
5. The cron that runs `schedule:run` already exists, and the hourly sync is added to it.

Note: Google also offers a newer **Business Profile Reviews API** (`businessprofilereviews.googleapis.com`, v1alpha). All endpoints are in `GoogleBusinessClient`, so switching to it later only touches that one file.
