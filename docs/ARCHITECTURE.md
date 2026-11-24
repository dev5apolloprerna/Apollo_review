# Architecture

## Layout

```
app/
  Admin/            SettingsSchema (all editable settings + defaults), Resources (config-driven admin CRUD)
  Exports/          XLSX sheet writers (formula-injection-safe)
  Http/Controllers/ Auth/ Public/ Customer/ Reseller/ Admin/ Webhooks/
  Http/Middleware/  PortalSessionCookie, AdminTwoFactor, RequireAdminPermission, EnsureResellerActive, …
  Jobs/             RenderAndEmailInvoice, GenerateReportExport
  Models/           Eloquent models; Concerns/Immutable (financial docs & ledgers), Concerns/Auditable
  Services/
    Ai/             OpenAiClient (Responses API, json_schema), QuestionGenerator, ReviewGenerator, AiAllowanceService, Prompts
    Billing/        CheckoutService, PricingService, CouponService, FulfilmentService, InvoiceService, RefundService,
                    DocumentSequence, RenewalOrderFactory
    Finance/        FinanceReportService, ReportCatalog, SettlementImportService
    Payments/       RazorpayGateway, PaymentService
    Reseller/       ResellerService, CommissionService, WalletService, WalletPurchaseService, PayoutService
    Subscription/   EntitlementService, TrialService, SubscriptionService, ExtensionService
    Questionnaire/  QuestionnaireService;  Qr/QrCodeService;  Tax/TaxService
    CampaignService, PublicReviewService, PhysicalOrderService, PolicyService, Notifier, AuditLogger
  Support/          Framework-free maths & security: Money, Gst/GstCalculator, FinancialYear, Gstin, Totp,
                    CommissionMath, RazorpaySignature, SafeRedirect, SpreadsheetSafe, AmountInWords
  View/             Navigation (per-portal sidebars), QrStrings (EN/HI/GU)
routes/  web.php (public + QR + customer auth), customer.php, reseller.php, admin.php, webhooks.php, console.php (scheduler)
```

## Key principles

- **Money is integer paise** everywhere; GST is computed with integer round-half-up (`Support/Gst`).
- **Server-side pricing only.** The browser sends item IDs; `CheckoutService` prices, discounts and taxes.
- **Activation only after verified capture** (`PaymentService::confirmCaptured`, row-locked, idempotent).
- **Snapshots** of plan terms (on subscriptions), billing/supplier details (on orders/invoices), commission rules and artwork.
- **Immutability**: invoices, credit notes, receipt vouchers, wallet ledger rows, extension logs and policy versions cannot be edited/deleted (`Concerns/Immutable`). Corrections go through credit notes, reversal and adjustment entries.
- **Entitlement is computed live** on each request (`Subscription::isUsable`, `EntitlementService`), not only by cron.
- **No review gating**: the public flow never branches on sentiment; Google is reachable from every screen.
- **Separate portals**: separate tables + guards + session cookies; admin requires TOTP 2FA and per-action permissions.

## Request flows

- **QR**: `/r/{id}` → start session → submit answers (validated per type) → generate (reserve allowance → OpenAI → validate → consume/release) → edit/copy → `/r/{id}/google` (validated redirect, click logged).
- **Purchase**: checkout → order (pending) → Razorpay order → checkout.js → callback (signature + fetch) and/or `payment.captured` webhook → `FulfilmentService` (entitlements → coupon → invoice → commission) → queued PDF + e-mail.
- **Auto-renew**: customer authorises Razorpay subscription starting at current expiry → `subscription.charged` webhook → renewal order at the **authorised** amount → same fulfilment path.
