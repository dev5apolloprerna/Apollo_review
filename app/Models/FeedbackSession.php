<?php

namespace App\Models;

use App\Services\ReviewAlertService;
use Illuminate\Database\Eloquent\Model;

class FeedbackSession extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['started_at' => 'datetime', 'completed_at' => 'datetime', 'overall_rating' => 'integer', 'overall_rating_max' => 'integer',
        'review_submitted_at' => 'datetime', 'google_redirected_at' => 'datetime', 'owner_notified_at' => 'datetime'];

    protected static function booted(): void
    {
        // The customer saved / posted their review → email the business owner (once) with the rating and text.
        static::updated(function (self $session) {
            if ($session->wasChanged('review_submitted_at') && $session->review_submitted_at && ! $session->owner_notified_at) {
                app(ReviewAlertService::class)->sendAfterResponse($session->id);
            }
        });
    }

    public function campaign()
    {
        return $this->belongsTo(ReviewCampaign::class, 'review_campaign_id');
    }

    public function version()
    {
        return $this->belongsTo(QuestionnaireVersion::class, 'questionnaire_version_id');
    }

    public function productService()
    {
        return $this->belongsTo(ProductService::class, 'business_products_service_id');
    }

    public function answers()
    {
        return $this->hasMany(FeedbackAnswer::class);
    }

    public function drafts()
    {
        return $this->hasMany(ReviewDraft::class);
    }

    public function events()
    {
        return $this->hasMany(ReviewEvent::class);
    }

    /** The WhatsApp review link this feedback was started from (if any). */
    public function whatsappMessage()
    {
        return $this->belongsTo(WhatsappMessage::class);
    }

    /** Name of the WhatsApp client the review link was sent to, when the feedback came from WhatsApp. */
    public function whatsappClientName(): ?string
    {
        return $this->whatsapp_message_id ? $this->whatsappMessage?->client?->name : null;
    }

    public function getRouteKeyName(): string
    {
        return 'uuid';
    }
}
