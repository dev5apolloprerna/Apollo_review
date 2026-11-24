# Apollo Review

AI-powered customer feedback & review-assistance SaaS by **Apollo Infotech** (Gujarat, India).
Laravel 11 · PHP 8.2+ · MySQL 8 · Blade + Tailwind + Alpine · OpenAI Responses API · Razorpay.

Three separately-authenticated portals plus a public site and a login-free QR flow:

| Portal | URL | Guard / table |
|---|---|---|
| Business customer | `/login` → `/dashboard` | `web` / `users` |
| Reseller | `/reseller/login` → `/reseller/dashboard` | `reseller` / `reseller_users` |
| Super Admin | `/admin/login` → `/admin/dashboard` (TOTP 2FA) | `admin` / `admins` |
| Public QR | `/r/{public_id}` | none |

## Quick start (local)

```bash
composer install
npm install && npm run build
cp .env.example .env && php artisan key:generate
# create the MySQL database named in .env, then:
php artisan migrate --seed
php artisan storage:link
php artisan serve                      # http://localhost:8000
php artisan queue:work                 # invoices/e-mails/exports (separate terminal)
php artisan schedule:work              # trials, renewals, commissions (separate terminal)
```

Sign in to `/admin/login` with `APOLLO_ADMIN_EMAIL` / `APOLLO_ADMIN_PASSWORD` from `.env`, enrol 2FA, then
**change the password**. Add Razorpay **test** keys and an OpenAI key in `.env` to exercise payments and AI.

## Tests

```bash
php artisan test                 # PHPUnit unit + feature suites (sqlite in-memory)
php tests/domain/run.php         # framework-free GST/commission/TOTP/GSTIN checks (no composer needed)
```

## Before go-live (must be done by Apollo Infotech)

1. Admin → **GST & Invoice Settings**: real legal name, GSTIN, address; tick *production-ready* (live invoices are blocked until then).
2. **CA confirmation** of SAC/HSN codes and rates in *GST Categories* (seeded values are placeholders), e-invoicing applicability, TDS/GST on reseller commission (settings), GST timing on wallet advances.
3. **Legal approval** of every policy (seeded texts are marked *Draft template — pending legal review*).
4. Review & activate the suggested commission rules (seeded **inactive**).
5. Prices for additional-QR plans and AI packages were not in the brief; seeded placeholders (₹149/₹1,499 QR, ₹99/₹399 AI) must be confirmed.
6. Razorpay live keys, webhook secret, Razorpay plan IDs on plans used for auto-renew.
7. Business/tax/legal approval before enabling the reseller **wallet** model on any reseller.

Documentation lives in [`docs/`](docs/).
# Apollo_review
