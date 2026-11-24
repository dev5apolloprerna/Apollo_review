# Deployment Guide

## Server
PHP 8.2+ (bcmath, ctype, curl, dom, fileinfo, gd, intl, mbstring, openssl, pdo_mysql, sodium, zip), MySQL 8, Redis (recommended
for cache/queue), Nginx, Node 20 (build only), HTTPS.

## Steps
```bash
git clone … && cd apollo-review
composer install --no-dev --optimize-autoloader
npm ci && npm run build
cp .env.example .env   # set APP_ENV=production, APP_DEBUG=false, APP_URL=https://…, DB_*, MAIL_*, OPENAI_API_KEY, RAZORPAY_*
php artisan key:generate
php artisan migrate --force --seed
php artisan storage:link
php artisan config:cache && php artisan route:cache && php artisan view:cache
```
Set `SESSION_SECURE_COOKIE=true`, `QUEUE_CONNECTION=redis` (or database), `CACHE_STORE=redis`, `DOCUMENTS_DISK=s3` for S3-compatible document storage.

## Processes
- Cron: `* * * * * cd /var/www/apollo-review && php artisan schedule:run >> /dev/null 2>&1`
- Queue worker (Supervisor): `php artisan queue:work --tries=3 --timeout=600`

## Razorpay
Webhook URL `https://<domain>/webhooks/razorpay` with events payment.*, order.paid, refund.*, subscription.*, payment.dispute.*; put the secret in `RAZORPAY_WEBHOOK_SECRET`. Create Razorpay plans for auto-renewable plans and paste their IDs in Admin → Subscription Plans.

## Nginx
Serve `public/`; deny access to dotfiles; `client_max_body_size 20m`. Static assets from `public/build` can be cached long-term.

## Backups & monitoring
Nightly MySQL dumps + storage (invoices, artwork) backups with off-site copies; monitor queue failures (`failed_jobs`), the `apollo:wallet-reconcile` critical log, webhook errors (`payment_webhooks.error`) and settlement discrepancies.

## Go-live checklist
See README "Before go-live". Run `php artisan test` on staging and complete a full Razorpay **test-mode** purchase, refund and auto-renew cycle.
