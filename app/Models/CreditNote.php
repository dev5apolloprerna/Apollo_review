<?php

namespace App\Models;

use App\Models\Concerns\Immutable;
use Illuminate\Database\Eloquent\Model;

class CreditNote extends Model
{
    use Immutable;

    protected array $mutableAfterCreate = ['pdf_path'];

    protected $guarded = ['id'];

    protected $casts = ['supplier_snapshot' => 'array', 'recipient_snapshot' => 'array', 'is_gst_adjustment' => 'boolean', 'issued_at' => 'datetime'];

    public function invoice()
    {
        return $this->belongsTo(Invoice::class, 'invoice_id');
    }

    public function refund()
    {
        return $this->belongsTo(Refund::class, 'refund_id');
    }

    public function items()
    {
        return $this->hasMany(CreditNoteItem::class, 'credit_note_id');
    }
}
