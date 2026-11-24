<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Payment extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['raw' => 'array', 'captured_at' => 'datetime'];

    public function order()
    {
        return $this->belongsTo(Order::class, 'order_id');
    }
}
