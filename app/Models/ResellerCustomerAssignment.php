<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ResellerCustomerAssignment extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['attributed_at' => 'datetime', 'ends_at' => 'datetime', 'is_current' => 'boolean'];

    public function reseller()
    {
        return $this->belongsTo(Reseller::class, 'reseller_id');
    }

    public function businessAccount()
    {
        return $this->belongsTo(BusinessAccount::class, 'business_account_id');
    }
}
