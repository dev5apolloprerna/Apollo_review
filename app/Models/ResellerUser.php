<?php

namespace App\Models;

use App\Models\Concerns\RecordsTermsAcceptance;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/** Reseller staff login. Authenticates only on the "reseller" guard. */
class ResellerUser extends Authenticatable
{
    use Notifiable, RecordsTermsAcceptance;

    protected $guarded = ['id', 'reseller_id', 'role', 'must_change_password', 'terms_accepted_at', 'terms_accepted_ip', 'terms_accepted_user_agent'];

    protected $hidden = ['password', 'remember_token'];

    protected $casts = ['password' => 'hashed', 'must_change_password' => 'boolean', 'credentials_sent_at' => 'datetime', 'terms_accepted_at' => 'datetime'];

    public function reseller()
    {
        return $this->belongsTo(Reseller::class);
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new \App\Notifications\PortalPasswordReset($token, 'reseller.password.reset'));
    }
}
