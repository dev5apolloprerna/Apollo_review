# User Guides

## Business customer
1. **Sign up** at `/signup` (no card). Verify your e-mail.
2. **Onboarding**: business details → products/services → Google review link (use "Test Google Review Link") → questions (AI, template or manual) → preview → **Activate** (starts your free trial).
3. **QR**: My QR Campaigns → download PNG/SVG/PDF poster or print artwork; display it. Your QR never changes — even when you renew or change your Google link.
4. **Questions**: edit the draft, drag to reorder, publish. Older feedback keeps its original questions.
5. **Plans**: My Subscriptions → Upgrade/Renew; Buy Additional QR (create the campaign first); Buy Additional AI. Optional auto-renew needs a separate authorisation and can be cancelled anytime.
6. **Acrylic stand**: Order Acrylic Stand → choose campaign → preview & approve wording → checkout with delivery address → track in My Orders.
7. **Billing**: download tax invoices, credit notes and payment receipts; manage billing profiles (GSTIN for B2B invoices).
8. **Feedback & analytics**: private feedback, AI draft activity, scans, completions, Google-link clicks (clicks are not confirmed reviews).
9. **Settings**: change password, revoke partner access, request account deletion.

## Reseller
1. Apply at `/reseller/apply`; wait for approval (status page).
2. Share your referral link/QR (Referral Link & QR) or **Add Customer** (customer sets their own password).
3. Track customers, trials, expiring subscriptions; send renewal reminders with a payment link.
4. **Commission model**: Commission Earnings (pending → available after the hold period), add Payout Details, Request payout, download statements.
5. **Wallet model** (if enabled): top up, then *Purchase with wallet* on a customer page; invoices and receipt vouchers under Invoices & Statements.
6. Use Marketing Materials; never promise rankings, guaranteed reviews or income.

## Super Admin
1. First login: enrol 2FA; change password; create staff admins with roles.
2. **GST & Invoice Settings** (company profile) and **GST Categories** with your CA; mark production-ready.
3. **Catalogue**: plans, AI packages, coupons, stand product, industries & templates, AI management (model, limits, budget, prompts).
4. **Settings**: trial, subscriptions, combos, reseller, wallet, tax-related and finance assumptions.
5. **Customers**: search, view, suspend, notes, transfer reseller, grant complimentary QR/subscriptions; **Subscriptions** → Extend (preview → confirm) or Add AI credits or send a paid-extension link.
6. **Resellers**: approve applications, set models/pricing profile, verify payout details; activate **Commission Rules**; approve/hold commissions; process payouts with UTR; wallet adjustments.
7. **Finance**: dashboard, orders (request refunds; another admin approves), invoices (bulk ZIP), credit notes, settlements (CSV import & resolve), expenses, GST reports, Reports & Exports (queued XLSX/PDF, 24 h signed links).
8. **Fulfilment**: move stand orders through printing → QC → packed → dispatched (add shipment) → delivered.
9. **Content**: pages, policies (versioned; require re-acceptance for significant changes), blog, FAQs, verified testimonials, notification templates, support tickets, audit logs.

## CA / accounting export guide
- **Reports & Exports**: *Sales register* (two sheets: invoice-level with payment/settlement/refund columns, and line-level — invoice totals are never repeated on lines), *B2B/B2C*, *GST summary* (by supply type & rate, credit notes, B2C-large), *HSN/SAC*, *State-wise*, *Credit notes*, *Payments & gateway deductions*, *Settlements*, *Expenses* (ITC flags), reseller commissions/payouts/wallet statements, complimentary & extension reports.
- Filters: date range or FY code (e.g. `2627` = 1 Apr 2026–31 Mar 2027), B2B/B2C, place of supply, GSTIN, reseller, customer.
- XLSX: frozen header, auto-filter, INR formats, identifiers stored as text, subtotal row, export metadata sheet; cells are formula-injection safe.
- Wallet top-ups are advances (receipt vouchers), not sales; reseller-associated sales are counted once.
