<?php

namespace App\Models;

use App\Models\Concerns\Immutable;
use Illuminate\Database\Eloquent\Model;

class Invoice extends Model
{
    use Immutable;

    /** Only operational columns may change after issue; amounts, parties and numbers are frozen. */
    protected array $mutableAfterCreate = ['status', 'credited_amount', 'pdf_path', 'emailed_at', 'irn', 'ack_no', 'ack_date', 'signed_qr'];

    protected $guarded = ['id'];

    protected $casts = [
        'supplier_snapshot' => 'array', 'recipient_snapshot' => 'array', 'shipping_snapshot' => 'array',
        'payment_snapshot' => 'array', 'is_interstate' => 'boolean', 'is_b2b' => 'boolean', 'reverse_charge' => 'boolean',
        'issued_at' => 'datetime', 'emailed_at' => 'datetime', 'ack_date' => 'datetime',
    ];

    public function items()
    {
        return $this->hasMany(InvoiceItem::class);
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }

    public function businessAccount()
    {
        return $this->belongsTo(BusinessAccount::class);
    }

    public function reseller()
    {
        return $this->belongsTo(Reseller::class);
    }

    public function creditNotes()
    {
        return $this->hasMany(CreditNote::class);
    }

    public function totalTax(): int
    {
        return $this->cgst_amount + $this->sgst_amount + $this->igst_amount;
    }
}
