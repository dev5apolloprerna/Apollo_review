# WhatsApp packages, purchase separation and reseller terms (17 Dec 2026)

## Deploy on cPanel (in this order)
1. Back up the database and the site files.
2. **Database first.** phpMyAdmin → your database → Import → `database/sql/upgrade_2026_12_17_whatsapp_packages.sql`. It is safe to run twice. It needs `upgrade_2026_12_16_whatsapp.sql` and the 11 December update first.
   - Do not also run `php artisan migrate`. In the 3 December database dump, some older updates were never recorded in the `migrations` table, so `migrate` stops on them.
   - If phpMyAdmin stops in PART 2 (foreign keys), the app still works. Keep the error text and check it later.
3. Upload the zip to the project root and extract it, overwriting files.
4. Run `php artisan optimize:clear`. If the site uses `public/build`, also run `npm run build`.
5. Check that the cron job `php artisan schedule:run` runs every minute. It returns credits of messages Meta never confirmed.
6. Admin → Catalogue → **WhatsApp Message Packages**: set prices on the four samples (they are off and have no price) and activate them. **Until a business has a package it cannot send WhatsApp messages.** The old limit of 100 messages per month is gone.
7. Admin → Content → Website CMS & Policies: publish the real Terms, Privacy Policy, Reseller Agreement and Reseller Terms. The dump still has "Draft template, pending legal review" there, and resellers now see the full text. Tick "requires re-acceptance" if resellers who already accepted must accept again.
8. Ask your CA to confirm the SAC code and GST rate of the new tax category `whatsapp_messages` (set to 998314, 18%).
9. Test: buy the smallest package with one business, send one message to your own number, and check that the balance goes down by 1.

To go back: restore the old files. The old code ignores the new tables and columns.

## When a credit is used
One credit is used when **Meta accepts the message** (returns a message id).

| Event | Credit |
|---|---|
| Just before sending | 1 credit is held, so parallel sends cannot go below zero |
| Meta accepts | Used |
| Meta refuses, or no connection | Returned at once |
| Accepted, later reported as failed | Returned once |
| Time-out, result unknown | Held until the delivery report, or returned after 24 hours |
| Same webhook again | No change |
| Retry | A new message with its own credit |

Each package has its own balance and expiry. The one that expires first is used first. A renewal adds a new package. A full refund removes what is left. Refunds and returns need the WhatsApp webhook to work.

## Who sees what
- `orders.purchaser_type` + `purchaser_id` = who bought. `business_account_id` = the business that benefits. The same fields are on `whatsapp_package_purchases`.
- `order_items.term_starts_at` / `term_ends_at` = the period each subscription purchase paid for. If a reseller and a customer both extend the same QR, their purchases stay separate.
- The customer sees only its own purchases. For a reseller purchase it sees one line, "managed by your partner", without plan, price, dates or balance. Without that line it would be asked to pay for a QR that already works. The text is in `resources/views/customer/partials/managed-plan.blade.php`.
- Emails about reseller purchases, renewals, failed payments and refunds go to the reseller.
- The reseller sees its own purchases, and the customer's WhatsApp purchases only while the customer allows partner access. Admin sees everything with "Purchased by".

## Reseller terms
After the temporary-password step, the reseller sees the full text, one checkbox and Accept & Continue. No other portal page opens before that. Date, time, IP and browser are stored in `reseller_users` and `policy_acceptances`. Resellers who accepted earlier are not asked again, unless a newer version requires it.

## New files
- `app/Http/Controllers/Customer/WhatsappPlanController.php`
- `app/Http/Controllers/Reseller/WhatsappPackageController.php`
- `app/Models/Concerns/RecordsTermsAcceptance.php`
- `app/Models/WhatsappCreditTransaction.php`
- `app/Models/WhatsappPackage.php`
- `app/Models/WhatsappPackagePurchase.php`
- `app/Services/Subscription/CustomerPlanVisibility.php`
- `app/Services/Whatsapp/WhatsappCredits.php`
- `database/migrations/2026_12_17_000001_whatsapp_packages_and_purchase_ownership.php`
- `database/sql/upgrade_2026_12_17_whatsapp_packages.sql`
- `resources/views/auth/reseller/terms.blade.php`
- `resources/views/customer/partials/managed-plan.blade.php`
- `resources/views/customer/partials/whatsapp-purchases.blade.php`
- `resources/views/customer/whatsapp-plans.blade.php`
- `resources/views/customer/whatsapp-usage.blade.php`
- `resources/views/reseller/whatsapp/index.blade.php`
- `resources/views/reseller/whatsapp/show.blade.php`
- `resources/views/shared/whatsapp-empty.blade.php`
- `resources/views/shared/whatsapp-usage.blade.php`
- `tests/Feature/PurchaseVisibilityAndResellerTermsTest.php`
- `tests/Feature/WhatsappPackagesTest.php`
- `WHATSAPP_PACKAGES_CHANGES.md`

## Changed files
- `app/Admin/Resources.php`
- `app/Admin/SettingsSchema.php`
- `app/Http/Controllers/Admin/CustomerController.php`
- `app/Http/Controllers/Admin/ResellerController.php`
- `app/Http/Controllers/Admin/ResourceController.php`
- `app/Http/Controllers/Admin/SubscriptionController.php`
- `app/Http/Controllers/Admin/WhatsappController.php`
- `app/Http/Controllers/Api/BusinessController.php`
- `app/Http/Controllers/Auth/ResellerAuthController.php`
- `app/Http/Controllers/Customer/AnalyticsController.php`
- `app/Http/Controllers/Customer/BillingController.php`
- `app/Http/Controllers/Customer/BusinessProfileController.php`
- `app/Http/Controllers/Customer/CampaignController.php`
- `app/Http/Controllers/Customer/CheckoutController.php`
- `app/Http/Controllers/Customer/DashboardController.php`
- `app/Http/Controllers/Customer/SubscriptionController.php`
- `app/Http/Controllers/Customer/WhatsappController.php`
- `app/Http/Controllers/Reseller/CustomerPaymentController.php`
- `app/Http/Controllers/Reseller/SalesController.php`
- `app/Http/Controllers/Reseller/WalletController.php`
- `app/Http/Controllers/Webhooks/WhatsappWebhookController.php`
- `app/Http/Middleware/EnsureTermsAccepted.php`
- `app/Models/Order.php`
- `app/Models/OrderItem.php`
- `app/Models/ResellerProductDiscount.php`
- `app/Models/ResellerUser.php`
- `app/Models/Subscription.php`
- `app/Models/User.php`
- `app/Models/WhatsappClient.php`
- `app/Models/WhatsappMessage.php`
- `app/Providers/AppServiceProvider.php`
- `app/Services/Billing/CheckoutService.php`
- `app/Services/Billing/FulfilmentService.php`
- `app/Services/Billing/RefundService.php`
- `app/Services/BusinessDeletionService.php`
- `app/Services/Finance/FinanceReportService.php`
- `app/Services/Finance/ReportCatalog.php`
- `app/Services/Payments/PaymentService.php`
- `app/Services/PolicyService.php`
- `app/Services/Reseller/CommissionService.php`
- `app/Services/Reseller/ResellerService.php`
- `app/Services/Subscription/SubscriptionService.php`
- `app/Services/Whatsapp/ReviewRequestService.php`
- `app/Services/Whatsapp/WhatsappCloud.php`
- `app/Services/Whatsapp/WhatsappException.php`
- `app/View/Navigation.php`
- `app/View/RenewalNotices.php`
- `resources/views/admin/customers/show.blade.php`
- `resources/views/admin/finance/dashboard.blade.php`
- `resources/views/admin/resellers/_discounts.blade.php`
- `resources/views/admin/subscriptions/index.blade.php`
- `resources/views/admin/subscriptions/show.blade.php`
- `resources/views/auth/reseller/first-login.blade.php`
- `resources/views/customer/billing/index.blade.php`
- `resources/views/customer/campaigns/index.blade.php`
- `resources/views/customer/campaigns/show.blade.php`
- `resources/views/customer/dashboard.blade.php`
- `resources/views/customer/profiles/_share.blade.php`
- `resources/views/customer/profiles/index.blade.php`
- `resources/views/customer/subscriptions.blade.php`
- `resources/views/customer/whatsapp-clients.blade.php`
- `resources/views/reseller/customer-pay.blade.php`
- `resources/views/reseller/customers/show.blade.php`
- `resources/views/reseller/pricing.blade.php`
- `resources/views/reseller/purchase.blade.php`
- `resources/views/reseller/subscriptions.blade.php`
- `routes/admin.php`
- `routes/console.php`
- `routes/customer.php`
- `routes/reseller.php`
- `tests/Feature/WhatsappAndPolicyDraftTest.php`
- `tests/TestCase.php`
