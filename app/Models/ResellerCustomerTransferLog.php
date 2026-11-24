<?php

namespace App\Models;

use App\Models\Concerns\Immutable;
use Illuminate\Database\Eloquent\Model;

class ResellerCustomerTransferLog extends Model
{
    use Immutable;

    protected $guarded = ['id'];

    public function businessAccount()
    {
        return $this->belongsTo(BusinessAccount::class, 'business_account_id');
    }

    public function admin()
    {
        return $this->belongsTo(Admin::class, 'admin_id');
    }
}
