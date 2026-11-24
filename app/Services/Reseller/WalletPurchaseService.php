<?php

namespace App\Services\Reseller;

use App\Models\BusinessAccount;
use App\Models\Order;
use App\Models\Reseller;
use App\Services\Billing\CheckoutService;
use App\Services\Billing\FulfilmentService;
use App\Services\Tax\TaxService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Reseller buys an entitlement for an assigned customer at its wholesale price, paid from the purchasing balance.
 * Apollo's supply is to the reseller → the tax invoice is issued to the reseller's billing profile.
 */
class WalletPurchaseService
{
    public function __construct(private CheckoutService $checkout, private WalletService $wallet, private FulfilmentService $fulfilment) {}

    public function purchase(Reseller $reseller, BusinessAccount $customer, array $cart): Order
    {
        if (! $reseller->wallet_enabled || ! $reseller->isOperational()) {
            abort(403, 'Wallet purchasing is not enabled for your account.');
        }
        if (! $reseller->ownsCustomer($customer->id)) {
            abort(404);
        }
        $billing = $reseller->billingProfiles()->where('is_default', true)->first() ?? $reseller->billingProfiles()->first();
        if (! $billing) {
            throw ValidationException::withMessages(['billing' => 'Add your billing profile before purchasing.']);
        }

        $order = $this->checkout->build($cart, TaxService::billingSnapshot($billing), null, [
            'business_account_id' => $customer->id, 'reseller' => $reseller, 'purchaser' => 'reseller',
            'channel' => 'reseller_wallet', 'payment_method' => 'wallet',
        ]);

        try {
            DB::transaction(function () use ($reseller, $order) {
                $this->wallet->debit($reseller, $order->total_amount, 'purchase', $order, 'purchase:'.$order->id, 'Purchase '.$order->number);
                $order->update(['status' => 'paid', 'paid_at' => now()]);
                $this->fulfilment->fulfil($order);
            });
        } catch (InsufficientBalanceException $e) {
            $order->update(['status' => 'cancelled']);
            throw ValidationException::withMessages(['wallet' => 'Insufficient wallet balance. Please top up your wallet.']);
        }

        $balance = $this->wallet->balance($reseller);
        if ($balance < \App\Models\Setting::int('wallet.low_balance_alert', 200000)) {
            app(\App\Services\Notifier::class)->send('wallet_low_balance', $reseller->users()->first(), ['balance' => inr($balance)], 'wallet_low:'.$reseller->id.':'.now()->toDateString());
        }

        return $order->fresh();
    }
}
