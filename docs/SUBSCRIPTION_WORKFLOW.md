# Subscription Workflow

## States (`Subscription::TRANSITIONS`)
pending_payment → active | cancelled · trial → active | expired | suspended | cancelled ·
active → payment_failed | grace_period | expired | suspended | cancelled · payment_failed → active | grace_period | expired ·
grace_period → active | expired · expired → active | trial (admin) · suspended → active | expired. Invalid transitions throw.

## Lifecycle
1. **Activation** (`CampaignService::activate`): trial if eligible → existing usable subscription → unconsumed complimentary QR grant → otherwise "choose a plan".
2. **Purchase** (`FulfilmentService` → `SubscriptionService::activatePaidTerm`) under a row lock: extend from expiry if usable, else new period; AI allowance per term (or monthly reset when configured); any running trial on the campaign is closed.
3. **Additional QR**: create a campaign (draft) → buy an additional-QR plan for it. Independent entitlement per campaign.
4. **AI packages**: credits added to the campaign's current paid subscription.
5. **Auto-renew**: explicit Razorpay mandate authorisation (first charge at current expiry). `subscription.charged` → renewal order at authorised amount → fulfilment. Halted mandate → `payment_failed` + grace period + notifications (customer and reseller). Cancellation keeps access until expiry.
6. **Expiry** (`apollo:subscriptions`, every 15 min): active past expiry → grace (if auto-renew) or expired; grace end → expired. Live checks make the scheduler non-critical.
7. **Reminders** (`apollo:renewal-reminders`): configurable days before expiry, deduplicated.
8. **Admin extension**: see BUSINESS_RULES.md; paid extensions go through a normal order + GST invoice, applied only after verified payment.
