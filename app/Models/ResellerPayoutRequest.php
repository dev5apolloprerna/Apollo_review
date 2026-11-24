<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class ResellerPayoutRequest extends Model
{
    use Auditable;

    protected $guarded = ['id'];

    protected $casts = ['paid_at' => 'datetime'];

    public function reseller()
    {
        return $this->belongsTo(Reseller::class, 'reseller_id');
    }

    public function commissions()
    {
        return $this->hasMany(ResellerCommissionTransaction::class, 'reseller_payout_request_id');
    }
}
