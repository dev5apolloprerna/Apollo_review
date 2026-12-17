<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Subscription extends Model
{
    public const TRANSITIONS = [
        'pending_payment' => ['active', 'cancelled'],
        'trial' => ['active', 'expired', 'suspended', 'cancelled'],
        'active' => ['active', 'payment_failed', 'grace_period', 'expired', 'suspended', 'cancelled'],
        'payment_failed' => ['active', 'grace_period', 'expired', 'suspended'],
        'grace_period' => ['active', 'expired', 'suspended'],
        'expired' => ['active', 'trial', 'suspended'],
        'suspended' => ['active', 'expired', 'trial'],
        'cancelled' => [],
    ];

    protected $guarded = ['id'];

    protected $casts = [
        'plan_snapshot' => 'array', 'is_trial' => 'boolean', 'auto_renew' => 'boolean',
        'starts_at' => 'datetime', 'expires_at' => 'datetime', 'grace_ends_at' => 'datetime',
        'usage_period_started_at' => 'datetime', 'cancelled_at' => 'datetime',
    ];

    public function businessAccount()
    {
        return $this->belongsTo(BusinessAccount::class);
    }

    public function campaign()
    {
        return $this->belongsTo(ReviewCampaign::class, 'review_campaign_id');
    }

    public function plan()
    {
        return $this->belongsTo(SubscriptionPlan::class, 'subscription_plan_id');
    }

    /** Every paid term of this subscription, oldest first. Each one has its own buyer (order.purchaser_type). */
    public function purchases()
    {
        return $this->hasMany(OrderItem::class)->whereIn('item_type', OrderItem::TERMS)->whereNotNull('fulfilled_at')->orderBy('id');
    }

    /** customer, reseller, or null (trial, complimentary). */
    public function lastPaidBy(): ?string
    {
        return $this->purchases->last()?->order?->purchaser_type;
    }

    public function extensions()
    {
        return $this->hasMany(SubscriptionExtension::class);
    }

    public function mandate()
    {
        return $this->hasOne(PaymentMandate::class)->latestOfMany();
    }

    public function transitionTo(string $status): void
    {
        if ($status !== $this->status && ! in_array($status, self::TRANSITIONS[$this->status] ?? [], true)) {
            throw new \DomainException("Invalid subscription transition {$this->status} → {$status}");
        }
        $this->status = $status;
    }

    /** Entitlement is computed from dates, not only from the status column — never trust the scheduler alone. */
    public function isUsable(?\DateTimeInterface $now = null): bool
    {
        $now ??= now();
        if (! in_array($this->status, ['trial', 'active', 'grace_period', 'payment_failed'], true)) {
            return false;
        }
        $until = $this->status === 'grace_period' ? ($this->grace_ends_at ?? $this->expires_at) : $this->expires_at;

        return $until !== null && $until > $now;
    }

    public function aiRemaining(): int
    {
        return max(0, $this->ai_allowance - $this->ai_used - $this->ai_reserved);
    }

    public function snapshot(string $key, mixed $default = null): mixed
    {
        return data_get($this->plan_snapshot, $key, $default);
    }
}
