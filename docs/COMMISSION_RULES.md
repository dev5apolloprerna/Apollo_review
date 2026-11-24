# Commission Rules

- Earned only on **verified-paid** orders of customers attributed to an operational, commission-enabled reseller (channel `reseller_referral`). Wallet/wholesale orders earn margin, not commission, unless `reseller.commission_on_wallet_orders` is enabled.
- Item types: subscription_new, subscription_renewal (only if renewal commission enabled for the reseller), additional_qr, ai_package, acrylic_stand.
- **Rule selection** (`CommissionService::ruleFor`): active + approved rules; most specific wins — reseller+plan › reseller › global+plan › global. Rules are percent of basis or fixed ₹ per unit (capped at basis). Activating a rule records the approving admin.
- **Basis** = line taxable value (GST-exclusive) after allocated discounts; optionally less a proportional share of actual gateway fees. Never GST, shipping, refunds, failed payments or complimentary grants. Coupons can be marked non-commissionable.
- Example: ₹1,499 incl. 18 % → taxable ₹1,270.34 → 20 % = **₹254.07** (verified in tests).
- **Snapshot**: rule id, type, value and basis method stored on each entry; later rate changes never alter it.
- **Dedupe**: one earning per order item (`earn:{item}` unique) — repeated webhooks/callbacks cannot duplicate.
- **Statuses**: pending → (hold period) → available (or approved when auto-approve is off) → payout_requested → processing → paid; on_hold / rejected / reversed.
- **Refunds**: proportional reversal entry (`refund taxable / original taxable`). Unpaid commission is reversed immediately; already-paid commission becomes a negative *adjustment* netted against future payouts. Original entries are never deleted.
- Commission statements are **not** GST invoices; GST-registered resellers invoice Apollo for their commission per policy.
