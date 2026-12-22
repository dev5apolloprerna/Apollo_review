<?php

namespace App\Models;

use App\Services\Whatsapp\WhatsappCredits;
use Illuminate\Database\Eloquent\Model;

/** A business's client, registered from the "Share review link" popup. One row per business and mobile number. */
class WhatsappClient extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['consent_at' => 'datetime', 'opted_out_at' => 'datetime'];

    protected static function booted(): void
    {
        static::deleting(function (WhatsappClient $c) {
            app(WhatsappCredits::class)->releaseHeld($c->messages());
            $c->messages()->delete();
        });
    }

    /** "+91 9876543210" (country code + mobile) for screens. */
    public function displayMobile(): ?string
    {
        return \App\Support\Mobile::display($this->mobile, $this->country_code);
    }

    /** "+919876543210", the format WhatsApp needs. */
    public function internationalMobile(): ?string
    {
        return $this->mobile ? \App\Support\Mobile::international($this->mobile, $this->country_code) : null;
    }

    public function businessAccount()
    {
        return $this->belongsTo(BusinessAccount::class);
    }

    public function messages()
    {
        return $this->hasMany(WhatsappMessage::class);
    }

    public function latestMessage()
    {
        return $this->hasOne(WhatsappMessage::class)->latestOfMany();
    }
}
