<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class ResellerPayoutProfile extends Model
{
    use Auditable;

    protected $guarded = ['id'];

    protected $casts = ['account_holder' => 'encrypted', 'bank_name' => 'encrypted', 'account_number' => 'encrypted', 'ifsc' => 'encrypted', 'upi_id' => 'encrypted', 'verified' => 'boolean'];

    public function reseller()
    {
        return $this->belongsTo(Reseller::class, 'reseller_id');
    }
}
