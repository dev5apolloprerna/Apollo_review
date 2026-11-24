# Authentication & Permissions

## Isolation
- Three guards backed by three tables (`users`, `reseller_users`, `admins`) — a credential from one table can never authenticate on another guard.
- `PortalSessionCookie` gives `/admin` and `/reseller` their own cookie names and paths; the admin session is 60 minutes and expires on browser close.
- Separate password brokers and reset URLs per portal; reset responses never reveal whether an account exists.
- Session ID regenerated on login, 2FA pass and password change; logout invalidates the session.

## Rate limits
`login` 5/min per email+IP & 20/min per IP · `admin-login` 3/min & 20/hour · `register` 5/hour/IP · public QR 30/min/IP ·
AI generation 4/min & 30/hour/IP plus per-campaign session cap · webhooks 300/min.

## Admin
- TOTP 2FA (RFC 6238) mandatory when `admin.require_2fa` is on (default). Enrolment shows a QR + key; every session must pass the challenge.
- Roles: `super_admin` (all) and seeded `finance`, `support`, `reseller_manager`, `content`. Permissions (see `config/apollo.php`):
  customers.view/manage, subscriptions.extend, entitlements.grant, resellers.view/manage, commissions.approve, payouts.process,
  wallets.adjust, finance.view/manage, invoices.manage, refunds.manage, tax.settings, orders.manage, cms.manage, ai.manage,
  plans.manage, settings.manage, admins.manage, audit.view, reports.export, support.manage.
- Enforced by `admin.can:*` route middleware and re-checked in controllers; menus only hide what the backend already forbids.
- Only a Super Admin can grant the Super Admin role. Refunds use maker-checker (a different admin approves).
- Statutory settings (`tax.settings`) are separated from ordinary commercial settings.

## Tenancy
- Customers: every query is scoped by `business_account_id`; `Controller::own()` returns 404 for foreign records.
- Resellers: only currently-assigned customers (`Reseller::ownsCustomer`); configuration details only while the customer allows reseller access; never passwords; invoices only where the reseller is the invoice recipient.
- Unapproved / suspended resellers are redirected to a status page and cannot onboard customers or use financial features; wallet and commission routes additionally require the model to be enabled.
