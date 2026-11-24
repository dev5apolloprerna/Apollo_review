<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BillingProfile extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['is_registered' => 'boolean', 'is_default' => 'boolean'];
}
