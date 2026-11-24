# Project Plan

Modular monolith (Laravel 11). Every module ships UI + backend + validation + server-side authorization + audit
logging + tests. All ten phases are implemented in this codebase; the table records what each phase covers and
what remains for Apollo to configure or verify.

| Phase | Delivered | Apollo action before production |
|---|---|---|
| 1 Foundation | 3 guards/tables, isolated session cookies, roles & permissions, tenancy (`own` checks), public site, 3 dashboards | Change seeded admin password; enrol 2FA |
| 2 Business & questionnaire | 5-step onboarding, profiles, industries, products/services, versioned questionnaire builder (9 types, drag-drop), AI question generation, templates | Review industry AI context & templates |
| 3 QR & AI review | Permanent QR URLs, PNG/SVG/PDF/print artwork, mobile flow (EN/HI/GU), atomic AI allowance, draft edit/copy/regenerate, safe Google redirect, analytics | OpenAI key; choose model & budget |
| 4 Subscription & tax | Dynamic plans, trial (days OR generations), snapshots, extra QR, AI packs, Admin extensions & complimentary grants, GST engine, billing profiles, GSTIN checksum | CA review of tax categories |
| 5 Payments & invoices | Razorpay orders, signature + webhook verification, idempotent activation, renewals, auto-renew mandates, grace periods, GST invoices + PDFs + e-mail, refunds, credit notes | Razorpay keys, webhook, plan IDs |
| 6 Reseller | Applications/approval, codes & referral cookie, attribution, invitations, commission engine, hold/approve/reverse, wallet ledger, wholesale purchase, payouts, statements | Activate commission rules; legal sign-off for wallet |
| 7 Physical product | Artwork approval snapshot, print PDF, combo offers, fulfilment statuses, shipments, tracking notifications | Confirm stand HSN/rate & delivery charge |
| 8 Finance | Finance dashboard, sales registers (invoice & line), B2B/B2C, GST/HSN/state summaries, settlements import & reconciliation, expenses/ITC, profitability, XLSX/PDF exports, bulk ZIP | CA review of report formats |
| 9 CMS & admin | Blog (scheduled), page CMS, versioned policies with acceptance records, FAQs, testimonials (verified only), marketing materials, notification templates, support tickets, audit log | Legal approval of policies |
| 10 Production readiness | Tests, security headers, rate limits, queues, scheduler, deployment guide | Run test suite on staging; sandbox payment tests; backups & monitoring |

See `DEVELOPMENT_PROGRESS.md` for module status and `TESTING_REPORT.md` for verification performed.
