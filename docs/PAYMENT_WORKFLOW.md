# Payment Workflow (Razorpay)

1. `CheckoutService::build` creates an order (pending_payment) with server-computed lines, discounts and GST.
2. `PaymentService::startGatewayCheckout` creates a Razorpay order for the exact total (paise).
3. Browser pays via checkout.js; the handler posts `razorpay_payment_id/order_id/signature`.
4. Callback verifies HMAC(order_id|payment_id) **and** fetches the payment from Razorpay; only `captured` proceeds.
5. Webhook `/webhooks/razorpay` verifies `X-Razorpay-Signature` over the raw body, stores the event id (unique) and processes:
   `payment.captured`/`order.paid` → confirm · `payment.failed` → record + notify · `subscription.*` → mandate state ·
   `subscription.charged` → renewal order + confirm · `refund.processed/failed` → refund completion · `payment.dispute.*` → disputed.
   On processing errors the event row is removed and 500 returned so Razorpay retries.
6. `confirmCaptured` (row lock on the order): already paid → no-op; amount/currency mismatch → failed + audit; else payment row, order paid, fulfilment.
7. Fulfilment marks each item `fulfilled_at`, so partial retries never double-activate.

Never activated from the browser alone. Test mode is detected from `rzp_test_` keys. No simulated payments exist in code.

Refunds: request (admin) → approve by a different admin → Razorpay refund (or wallet credit) → `processed` → credit note, entitlement adjustment, commission reversal, notifications. Excess refunds are rejected per line and per order.
