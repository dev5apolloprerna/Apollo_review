<?php

namespace App\Models;

use App\Models\Concerns\Immutable;
use Illuminate\Database\Eloquent\Model;

class ReceiptVoucher extends Model
{
    use Immutable;

    protected array $mutableAfterCreate = ['pdf_path'];

    protected $guarded = ['id'];

    protected $casts = ['recipient_snapshot' => 'array', 'issued_at' => 'datetime'];

    public function reseller()
    {
        return $this->belongsTo(Reseller::class, 'reseller_id');
    }

    public function payment()
    {
        return $this->belongsTo(Payment::class, 'payment_id');
    }
}
