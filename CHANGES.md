# Email + 419 fix — what changed and how to apply

Copy the files in this zip over your project (same folders), then follow the steps below.

## Changed files

| File | What changed |
|---|---|
| `.env` | `APP_URL=http://127.0.0.1:8000` (must match the browser address), `SESSION_DOMAIN=null`, mail password quoted, help comments for SMTP errors |
| `app/Http/Middleware/PortalSessionCookie.php` | Fixes **419 Page Expired** on plain `http://` (local): strips `__Host-`/`__Secure-` cookie prefixes and turns off the Secure flag when the request is not HTTPS and the app is not in production. Production over HTTPS is unchanged. |
| `routes/console.php` | 1) **Queue worker** started by the scheduler every minute, so queued emails actually leave the server. 2) New command `php artisan apollo:mail-test you@gmail.com` that shows the real SMTP error. |
| `app/Services/Notifier.php` | If sending fails, the "already sent" (dedupe) row is removed, so the email can be sent again later instead of being blocked forever. |
| `app/Notifications/TemplateNotification.php` | 3 retries with back-off; on final failure logs the error and removes the dedupe row. |

## Steps — local (127.0.0.1:8000)

```bash
php artisan migrate            # makes sure sessions / jobs / failed_jobs tables exist
php artisan optimize:clear     # clears cached config/routes/views
php artisan apollo:mail-test your@gmail.com
```
- `✔ Sent` → SMTP works. `✘ SMTP failed: ...` → fix what the message says (see comments in `.env`).

Then:
1. In Chrome: click the ⓘ left of the address → **Cookies and site data** → delete for `127.0.0.1` (and `localhost`).
2. Stop and start `php artisan serve`.
3. Open **http://127.0.0.1:8000/signup** (always 127.0.0.1, never localhost) and sign up again.
4. In a second terminal keep this running for queued emails:
   ```bash
   php artisan queue:work
   ```

## Steps — server (cPanel)

1. Upload the files, then in Terminal: `php artisan migrate --force && php artisan optimize:clear`
2. In the server `.env` set `APP_URL=https://your-domain/...`, `APP_ENV=production`, `APP_DEBUG=false`.
3. cPanel → **Cron Jobs** → every minute:
   ```
   * * * * * cd /home/USER/public_html/apollo_review && php artisan schedule:run >> /dev/null 2>&1
   ```
   This now also runs the queue worker, so invoices / reminders / ticket emails are sent.
4. Run `php artisan apollo:mail-test your@gmail.com` once to confirm SMTP.
5. cPanel → **Email Deliverability**: make sure SPF and DKIM for `getdemo.in` are "Valid", otherwise Gmail puts mails in Spam or drops them.

## Still not working?

- `SELECT COUNT(*) FROM jobs;` growing → worker not running (cron missing).
- `SELECT exception FROM failed_jobs ORDER BY id DESC LIMIT 1;` → the real mail error.
- `storage/logs/laravel.log` → errors from credential / reset emails.
- `notification_templates` table: the template key must exist with `is_active = 1`, otherwise `Notifier` sends nothing (a warning is written to the log).

## Security

Your `.env` (SMTP password, Razorpay secret, APP_KEY) is uploaded in the project files. Change the mailbox password in cPanel, remove `.env` from the shared project, and share only a `.env.example` without real values.
