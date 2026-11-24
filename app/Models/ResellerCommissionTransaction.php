<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ResellerCommissionTransaction extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['rule_snapshot' => 'array', 'hold_until' => 'datetime'];

    public function reseller()
    {
        return $this->belongsTo(Reseller::class, 'reseller_id');
    }

    public function businessAccount()
    {
        return $this->belongsTo(BusinessAccount::class, 'business_account_id');
    }

    public function order()
    {
        return $this->belongsTo(Order::class, 'order_id');
    }

    public function payoutRequest()
    {
        return $this->belongsTo(ResellerPayoutRequest::class, 'reseller_payout_request_id');
    }
}
