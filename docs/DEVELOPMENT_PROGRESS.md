# Development Progress

Status key: ✅ implemented (UI + backend + validation + authorization + audit where applicable) · ⚙️ implemented, needs Apollo configuration/approval · 🔌 integration hook present, provider integration still required.

| Module | Status | Notes |
|---|---|---|
| Public website, SEO, sitemap, robots, structured data | ✅ | CMS-driven; no fabricated testimonials/counts |
| Three login portals, 2FA, permissions, tenancy | ✅ | Separate tables/guards/cookies |
| Onboarding wizard & business profiles | ✅ | |
| Questionnaire builder (9 types, Other, limits, versions, drag-drop) | ✅ | |
| AI question & review generation | ⚙️ | Needs `OPENAI_API_KEY`; model/limits/budget in Admin |
| Dynamic QR (PNG/SVG/PDF/print artwork) | ✅ | |
| Public QR flow (EN/HI/GU), no gating, Google redirect | ✅ | |
| Trial management | ✅ | |
| Plans, additional QR, AI packages, snapshots | ⚙️ | Confirm additional-QR / AI-pack prices |
| Admin extensions & complimentary entitlements | ✅ | Preview/confirm, audit, mandate coordination |
| Razorpay checkout, webhooks, idempotency | ⚙️ | Needs keys + webhook secret |
| Auto-renew (mandates), grace period | ⚙️ | Needs Razorpay plan IDs per plan |
| GST engine, invoices, credit notes, receipt vouchers | ⚙️ | CA must confirm codes/rates; mark tax profile production-ready |
| E-invoicing (IRN) | 🔌 | Columns + flag present; IRP/GSP integration not included |
| Optional mobile OTP & authorised GSTIN verification API | 🔌 | Mobile format/uniqueness enforced; OTP/GST API providers not integrated |
| Reseller applications, attribution, invitations | ✅ | |
| Commission engine, hold/approve/reverse | ⚙️ | Activate seeded rules |
| Wallet ledger & wholesale purchases | ⚙️ | Enable per reseller after legal/tax approval |
| Payouts (manual), statements | ⚙️ | Set TDS/GST settings with CA; automated payout API not integrated |
| Acrylic stand ordering & fulfilment | ✅ | |
| Finance dashboard, registers, GST/HSN/state reports, profitability | ✅ | Estimates, not audited accounts |
| Settlement reconciliation (API + CSV) | ⚙️ | |
| Excel/PDF exports, bulk invoice ZIP | ✅ | Queued, signed 24 h links |
| Expenses & ITC flags | ✅ | |
| Blog, CMS pages, policies (versioned, acceptance records), FAQs | ⚙️ | Policies are drafts pending legal review |
| Notifications (mail + in-app, editable templates, dedupe) | ✅ | SMS/WhatsApp channels not integrated |
| Support tickets, audit logs, admin users/roles | ✅ | |
| Scheduler & queues | ✅ | |
| Customer staff sub-users | 🔌 | `users.role` supports `staff`; invite-staff UI not built |
