# Apollo Review — GST optional, 3-option review, AI setup

Copy every file in this package over the same path in your Laravel project, then run:

```bash
php artisan optimize:clear      # clears config, route, view and settings caches
composer dump-autoload          # helpers.php has a new gst_enabled() helper
```

No database migration is needed.

---

## 1. GST is now optional

**Where to switch it:** Admin → Settings → **Tax & invoicing** → **"Charge GST on sales"** (needs the `tax.settings` permission).

| Switch | What happens |
|---|---|
| ON (default — same as today) | Nothing changes. Prices are GST-inclusive, CGST/SGST/IGST are split, invoices are "Tax Invoice". |
| OFF | Listed prices are charged as-is with **0% GST**. Checkout shows no Taxable/CGST/SGST/IGST lines and no "incl. GST" text. New invoices are titled **"Invoice"**, with no GST columns and the line "GST not charged on this invoice". The company tax profile can be marked live **without a GSTIN**. |

- The customer's GSTIN was already optional (the "GST-registered business" tick box). That is unchanged.
- Old invoices never change: the ON/OFF state is saved inside each invoice (`supplier_snapshot.gst_enabled`).
- Commission is still calculated on the taxable value. With GST OFF the taxable value is the full price.

Files changed: `app/Admin/SettingsSchema.php`, `app/Services/Tax/TaxService.php`, `app/Services/Billing/CheckoutService.php`,
`app/Services/Billing/InvoiceService.php`, `app/Http/Controllers/Admin/SettingsController.php`, `app/Support/helpers.php`,
`resources/views/pdf/invoice.blade.php`, `resources/views/customer/checkout.blade.php`, `resources/views/public/partials/plans.blade.php`.

> Optional, reports only: `FinanceReportService::deferredRevenue()` still removes the `saas` GST rate from the price.
> If you run with GST OFF and use the deferred-revenue figure, change
> `$rate = (string) app(\App\Services\Tax\TaxService::class)->category('saas', $asOf)->gst_rate;` to
> `$rate = app(\App\Services\Tax\TaxService::class)->rateFor(app(\App\Services\Tax\TaxService::class)->category('saas', $asOf));`

---

## 2. Review page: business questions only + 3 options

**Questions.** The QR page asks only the questions the business set up in its own login (**Questions & Rating Flow**).
The AI receives only those questions and the customer's answers, plus the business name and the product/service picked.
Location and "additional comments" are no longer sent, so the AI cannot add facts from outside the questionnaire.

**Flow** (superseded by section 2b below — options are now shown for every rating):

1. The customer answers the last question. The answers are saved and the AI writes 2 reviews in one call (1 AI credit).
2. "Choose your review" shows three options:
   - **Option 1 · Professional & concise** (AI)
   - **Option 2 · Professional & detailed** (AI, different opening and wording)
   - **Option 3 · Write my own review**
3. The chosen text can be edited. Then: **Copy & Continue to Google**, **Copy Review** or **Regenerate**.
   There is also a small "Just submit my feedback" link.

If AI is off, out of credits or fails, Options 1 and 2 become two professional suggestions built from the answers,
so the customer still sees 3 options.

**Professional quality** comes from three things:
- a new default review prompt (`Prompts::REVIEW_GENERATION`): first person, polished grammar, one paragraph, no emojis, hashtags, slang or hype, no invented facts, sentiment kept;
- a fixed style block (`Prompts::REVIEW_STYLE`) sent with every request, so it applies even if an older custom prompt is active;
- clean-up of the output (`ReviewGenerator::clean`), which removes "Option 1:" prefixes, emojis, hashtags, "!!!" and stray quotes.

Files changed: `app/Services/Ai/Prompts.php`, `app/Services/Ai/ReviewGenerator.php`, `app/Services/PublicReviewService.php`,
`resources/views/qr/show.blade.php`, `app/View/QrStrings.php` (English, Hindi, Gujarati labels).

---

## 2b. Final customer flow (latest)

1. **Star rating** — "How was your overall experience?" (1–5★)
2. **Service / product** — "Which service did you use today?" The list comes from the business's **Products & Services**
   (General Service, Repairs, Body Work…). The customer can tap **Skip**. If the business has no products/services, this step is skipped.
3. **Questions for that rating** — the questions and answer options the business set up in **Questions & Rating Flow**
   for Good (4–5★), Average (3★) or Poor (1–2★), in the published order.
4. **Choose your review** — for **every** rating:
   - Option 1 · AI · Professional & concise
   - Option 2 · AI · Professional & detailed
   - Option 3 · Write my own review

   The AI's tone follows the stars: 4–5★ positive, 3★ balanced, 1–2★ honest, polite and constructive (never turned positive).
   The chosen service is named in the review, and the answers appear in question order.
5. **Finish**

| Rating | Main button | What happens |
|---|---|---|
| 4–5★ | ⭐ **Save & Submit Review on Google** | The review is copied to the clipboard and saved, the business's Google review page opens in a **new tab**, and the page shows "Your review is copied — paste it, choose your stars, tap Post". If the browser blocks the new tab, a button opens it again. |
| 1–3★ | **Submit Review** | Saved in the database only. No Google button. |

Every rating also has **Copy Review** and **Regenerate** (within the regeneration limit).
4–5★ also has a small "Just submit my feedback" link.

**Avoid asking the service twice.** If the questionnaire also has its own question "Which service did you use today?",
either delete that question and use Products & Services (recommended, because the chosen service then goes into the AI review),
or leave Products & Services empty.

**Generating questions.** **Generate Questions with AI** creates the star-rating question first, then questions and answer
options for Good, Average and Poor ratings. The business can edit, reorder and **Publish**. Only published order and wording are used.

> Google's review policy treats showing the Google option only to happy customers ("review gating") as a violation.
> The "Write directly on Google" link in the footer stays visible before a rating is given.

Files changed: `resources/views/qr/show.blade.php`, `app/View/QrStrings.php`, `app/Services/Ai/QuestionGenerator.php`,
`app/Services/Ai/ReviewGenerator.php`, `app/Services/Ai/Prompts.php`, `app/Services/PublicReviewService.php`.

### Flow fixes (latest)
- **Bug fixed:** when a business had services, the page opened on the service step instead of the star rating. It now always opens on ⭐ Rating.
- A step bar (1 Rating · 2 Service · 3 Questions · 4 Review) shows on every screen.
- The **last question no longer jumps to the AI by itself**. The customer taps **"See my review options"**.
- **Back** goes question → previous question → service → rating.
- If the customer goes back and changes the service, the new choice is saved and used in the AI review.
- **Publish is blocked** until the questionnaire has the star-rating question and at least one question for Good, Average and Poor.
  Without that, customers with a missing rating would skip from the service straight to the review.
- The question editor shows a **Customer flow check** (✅/❌ for each rating), a red warning if the **live** QR is incomplete,
  and a **"Fix: add missing questions"** button that adds default questions only for the missing ratings. Then click **Publish**.
- To turn the publish check off (not recommended), set `questionnaire.require_rating_flow` to `false` in the `settings` table.

**After uploading: open each business's Questions & Rating Flow. If the flow check shows ❌, click "Fix: add missing questions", then click Publish.**

Files: `resources/views/qr/show.blade.php`, `resources/views/customer/questionnaire.blade.php`,
`app/Services/Questionnaire/QuestionnaireService.php`, `app/Http/Controllers/Public/PublicQrController.php`,
`app/Services/PublicReviewService.php`, `app/View/QrStrings.php`.

---

## 4. Reseller: GST optional, full customer setup, QR after payment

### 4a. GST details optional when the reseller pays
Reseller → My Customers → customer → **Pay subscription / renewal** no longer requires billing (GST) details.
- If the reseller has saved billing details in Profile, the invoice uses them (with GSTIN if given).
- If not, the invoice uses the reseller's company profile (company name, address, city, state) **without a GSTIN**.
- The page shows who the invoice will be made out to, with a link to add GST details later.
- With the global switch (Admin → Settings → "Charge GST on sales") OFF, no GST is charged at all.

### 4b. Reseller sets up the customer's full profile
Reseller → My Customers → customer → **⚙️ Set up profile, questions & QR** (`/reseller/customers/{id}/setup`). Steps on one page:

1. **Business profile** — name, industry, city/state, review-page language, Google review link, logo, description.
2. **Services & products** — one per line. These are shown to end customers in step 2 of the review page.
3. **Questions by rating** — ✨ Generate with AI (star rating plus Good/Average/Poor questions), or **Add recommended questions**, or add/edit/delete/reorder (▲▼).
   A flow check shows ✅/❌ for each rating. Click **Publish**.
4. **Pay** — "Pay subscription & generate QR" opens the payment page with this QR campaign already selected.
5. **QR code** — after the payment is verified, the reseller returns to this page and sees the QR,
   the review link and downloads (**PNG**, **A4 poster PDF**, **4×6 print artwork PDF**). Renewals keep the same QR.
6. **Reviews & answers** — the latest reviews on the page. **See all** lists every feedback with rating filters,
   and **View answers** shows each customer's rating, service, answers, AI drafts, final review and whether they opened Google.

"+ Add business profile" creates another profile (each has its own QR and subscription).
The setup page only works while the customer allows partner access (`reseller_access_allowed`).

### 4c. Expired subscription → renewal message on scan
When a QR campaign's subscription (paid or trial) has expired, scanning the QR shows
**"⏳ Subscription renewal required"** instead of the questions, in English, Hindi or Gujarati,
with a note for the owner to log in or contact their partner. No prices or payment forms are shown to the public.
New feedback sessions are refused until renewal. The QR starts working again as soon as the renewal is paid.

> Test impact: `TrialAndAiTest::test_expired_subscription_keeps_qr_and_google_but_disables_ai` still passes
> (no "payment"/"Upgrade" text), but any test that expects the questions to show after expiry must be updated.

Files: `app/Http/Controllers/Reseller/CustomerSetupController.php` (new), `app/Http/Controllers/Reseller/CustomerPaymentController.php`,
`routes/reseller.php`, `resources/views/reseller/customers/setup.blade.php` (new), `.../feedback.blade.php` (new), `.../feedback-show.blade.php` (new),
`.../show.blade.php`, `.../pay.blade.php`, `app/Http/Controllers/Public/PublicQrController.php`, `resources/views/qr/show.blade.php`, `app/View/QrStrings.php`.

---

## 5. Auto-generated password for reseller-created customers

**Run the migration once:** `php artisan migrate`
(it adds `users.must_change_password` and `users.credentials_sent_at`).

**Reseller → Add Customer → "Create customer & generate password"**
1. A secure 12-character password (letters and numbers) is generated automatically.
2. It is **emailed to the customer** (login link, email and temporary password). The email is sent directly and not queued,
   so the password is never written to the database, the jobs table or the logs. Only its hash is stored.
3. The reseller lands on the customer's page and sees a **one-time login card** with **Copy login** and **Share on WhatsApp**
   (pre-filled message to the customer's mobile). After a page refresh it is gone.
4. The customer's email is treated as verified, so they can sign in right away at `/login`.

**Customer's first login** → `/set-password`: they must choose a new password (not the temporary one) and accept the Terms
and Privacy Policy. Until then every panel page sends them back there.
"Forgot password" also works and clears the requirement.

**Lost the password?** Reseller → **Customer Logins** (sidebar, formerly "Customer Invitations"), or the customer's page →
**Reset & send new password**. This generates a new password, emails it and shows it once.
It is only allowed while the customer has not set their own password, so a reseller can never take over an account
the customer is already using.

Old activation links already sent to customers keep working.

Files: `database/migrations/2026_12_02_000001_add_temporary_password_to_users.php` (new), `app/Notifications/CustomerCredentials.php` (new),
`app/Services/Reseller/ResellerService.php`, `app/Http/Controllers/Reseller/CustomerController.php`, `app/Models/User.php`,
`app/Http/Controllers/Auth/CustomerAuthController.php`, `app/Http/Middleware/EnsureOnboarded.php`, `app/Http/Controllers/Customer/OnboardingController.php`,
`routes/customer.php`, `app/View/Navigation.php`, `resources/views/auth/customer/first-password.blade.php` (new),
`resources/views/reseller/customers/_login-card.blade.php` (new), `.../create.blade.php`, `.../invitations.blade.php`, `.../show.blade.php`.

---

## 3. How to configure AI review generation

AI can now be set up entirely from **Admin → AI Management**, with no `.env` editing.

### Step 1 — Get an OpenAI API key (5 minutes)
1. Go to **platform.openai.com**, sign in, open **Settings → Billing** and add credit (for example $5–10).
   Without credit every call fails with "429".
2. Open **API keys → Create new secret key**, name it "Apollo Review" and copy it (it starts with `sk-`).

### Step 2 — Admin → AI Management → "1. AI connection"
| Field | What to enter |
|---|---|
| OpenAI API key | Paste the `sk-…` key. It is saved **encrypted** with your APP_KEY and never shown again (only `sk-…abcd`). Leave it blank later to keep the saved key. |
| Model | `gpt-4.1-mini` (fast, low cost, recommended to start). Any model with structured outputs works. OpenAI currently suggests gpt-5.6 for new projects. |
| Base URL | Leave blank (uses `https://api.openai.com/v1`). |
| AI enabled | ✔ ticked |

Click **Save connection**, then:
- **🔌 Test connection** makes one tiny call and shows ✅ "Connection OK", or ❌ with the exact fix (wrong key, no credit, wrong model, timeout…).
- **✨ Generate sample review** writes Option 1 and Option 2 for a sample 5★ car-service customer, using your live prompt, model and review length,
  so you can check the quality before customers see it.

> A key in `.env` (`OPENAI_API_KEY`) still works as a fallback. The key saved in Admin wins.
> Do not run `php artisan key:generate` after saving the key: the saved key is encrypted with APP_KEY and could no longer be read
> (if that happens, just paste the key again).

### Step 3 — "2. Limits & behaviour"
| Setting | Recommended |
|---|---|
| review_length | `medium` (60–100 words). Use `short` or `long` as you prefer. |
| max_output_tokens | `800` for gpt-4.x · `2000` for gpt-5.x (these models use tokens to "think"; too low gives "incomplete_output") |
| timeout_seconds | `25` |
| retry_limit | `1` |
| regenerations_per_session | `2` |
| monthly_budget_inr | e.g. `2000`. AI pauses for the month when reached. `0` = no limit. |

Add a **model pricing rate** (USD per 1M input/output tokens from OpenAI's pricing page, the USD→INR rate and a date) so the ₹ cost figures are correct.

### Step 4 — Prompt
"3. Review generation prompt": if it says **Active: built-in default**, nothing to do (the professional prompt is used).
If it shows an older saved version (v1, v2…), paste the new prompt from `app/Services/Ai/Prompts.php` and **Save new version**.
The professional style rules are sent with every request either way.

### Step 5 — AI credits per business
AI runs only when the QR's subscription has AI credits left: trial (Settings → Free trial → AI generations),
the plan's **AI allowance**, or **AI packages**. One "Generate" (both options) uses **1 credit**. A failed call gives the credit back.

### What customers see
| Situation | Review page |
|---|---|
| AI on + key OK + credits left | Option 1 (AI), Option 2 (AI), Option 3 (write own) |
| AI off, no key, or no credits | Option 1 and 2 = professional suggestions built from their answers (no AI call), Option 3 = write own |
| AI call fails | Same as above, with a short notice; the credit is returned |

### Troubleshooting (shown automatically by "Test connection")
| Error | Fix |
|---|---|
| not_configured | Paste the API key and save. |
| invalid_key (401) | Create a new key and paste it again. |
| rate_limited (429) | Add credit in OpenAI Billing, or wait a minute. |
| http_400 | Wrong model name or no structured-output support. Use gpt-4.1-mini. |
| http_404 | The base URL must end with `/v1` (or leave it blank). |
| timeout | Raise timeout_seconds, or ask your host to allow outgoing HTTPS to api.openai.com. |
| incomplete_output | Raise max_output_tokens (2000). |
| budget_exhausted | Raise monthly_budget_inr or set 0. |

Files: `app/Services/Ai/OpenAiClient.php`, `app/Services/Ai/AiException.php`, `app/Http/Controllers/Admin/AiController.php`,
`resources/views/admin/ai.blade.php`, `app/Services/Subscription/EntitlementService.php`. No migration and no route changes.