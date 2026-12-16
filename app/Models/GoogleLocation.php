<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One Google Business Profile (location) under a connected Google account. */
class GoogleLocation extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'is_enabled' => 'boolean',
        'average_rating' => 'decimal:1',
        'last_synced_at' => 'datetime',
    ];

    public function businessAccount()
    {
        return $this->belongsTo(BusinessAccount::class);
    }

    public function googleAccount()
    {
        return $this->belongsTo(GoogleAccount::class);
    }

    public function businessProfile()
    {
        return $this->belongsTo(BusinessProfile::class);
    }

    public function reviews()
    {
        return $this->hasMany(GoogleReview::class);
    }

    /** v4 resource path used by the Reviews API: accounts/{a}/locations/{l}. */
    public function v4Name(): string
    {
        return $this->account_name.'/'.$this->location_name;
    }
}
