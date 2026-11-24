# Wallet & Payout Rules

## Wallet (closed-loop purchasing balance)
- Enabled per reseller by an admin only after business, tax and legal approval.
- Immutable ledger (`reseller_wallet_transactions`): direction, amount, `balance_after`, type (topup/purchase/refund/adjustment), idempotency key. The balance is never an editable number.
- Writes are serialised with a row lock on the reseller; a debit that would go negative throws (`InsufficientBalanceException`).
- Top-up: server-side order → Razorpay → verified capture → single ledger credit → **receipt voucher** (advance; not a sales invoice; GST timing per CA).
- Purchases debit at wholesale price and issue a GST tax invoice to the reseller. Refunds of wallet orders credit the wallet.
- No transfers, third-party payments or cash withdrawal. Admin adjustments require permission, reason, supporting reference and are audit-logged.
- Daily reconciliation job (`apollo:wallet-reconcile`) checks Σcredits − Σdebits = running balance.
- Commission balances and wallet balances are separate ledgers.

## Payouts
- Reseller payout profile (bank/IFSC/UPI) stored encrypted and masked; any change resets verification.
- Request: one open request at a time; available balance ≥ minimum (`reseller.min_payout`); all available entries are reserved (`payout_requested`) under a lock.
- Gross → + GST on commission (registered resellers, configurable rate) → − TDS (configurable rate & annual threshold) → net. Rates are settings for the CA to set; nothing statutory is hard-coded.
- Admin: under_review → approved → processing → **paid** (UTR required; verified bank details required) or rejected/failed (reserved commission released).
- Payout statements (PDF) are distinct from tax invoices.
