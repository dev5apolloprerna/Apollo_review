<?php

namespace App\Models;

use App\Models\Concerns\Auditable;
use Illuminate\Database\Eloquent\Model;

class Reseller extends Model
{
    use Auditable;

    public const STATUSES = ['pending_verification', 'pending_approval', 'approved', 'active', 'suspended', 'rejected', 'terminated'];

    protected $guarded = ['id', 'code', 'status', 'approved_at', 'approved_by'];

    protected $hidden = ['pan'];

    protected $casts = [
        'pan' => 'encrypted', 'gst_registered' => 'boolean', 'commission_enabled' => 'boolean',
        'wallet_enabled' => 'boolean', 'renewal_commission_enabled' => 'boolean', 'approved_at' => 'datetime',
    ];

    public function users()
    {
        return $this->hasMany(ResellerUser::class);
    }

    public function assignments()
    {
        return $this->hasMany(ResellerCustomerAssignment::class)->where('is_current', true);
    }

    public function customers()
    {
        return $this->belongsToMany(BusinessAccount::class, 'reseller_customer_assignments')->wherePivot('is_current', true);
    }

    public function pricingProfile()
    {
        return $this->belongsTo(ResellerPricingProfile::class, 'reseller_pricing_profile_id');
    }

    /** Product-wise discounts agreed with this reseller (set by Admin). */
    public function productDiscounts()
    {
        return $this->hasMany(ResellerProductDiscount::class);
    }

    public function commissions()
    {
        return $this->hasMany(ResellerCommissionTransaction::class);
    }

    public function walletTransactions()
    {
        return $this->hasMany(ResellerWalletTransaction::class);
    }

    public function payoutProfile()
    {
        return $this->hasOne(ResellerPayoutProfile::class);
    }

    public function payoutRequests()
    {
        return $this->hasMany(ResellerPayoutRequest::class);
    }

    public function billingProfiles()
    {
        return $this->morphMany(BillingProfile::class, 'owner');
    }

    public function isOperational(): bool
    {
        return in_array($this->status, ['approved', 'active'], true);
    }

    public function referralUrl(): string
    {
        return url('/signup?ref='.$this->code);
    }

    public function ownsCustomer(int $businessAccountId): bool
    {
        return ResellerCustomerAssignment::where('reseller_id', $this->id)
            ->where('business_account_id', $businessAccountId)->where('is_current', true)->exists();
    }
}
