<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ComplimentaryEntitlement extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['consumed' => 'boolean'];

    public function businessAccount()
    {
        return $this->belongsTo(BusinessAccount::class, 'business_account_id');
    }

    public function admin()
    {
        return $this->belongsTo(Admin::class, 'admin_id');
    }

    public function subscription()
    {
        return $this->belongsTo(Subscription::class, 'subscription_id');
    }
}
