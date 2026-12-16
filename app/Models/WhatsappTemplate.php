<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** WhatsApp message with the review link. Businesses can only use templates an admin has approved. */
class WhatsappTemplate extends Model
{
    use Auditable;

    public const VARIABLES = ['customer_name', 'business_name', 'review_link'];

    protected $guarded = ['id', 'status', 'approved_by', 'approved_at'];

    protected $attributes = ['status' => 'pending', 'language' => 'en'];

    protected $casts = ['approved_at' => 'datetime'];

    protected static function booted(): void
    {
        // Approval covers the exact text that was read, so any change needs a new approval.
        static::updating(function (WhatsappTemplate $t) {
            if ($t->isDirty(['body', 'language'])) {
                $t->forceFill(['status' => 'pending', 'approved_by' => null, 'approved_at' => null]);
            }
        });
    }

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('status', 'approved');
    }

    public function approver()
    {
        return $this->belongsTo(Admin::class, 'approved_by');
    }

    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }

    public function approve(Admin $admin): void
    {
        $this->forceFill(['status' => 'approved', 'approved_by' => $admin->id, 'approved_at' => now()])->save();
    }

    public function withdraw(): void
    {
        $this->forceFill(['status' => 'pending', 'approved_by' => null, 'approved_at' => null])->save();
    }
}
