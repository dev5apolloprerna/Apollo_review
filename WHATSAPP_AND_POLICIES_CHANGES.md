# WhatsApp review link + Terms and Refund policy (16 Dec 2026)

This package (v8) replaces the earlier ones from today (the "Send on WhatsApp" page and in-app templates are gone; Meta approves the message now).

## 1. Change the button in Meta first
WhatsApp Manager → Message templates → template `alerts` (English US, ID `1906124394035266`) → Edit → button **Share Your Review**:
- URL type: **Dynamic**
- URL: `https://myaireviews.in/w/` (Meta adds `{{1}}` at the end; use the address the site really runs on)
- Sample: `https://myaireviews.in/w/abc123def456gh`

`alerts` originally opened `https://vbcardindia.com/`. If VB Card India still uses it, create a separate template and set `WHATSAPP_TEMPLATE_ID`, `WHATSAPP_TEMPLATE_NAME` and `WHATSAPP_TEMPLATE_LANGUAGE` in `.env`.

Submit and wait for approval. The app adds each client's own link. The header variable is the client's name.

## 2. Install
1. Back up the database and files. Copy the files in this package over the project (same folders).
2. Add to `.env` (never commit it):
   - `WHATSAPP_TOKEN` – permanent System User token with `whatsapp_business_messaging`, plus `whatsapp_business_management` (the app checks the button's website before sending; without this nothing is sent)
   - `WHATSAPP_PHONE_NUMBER_ID` – WhatsApp Manager → API Setup (not the phone number itself)
   - Nothing for the template: name `alerts`, language `en_US` and the ID are already in `config/whatsapp.php`, the one file for all WhatsApp settings. Only if the header in Meta shows `{{customer_name}}` and not `{{1}}`, add `WHATSAPP_TEMPLATE_HEADER_VARIABLE=customer_name`
   - `WHATSAPP_APP_SECRET` – Meta app → Settings → Basic
   - `WHATSAPP_VERIFY_TOKEN` – any long random text you choose
   - `APP_URL` must be the real site address
3. `php artisan migrate --force`, `php artisan optimize:clear`, and `npm run build` if the site uses `public/build`.
   If `migrate` cannot be used, run `database/sql/upgrade_2026_12_16_whatsapp.sql` once in phpMyAdmin.
4. Meta app → WhatsApp → Configuration: callback URL `https://myaireviews.in/webhooks/whatsapp`, the same verify token, subscribe to **messages**. Without it, messages are sent but stay on "Awaiting Delivery" and STOP replies are not seen. An app has one callback URL: if another tool already uses it, do not replace it without checking.
5. Admin → Customers → **WhatsApp Clients**: the Connection box must say "Ready to send". Otherwise it states what to fix. It also shows the sending number, Meta's account check (payment, restrictions) and whether delivery reports arrive.
6. Send one message to your own number.

## How it works
- Business Profiles → **Share review link** on each profile → client name, WhatsApp number, link type, consent → sent through Meta.
- Link type **AI review page** opens the profile's QR page; **Direct Google review** opens that profile's own Google review link. Both use `/w/<code>`, so opens are recorded.
- If a profile has several active QR campaigns, the newest one is used. The profile needs a running plan.
- Same client + same profile: once in 24 hours. Limit: 100 messages per business account per month (Admin → System Settings → WhatsApp).
- Messages go to WhatsApp and WhatsApp Business numbers in the same way; the app never checks the account type. Marketing templates are subject to Meta's per-person limit (code 131049), so some people may not get them. After 131049 the app blocks another try to that number for 24 hours.
- When sending fails, the popup shows the real reason from Meta and what to fix. Turn this off for businesses after setup: Admin → System Settings → WhatsApp.
- Clients are listed under **WhatsApp Clients** for the business, and for all businesses in admin.

## Database
- `whatsapp_clients`: business account, name, mobile, consent time, STOP time. Unique per business account and mobile.
- `whatsapp_messages`: client, profile, campaign, sender, link code, review type, status, Meta message id, error, opened time.

Deleting a profile or account deletes its clients; numbers that replied STOP are kept so they are not messaged again.

## Policies
Content → Website CMS & Policies: save address, email and phone in *Site identity & footer*, then open Terms and Conditions and Refund and Cancellation Policy → *Load ready draft* → read → *Publish version*. The Terms and the Privacy Policy page now describe WhatsApp messages sent from our number.
