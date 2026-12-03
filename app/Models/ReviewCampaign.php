<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class ReviewCampaign extends Model
{
    protected $guarded = ['id', 'public_id', 'qr_uuid', 'business_account_id', 'status', 'activated_at'];

    protected $casts = ['languages' => 'array', 'ai_settings' => 'array', 'activated_at' => 'datetime'];

    protected static function booted(): void
    {
        static::creating(function (ReviewCampaign $c) {
            // Permanent identifier: random, never derived from tenant data, never reassigned.
            do {
                $id = Str::lower(Str::random(10));
            } while (static::where('public_id', $id)->exists());
            $c->public_id = $id;
            $c->qr_uuid = (string) Str::uuid();
        });
        static::updating(function (ReviewCampaign $c) {
            if ($c->isDirty('public_id') || $c->isDirty('business_account_id') || ($c->isDirty('qr_uuid') && $c->getOriginal('qr_uuid'))) {
                throw new \LogicException('QR identifiers can never be reassigned.');
            }
        });
    }

    public function businessAccount()
    {
        return $this->belongsTo(BusinessAccount::class);
    }

    /** Includes deleted profiles, so history pages and old printed QR codes (now "closed") still show the name. */
    public function profile()
    {
        return $this->belongsTo(BusinessProfile::class, 'business_profile_id')->withTrashed();
    }

    public function productsServices()
    {
        return $this->belongsToMany(ProductService::class, 'campaign_product_service', 'review_campaign_id', 'business_products_service_id');
    }

    public function feedbackSessions()
    {
        return $this->hasMany(FeedbackSession::class, 'review_campaign_id');
    }

    public function versions()
    {
        return $this->hasMany(QuestionnaireVersion::class);
    }

    public function activeVersion()
    {
        return $this->belongsTo(QuestionnaireVersion::class, 'active_questionnaire_version_id');
    }

    public function draftVersion(): QuestionnaireVersion
    {
        return $this->versions()->where('status', 'draft')->latest('version')->first()
            ?? app(\App\Services\Questionnaire\QuestionnaireService::class)->newDraft($this);
    }

    public function subscriptions()
    {
        return $this->hasMany(Subscription::class);
    }

    public function events()
    {
        return $this->hasMany(ReviewEvent::class);
    }

    /**
     * The link printed on the QR code: https://<domain>/<business-profile-slug>/reviews/<GUID>.
     * Older printed links (/<slug>/<GUID> and /r/<public_id>) redirect here.
     * Falls back to the short /r/<public_id> link only if the campaign has no profile.
     */
    public function publicUrl(): string
    {
        $profile = $this->profile;
        if (! $profile) {
            return url('/r/'.$this->public_id);
        }
        if (! $this->qr_uuid) {
            $this->forceFill(['qr_uuid' => (string) Str::uuid()])->saveQuietly();
        }

        return url('/'.$profile->ensureSlug().'/reviews/'.$this->qr_uuid);
    }

    /** Old style short link; printed QR codes that use it keep working (they redirect to publicUrl()). */
    public function shortUrl(): string
    {
        return url('/r/'.$this->public_id);
    }

    /** A deleted profile's Google link is no longer used. */
    public function googleReviewUrl(): ?string
    {
        if ($this->profile?->trashed()) {
            return null;
        }

        return $this->google_review_url ?: $this->profile?->google_review_url;
    }
}
