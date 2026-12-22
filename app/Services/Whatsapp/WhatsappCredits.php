<?php

namespace App\Services\Whatsapp;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Models\WhatsappCreditTransaction;
use App\Models\WhatsappMessage;
use App\Models\WhatsappPackagePurchase;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * The only place that changes WhatsApp message balances.
 *
 * When is a credit used? When Meta ACCEPTS the message (returns a message id).
 *   before the call   reserve()  one credit is held, so parallel requests can never go below zero
 *   Meta accepts      charge()   held → used, one "usage" row in the ledger
 *   Meta refuses      release()  the held credit is free again, nothing in the ledger
 *   later "failed"    release()  an accepted message that could not be delivered gets its credit back, once
 * A message remembers its state (credit_status) and is locked while it changes, and every ledger row has a unique
 * key, so repeated or late webhooks change nothing. A retry is a new message with its own credit.
 *
 * Each purchase is its own balance. The one that expires first is used first.
 *
 * Free credits use the same balances (source column):
 *   package  a paid WhatsApp message package (addPurchase)
 *   trial    the free messages given when the free trial starts (grantTrial, once per business)
 *   plan     the messages included in a subscription plan, added when the plan is paid (grantPlan, once per order item)
 * grant_key is unique, so a payment callback or activation that runs twice can never add credits twice.
 */
class WhatsappCredits
{
    public const EMPTY_MESSAGE = 'No WhatsApp message credits available. Please purchase or renew a WhatsApp message package to continue.';

    public function available(int $accountId): int
    {
        return self::sum(WhatsappPackagePurchase::where('business_account_id', $accountId)->running())['available'];
    }

    /** @return array{purchased:int,used:int,available:int} Messages being sent right now count as used. */
    public static function sum(Builder $purchases): array
    {
        $r = $purchases->toBase()->selectRaw('COALESCE(SUM(messages_total),0) t, COALESCE(SUM(messages_used + messages_reserved),0) u')->first();

        return ['purchased' => (int) $r->t, 'used' => (int) $r->u, 'available' => max(0, (int) $r->t - (int) $r->u)];
    }

    /**
     * Figures for the business itself: only packages it bought. 'can_send' also counts messages provided by its partner,
     * without showing that purchase.
     */
    public function customerSummary(int $accountId): array
    {
        $own = fn () => WhatsappPackagePurchase::where('business_account_id', $accountId)->boughtByCustomer();
        $sum = self::sum($own()->running());
        $total = $this->available($accountId);

        return $sum + [
            'current' => $own()->running()->whereRaw('messages_total > messages_used + messages_reserved')->orderByRaw('expires_at IS NULL')->orderBy('expires_at')->orderBy('id')->first()
                ?? $own()->where('status', 'active')->latest('id')->first(),
            'can_send' => $total > 0,
            'partner' => $total > $sum['available'],
            'sent' => $this->totalSent($accountId),
        ];
    }

    /** All messages sent by the business, including those from before packages existed and those of deleted clients. */
    public function totalSent(int $accountId): int
    {
        return (int) WhatsappPackagePurchase::where('business_account_id', $accountId)->sum('messages_used')
            + WhatsappMessage::where('business_account_id', $accountId)->whereNull('credit_status')->whereNotIn('status', ['queued', 'failed'])->count();
    }

    /** Hold one credit. Call inside a transaction, together with creating the message. Null = nothing left. */
    public function reserve(int $accountId): ?WhatsappPackagePurchase
    {
        $purchase = WhatsappPackagePurchase::where('business_account_id', $accountId)->running()
            ->orderByRaw('expires_at IS NULL')->orderBy('expires_at')->orderBy('id')->lockForUpdate()->get()->first(fn ($p) => $p->remaining() > 0);
        $purchase?->increment('messages_reserved');

        return $purchase;
    }

    /** The message was accepted (or a report proves that it was). */
    public function charge(WhatsappMessage $message): void
    {
        DB::transaction(function () use ($message) {
            $m = WhatsappMessage::whereKey($message->id)->lockForUpdate()->first();
            if ($m?->credit_status === 'reserved') {
                $p = WhatsappPackagePurchase::whereKey($m->whatsapp_package_purchase_id)->lockForUpdate()->firstOrFail();
                $p->messages_reserved = max(0, $p->messages_reserved - 1);
                $key = 'usage:'.$m->id;
            } elseif ($m?->credit_status === 'released') {
                // Reported as failed (or never confirmed) and delivered after all: charge it now, if there is a credit.
                $p = WhatsappPackagePurchase::where('business_account_id', $m->business_account_id)->running()
                    ->orderByRaw('expires_at IS NULL')->orderBy('expires_at')->orderBy('id')->lockForUpdate()->get()->first(fn ($x) => $x->remaining() > 0);
                $key = 'late:'.$m->id;
            }
            if (! isset($p)) {
                return; // already charged, sent before packages existed, or no credit left for a late report
            }
            $p->messages_used++;
            $p->save();
            $this->record($p, 'usage', -1, $key, $m->id);
            $m->forceFill(['credit_status' => 'used', 'whatsapp_package_purchase_id' => $p->id])->save();
        });
    }

    /** The message was not sent, or Meta reported that it could not be delivered. */
    public function release(WhatsappMessage $message): void
    {
        DB::transaction(function () use ($message) {
            $m = WhatsappMessage::whereKey($message->id)->lockForUpdate()->first();
            if (! in_array($m?->credit_status, ['reserved', 'used'], true)) {
                return;
            }
            $p = WhatsappPackagePurchase::whereKey($m->whatsapp_package_purchase_id)->lockForUpdate()->firstOrFail();
            if ($m->credit_status === 'reserved') {
                $p->messages_reserved = max(0, $p->messages_reserved - 1);
                $p->save();
            } else {
                $p->messages_used = max(0, $p->messages_used - 1);
                $p->save();
                $this->record($p, 'return', 1, 'return:'.$m->id, $m->id);
            }
            $m->forceFill(['credit_status' => 'released'])->save();
        });
    }

    /** Called once per paid order item by FulfilmentService. Uses what was sold, not the package as it is today. */
    public function addPurchase(Order $order, OrderItem $item, ?Payment $payment): WhatsappPackagePurchase
    {
        return DB::transaction(function () use ($order, $item, $payment) {
            if ($existing = WhatsappPackagePurchase::where('order_item_id', $item->id)->first()) {
                return $existing;
            }
            $reseller = $order->purchaser_type === 'reseller';
            $messages = (int) $item->meta['messages'] * $item->quantity;
            $p = WhatsappPackagePurchase::create([
                'business_account_id' => $order->business_account_id, 'whatsapp_package_id' => $item->item_id, 'order_id' => $order->id, 'order_item_id' => $item->id,
                'payment_id' => $payment?->id, 'purchaser_type' => $order->purchaser_type, 'purchaser_id' => $reseller ? $order->reseller_id : $order->business_account_id,
                'reseller_id' => $reseller ? $order->reseller_id : null, 'package_name' => $item->meta['package_name'], 'messages_total' => $messages,
                'messages_used' => 0, 'messages_reserved' => 0, 'amount_paid' => $item->total_amount, 'status' => 'active',
                'starts_at' => now(), 'expires_at' => (int) ($item->meta['validity_days'] ?? 0) > 0 ? now()->addDays((int) $item->meta['validity_days']) : null, // 0 = never expires
            ]);
            $this->record($p, 'purchase', $messages, 'purchase:'.$item->id, null, 'Order '.$order->number);

            return $p;
        });
    }

    /** Free trial messages (Admin → System Settings → WhatsApp → free trial messages, default 5). Once per business. */
    public function grantTrial(int $accountId, ?\Carbon\CarbonInterface $expiresAt = null): ?WhatsappPackagePurchase
    {
        $messages = max(0, \App\Models\Setting::int('whatsapp.trial_messages', 5));
        if ($messages === 0) {
            return null;
        }

        return $this->grant('trial:'.$accountId, [
            'business_account_id' => $accountId, 'source' => 'trial', 'purchaser_type' => 'customer', 'purchaser_id' => $accountId,
            'package_name' => 'Free trial messages', 'messages_total' => $messages, 'expires_at' => $expiresAt ?? now()->addDays(\App\Models\Setting::int('trial.days', 7)),
        ], 'Free trial');
    }

    /** Messages included in a paid subscription plan. Valid for the term this order item paid for. Once per order item. */
    public function grantPlan(Order $order, OrderItem $item, int $messages, ?\Carbon\CarbonInterface $expiresAt, ?Payment $payment = null): ?WhatsappPackagePurchase
    {
        if ($messages <= 0) {
            return null;
        }
        $reseller = $order->purchaser_type === 'reseller';

        return $this->grant('plan:'.$item->id, [
            'business_account_id' => $order->business_account_id, 'source' => 'plan', 'order_id' => $order->id, 'order_item_id' => $item->id,
            'subscription_id' => $item->subscription_id, 'payment_id' => $payment?->id, 'purchaser_type' => $order->purchaser_type ?: 'customer',
            'purchaser_id' => $reseller ? $order->reseller_id : $order->business_account_id, 'reseller_id' => $reseller ? $order->reseller_id : null,
            'package_name' => 'Included with '.($item->meta['plan_name'] ?? 'subscription plan'), 'messages_total' => $messages,
            'expires_at' => $expiresAt && $expiresAt->isFuture() ? $expiresAt : now()->addMonth(),
        ], 'Plan, order '.$order->number);
    }

    /** One free balance, identified by $key. Running it again returns the existing balance and adds nothing. */
    private function grant(string $key, array $attributes, string $note): WhatsappPackagePurchase
    {
        return DB::transaction(function () use ($key, $attributes, $note) {
            if ($existing = WhatsappPackagePurchase::where('grant_key', $key)->lockForUpdate()->first()) {
                return $existing;
            }
            try {
                $p = WhatsappPackagePurchase::create($attributes + [
                    'grant_key' => $key, 'messages_used' => 0, 'messages_reserved' => 0, 'amount_paid' => 0, 'status' => 'active', 'starts_at' => now(),
                ]);
            } catch (\Illuminate\Database\UniqueConstraintViolationException) {
                return WhatsappPackagePurchase::where('grant_key', $key)->firstOrFail(); // a parallel request added it a moment ago
            }
            $this->record($p, 'purchase', $p->messages_total, 'grant:'.$key, null, $note);

            return $p;
        });
    }

    /** The package was refunded in full: messages that are left can no longer be used. */
    public function revoke(OrderItem $item): void
    {
        DB::transaction(function () use ($item) {
            $p = WhatsappPackagePurchase::where('order_item_id', $item->id)->lockForUpdate()->first();
            if (! $p || $p->status === 'revoked') {
                return;
            }
            $left = $p->messages_total - $p->messages_used;
            $p->update(['status' => 'revoked']);
            $this->record($p, 'refund', -$left, 'refund:'.$item->id, null, null, 0);
        });
    }

    /** Scheduled: messages Meta never confirmed within a day (time-out, server stopped) are closed as not sent. */
    public function closeUnconfirmed(): int
    {
        $n = 0;
        WhatsappMessage::where('status', 'queued')->where('credit_status', 'reserved')->where('created_at', '<', now()->subDay())->get()
            ->each(function (WhatsappMessage $m) use (&$n) {
                $m->applyStatus('failed', null, 'WhatsApp never confirmed this message. The message credit was returned.');
                $n++;
            });

        return $n;
    }

    /** Before messages are deleted: free the credits that are still held by them. */
    public function releaseHeld($messages): void
    {
        (clone $messages)->where('credit_status', 'reserved')->get()->each(fn ($m) => $this->release($m));
    }

    private function record(WhatsappPackagePurchase $p, string $type, int $credits, string $key, ?int $messageId = null, ?string $note = null, ?int $balance = null): void
    {
        WhatsappCreditTransaction::create([
            'business_account_id' => $p->business_account_id, 'whatsapp_package_purchase_id' => $p->id, 'whatsapp_message_id' => $messageId, 'type' => $type,
            'credits' => $credits, 'balance_after' => $balance ?? max(0, $p->messages_total - $p->messages_used), 'dedupe_key' => $key, 'note' => $note,
        ]);
    }
}
