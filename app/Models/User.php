<?php

namespace App\Models;

use App\Notifications\VerifyEmailAddress;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Http\Request;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Log;

/** Business customer owner or customer staff. Authenticates only on the "web" guard. */
class User extends Authenticatable implements MustVerifyEmail
{
    use HasFactory, Notifiable;

    protected $guarded = ['id', 'role', 'business_account_id', 'email_verified_at', 'activation_token', 'must_change_password', 'credentials_sent_at',
        'terms_accepted_at', 'terms_accepted_ip', 'terms_accepted_user_agent', 'google_id'];

    protected $hidden = ['password', 'remember_token', 'activation_token'];

    protected $casts = [
        'password' => 'hashed',
        'email_verified_at' => 'datetime',
        'mobile_verified_at' => 'datetime',
        'activation_expires_at' => 'datetime',
        // Reseller-created customers: auto-generated password that must be changed on first login.
        'must_change_password' => 'boolean',
        'credentials_sent_at' => 'datetime',
        'terms_accepted_at' => 'datetime',
    ];

    public function businessAccount()
    {
        return $this->belongsTo(BusinessAccount::class);
    }

    /** Google accounts this user connected (the business may have more, connected by other users). */
    public function googleAccounts()
    {
        return $this->hasMany(GoogleAccount::class);
    }

    /** Signed up with Google and never chose a password. */
    public function hasPassword(): bool
    {
        return $this->password !== null && $this->password !== '';
    }

    public function isOwner(): bool
    {
        return $this->role === 'owner';
    }

    public function sendPasswordResetNotification($token): void
    {
        $this->notify(new \App\Notifications\PortalPasswordReset($token, 'password.reset'));
    }

    /** Branded verification email, sent immediately (not queued). Logs how long the mail server took to accept it. */
    public function sendEmailVerificationNotification(): void
    {
        $start = microtime(true);
        $this->notify(new VerifyEmailAddress);
        Log::info('Verification email handed to mail server', [
            'user' => $this->id, 'email' => $this->email, 'ms' => (int) round((microtime(true) - $start) * 1000),
        ]);
    }

    /** Proof of Terms & Conditions acceptance: date/time, IP address and browser. */
    public function recordTermsAcceptance(Request $request): void
    {
        $this->forceFill([
            'terms_accepted_at' => now(),
            'terms_accepted_ip' => $request->ip(),
            'terms_accepted_user_agent' => mb_substr((string) $request->userAgent(), 0, 500),
        ])->save();
    }

    public function hasAcceptedTerms(): bool
    {
        return $this->terms_accepted_at !== null;
    }
}
