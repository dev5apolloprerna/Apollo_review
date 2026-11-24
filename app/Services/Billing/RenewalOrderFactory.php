<?php

namespace App\Services\Billing;

use App\Models\Order;
use App\Models\PaymentMandate;
use App\Models\Subscription;
use App\Services\Tax\TaxService;

/**
 * Builds the renewal order for an authorised mandate at the AUTHORISED amount — a later price change in Admin
 * never silently increases what an existing mandate is charged.
 */
class RenewalOrderFactory
{
    public function __construct(private CheckoutService $checkout) {}

    public function forMandate(Subscription $sub, PaymentMandate $mandate): Order
    {
        $account = $sub->businessAccount;
        $billing = $account->billingProfiles()->where('is_default', true)->first() ?? $account->billingProfiles()->first();
        if (! $billing) {
            throw new \DomainException('No billing profile on file for auto-renewal.');
        }
        $reseller = $account->currentReseller();

        return $this->checkout->build(
            [['type' => 'plan', 'plan_id' => $sub->snapshot('plan_id', $sub->subscription_plan_id), 'campaign_id' => $sub->review_campaign_id, 'authorized_amount' => $mandate->authorized_amount]],
            TaxService::billingSnapshot($billing),
            null,
            ['business_account_id' => $account->id, 'reseller' => $reseller, 'purchaser' => 'customer',
                'channel' => $reseller ? 'reseller_referral' : 'direct', 'payment_method' => 'gateway', 'auto_renew' => true, 'system' => true],
        );
    }
}
