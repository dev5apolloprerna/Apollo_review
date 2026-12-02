# Reseller changes — Dec 2026

## What changed

| Requirement | How it works now |
|---|---|
| Resellers are created from Admin only | **Admin → Resellers → Add Reseller** (`resellers.manage` permission). The account is active immediately and gets a reseller code. The public `/reseller/apply` form and route are removed; old links now redirect to the partner info page, which says "Contact us". |
| Login ID and password emailed to the reseller | The login ID is the reseller's email. A random temporary password is emailed by `ResellerCredentials` (mail only, not queued, so the password is never stored in the DB, jobs or notification logs). On first login the reseller **must** set their own password and accept the Reseller Agreement (`/reseller/welcome`). Admin can click **Reset & email new login** on the reseller page. |
| Product-wise reseller discount agreed at creation | There is a new table, `reseller_product_discounts`, with one row per reseller and product (plan, AI package or acrylic stand). Each row holds a % or a fixed ₹ per unit, and a flag for whether it also applies to renewals. You set it on the Add Reseller form and edit it later on the reseller page. `CommissionService` uses it **before** the generic Commission Rules. Earned commission keeps a snapshot of its rate. |
| Reseller creates customers; mobile number unique | Mobile numbers are normalised to 10 digits (`App\Support\Mobile`: +91, spaces and leading 0 are stripped). They are unique through validation **and** a DB unique index on `users.mobile`, and a race between two resellers is caught. The error message never says which reseller owns the number. Resellers cannot add themselves. |
| Reseller sees only their own customers | This already worked through `reseller_customer_assignments.is_current` plus `ownsCustomer()`, and it is unchanged. Customer search now also matches email and mobile. |
| Customer renewal payment visible to the reseller (for commission) | **Reseller → Renewals & Commission** lists each paid renewal (manual checkout or card auto-renew). Each row shows the customer, mobile, QR/plan, amount, payment method, new expiry, the commission and its status. Totals appear at the top. The reseller also gets a `reseller_customer_renewed` email and in-app notification for each renewal. |

## Deploy steps
1. Copy the files over (same paths).
2. **Delete** `resources/views/auth/reseller/apply.blade.php` (nothing references it any more).
3. `php artisan migrate`. If it stops with "duplicate numbers exist", fix those customers first. The migration normalises existing numbers before it checks.
4. `php artisan route:clear && php artisan view:clear`.
5. Test: create a reseller, receive the email, log in, set a password, add a customer, try the same mobile from a second reseller (it should be blocked), then pay a renewal as that customer and check the Renewals page and the commission.

## Notes
- The setting `reseller.auto_approve` is no longer used and can be removed from Settings.
- Legacy pending applications (if any) can still be approved from the reseller page.
- The product discount is paid to the reseller as commission. It does **not** reduce the price the customer pays.

---

## Update: resellers can pay for a customer's subscription or renewal

**Reseller → My Customers → (customer) → Pay subscription / renewal.** Each QR row also has a **Pay renewal** / **Pay subscription** link that preselects that QR and its current plan.

- The reseller picks the customer's QR campaign and a plan. The system decides on its own whether this is a new subscription or a renewal.
- **Price = customer price − the reseller's product-wise discount**, taken off up front. The renewal discount applies only when the plan's discount is marked "also on renewals" and the reseller has renewal commission turned on.
- **No commission is recorded** for these orders, because the discount was already given. This stops the reseller being paid twice.
- Payment is online through Razorpay (card, UPI or net banking). The prepaid wallet is **not** needed. The existing "Purchase with wallet" (wholesale price) option still works for resellers who have the wallet turned on.
- The **tax invoice goes to the reseller's billing profile**, because the reseller is the payer. A reseller with no billing details is sent to Profile first.
- The customer's subscription is activated or extended exactly as when the customer pays. That happens only after the payment is verified, by the browser callback or the webhook. The customer also gets the usual "renewal successful" email.
- The renewals page and the customer page show **Paid by: You / Customer**. Reseller-paid rows show the discount instead of a commission.
- The order records `purchaser_type = reseller` and `channel = reseller_referral`, with `meta.paid_by_reseller` and `meta.reseller_discount` on the item. No database change is needed for this part.

Files for this update: `CustomerPaymentController` (new), `CheckoutService`, `PricingService`, `CommissionService`, `routes/reseller.php`, `reseller/customers/pay.blade.php` (new), `reseller/customer-pay.blade.php` (new), `reseller/customers/show.blade.php`, `reseller/renewals.blade.php`.
