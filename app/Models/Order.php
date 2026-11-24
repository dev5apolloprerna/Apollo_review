<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'billing_snapshot' => 'array', 'shipping_snapshot' => 'array', 'is_interstate' => 'boolean',
        'is_b2b' => 'boolean', 'auto_renew_requested' => 'boolean', 'paid_at' => 'datetime', 'fulfilled_at' => 'datetime',
    ];

    public function items()
    {
        return $this->hasMany(OrderItem::class);
    }

    public function businessAccount()
    {
        return $this->belongsTo(BusinessAccount::class);
    }

    public function reseller()
    {
        return $this->belongsTo(Reseller::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function invoice()
    {
        return $this->hasOne(Invoice::class);
    }

    public function coupon()
    {
        return $this->belongsTo(Coupon::class);
    }

    public function physicalOrder()
    {
        return $this->hasOne(PhysicalOrder::class);
    }

    public function refunds()
    {
        return $this->hasMany(Refund::class);
    }

    public function hasGoods(): bool
    {
        return $this->items->contains(fn ($i) => $i->item_type === 'acrylic_stand');
    }

    public function isWalletTopup(): bool
    {
        return $this->items->every(fn ($i) => $i->item_type === 'wallet_topup');
    }

    public function payableAmount(): int
    {
        return $this->total_amount;
    }
}
