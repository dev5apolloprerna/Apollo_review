# Testing Report

## Executed in the build environment
The build sandbox had no internet access, so `composer install` (Laravel, dompdf, Excel, QR libraries) could not run there.
What was verified:

| Check | Result |
|---|---|
| `php -l` on every PHP file (app, routes, config, database, tests, bootstrap) | ✅ no syntax errors |
| Every `view()`/`@extends`/`@include` target exists | ✅ |
| Every `route('…')` name used in PHP/Blade/navigation is defined | ✅ |
| Every `App\…` class reference resolves to a file; short class names are imported | ✅ |
| Blade directive balance (`@if/@foreach/@section/…`) | ✅ |
| `php tests/domain/run.php` — framework-free GST, money, commission, FY numbering, GSTIN checksum, TOTP RFC 6238 vectors, safe redirect, Razorpay signatures, formula injection, amount in words | ✅ **53 / 53 passed** |

Key verified figures: ₹1,499 incl. 18 % → taxable ₹1,270.34, CGST ₹114.33, SGST ₹114.33 / IGST ₹228.66 · ₹349 stand → taxable ₹295.76 ·
20 % commission = ₹254.07 · half refund reverses ₹127.04 · `AR/2627/000001`, FY rolls over on 1 April.

## To run on your machine (after `composer install`)
`php artisan test` runs the PHPUnit suites (SQLite in-memory, HTTP faked for OpenAI and Razorpay):

- `tests/Unit/DomainMathTest.php` — GST (intra/inter, exclusive, discounts, rounding, multiple rates, place of supply), commission, FY, invoice number limit, GSTIN, TOTP, redirects, signatures, formula injection.
- `tests/Feature/PortalIsolationTest.php` — portals render; customer creds fail on admin/reseller; cross-portal route protection; admin 2FA enforcement; cross-tenant 404s; reseller cannot view unassigned customer; permission-limited admin blocked from finance.
- `tests/Feature/TrialAndAiTest.php` — trial start & limits; trial ends at 5th success with 5th draft retained; failed generations not charged; reservation cannot exceed allowance; negative feedback not gated & Google always reachable; expired plan keeps QR without payment prompts; prompt-injection text wrapped as data.
- `tests/Feature/PaymentInvoiceCommissionTest.php` — server-side pricing & GST; inter-state B2B IGST; invalid webhook signature; duplicate webhook + callback race → one activation/invoice/commission (₹254.07); amount mismatch never activates; renewal extends from paid-through date; full refund → credit note, commission reversal, nothing deleted; issued invoice immutable.
- `tests/Feature/ExtensionWalletPayoutTest.php` — extension from expiry vs today; audit + no revenue; trial time-only extension doesn't restore AI; mandate conflict requires resolution; permission enforcement; wallet idempotency/overspend/reconciliation; payout reservation, concurrent-request block, rejection release, minimum threshold.
- `tests/Feature/ResellerAttributionTest.php` — referral signup; no silent reassignment; self-referral block; admin transfer needs reason; invitation never sets a password; unapproved reseller blocked.
- `tests/Feature/InvoiceNumberingTest.php` — gap-free per series/FY; must run inside a transaction.
- `tests/Feature/ExportTest.php` — every report builds; export download signed + owner-only.

Expect to fix small framework-integration issues on the first run, since these suites have not yet been executed.

## Still to do on staging
Razorpay test-mode end-to-end (purchase, failure, refund, auto-renew, settlement import), real OpenAI calls in all three languages,
PDF visual review of invoices/credit notes by the CA, MySQL-specific analytics queries (`DATE_FORMAT`), load test of the public QR endpoints,
and a security review (headers, rate limits, file uploads).
