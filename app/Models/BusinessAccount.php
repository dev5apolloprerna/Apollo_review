<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/** The tenant. Every customer-owned record hangs off a business account. */
class BusinessAccount extends Model
{
    use SoftDeletes;

    protected $guarded = ['id'];

    protected $casts = [
        'onboarded_at' => 'datetime', 'deletion_requested_at' => 'datetime',
        'trial_used' => 'boolean', 'reseller_access_allowed' => 'boolean',
    ];

    public function users()
    {
        return $this->hasMany(User::class);
    }

    public function owner()
    {
        return $this->hasOne(User::class)->where('role', 'owner');
    }

    public function profiles()
    {
        return $this->hasMany(BusinessProfile::class);
    }

    public function googleAccounts()
    {
        return $this->hasMany(GoogleAccount::class);
    }

    public function googleLocations()
    {
        return $this->hasMany(GoogleLocation::class);
    }

    public function googleReviews()
    {
        return $this->hasMany(GoogleReview::class);
    }

    public function campaigns()
    {
        return $this->hasMany(ReviewCampaign::class);
    }

    public function subscriptions()
    {
        return $this->hasMany(Subscription::class);
    }

    public function orders()
    {
        return $this->hasMany(Order::class);
    }

    public function invoices()
    {
        return $this->hasMany(Invoice::class);
    }

    public function billingProfiles()
    {
        return $this->morphMany(BillingProfile::class, 'owner');
    }

    public function resellerAssignment()
    {
        return $this->hasOne(ResellerCustomerAssignment::class)->where('is_current', true);
    }

    public function currentReseller(): ?Reseller
    {
        return $this->resellerAssignment?->reseller;
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }
}
