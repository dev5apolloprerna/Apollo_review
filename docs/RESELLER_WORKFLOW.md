# Reseller Workflow

1. **Apply** at `/reseller/apply` (GSTIN checksum + state match, PAN format). Status `pending_approval` (optional auto-approval setting).
2. **Admin review** → approve (unique code + referral URL issued, e-mail sent) / reject (reason shared) / suspend / terminate. Suspension never affects customers' own accounts.
3. **Commercial model per reseller**: Model A commission and/or Model B wallet — Model B needs an explicit legal/tax approval tick. Pricing profile assigned for wholesale prices.
4. **Attribution**: `?ref=CODE` sets a first-touch cookie (configurable days); code can also be typed at signup. First valid referral wins; existing customers are never reassigned by links; self-referral blocked; optional attribution duration. Only admins transfer customers (reason + audit + transfer log); earned commissions are not changed.
5. **Onboarding**: reseller enters business/owner/email/mobile → customer receives a single-use activation link, sets their own password and accepts policies. Reseller can never see/set passwords; customer can revoke optional reseller access.
6. **Dashboard**: own customers only — trials, conversions, active/expired/upcoming renewals, eligible sales, commission buckets, wallet, stand orders. Renewal reminders with a secure payment link.
7. **Wallet purchases** (Model B): select assigned customer + campaign + plan/AI pack at wholesale price → atomic debit → entitlement activated → tax invoice to the reseller.
8. **Commissions & payouts**: see COMMISSION_RULES.md and WALLET_AND_PAYOUT_RULES.md.
9. **Marketing**: admin-published library; text templates insert `{{referral_link}}` / `{{reseller_code}}`.
