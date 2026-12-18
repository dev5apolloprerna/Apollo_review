<?php

namespace App\Models;

use App\Services\Whatsapp\WhatsappCredits;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class WhatsappMessage extends Model
{
    public const TYPES = ['ai' => 'AI review page', 'direct' => 'Direct Google review'];

    public const HELD = 'Meta is holding this message while it checks the template quality. It will be delivered or marked failed later.';

    public const UNCONFIRMED = 'WhatsApp did not confirm this message yet. The status updates when a delivery report arrives.';

    private const ORDER = ['queued' => 0, 'sent' => 1, 'delivered' => 2, 'read' => 3];

    protected $guarded = ['id'];

    /** Review tracking (AI review page links only; a direct Google review cannot be seen by the app). */
    public const REVIEW_STATUSES = ['pending' => 'Review pending', 'completed' => 'Review submitted'];

    protected $casts = ['opened_at' => 'datetime', 'review_opened_at' => 'datetime', 'review_submitted_at' => 'datetime'];

    protected static function booted(): void
    {
        static::creating(function (WhatsappMessage $m) {
            $m->token ??= Str::lower(Str::random(14));
            // Unique tracking GUID of this one link, added to the review page URL as ?wa=<GUID>.
            $m->review_guid ??= (string) Str::uuid();
            $m->review_status ??= $m->review_type === 'ai' ? 'pending' : null;
        });
    }

    public function feedbackSession()
    {
        return $this->belongsTo(FeedbackSession::class);
    }

    /**
     * The WhatsApp message behind a ?wa=<GUID> on a review page. Only a message sent for THIS campaign (so the same
     * business and business profile) is accepted, so a GUID can never link a review to another client or business.
     */
    public static function forReviewGuid(?string $guid, ReviewCampaign $campaign): ?self
    {
        if (! is_string($guid) || ! Str::isUuid($guid)) {
            return null;
        }

        return self::where('review_guid', strtolower($guid))->where('review_campaign_id', $campaign->id)
            ->where('business_account_id', $campaign->business_account_id)->where('review_type', 'ai')->first();
    }

    /** The client opened the review page from the WhatsApp link. Opening alone never completes the review. */
    public function markReviewOpened(): void
    {
        if (! $this->review_opened_at) {
            $this->forceFill(['review_opened_at' => now(), 'opened_at' => $this->opened_at ?? now()])->save();
        }
    }

    /**
     * The client submitted the review that was started from this link. Recorded once: a second submission (or a retry
     * of the same one) never changes which review completed the link.
     */
    public function markReviewSubmitted(FeedbackSession $session): void
    {
        if ((int) $session->whatsapp_message_id !== (int) $this->id || ! $session->completed_at) {
            return;
        }
        $this->locked(function (self $m) use ($session) {
            if ($m->review_status !== 'completed') {
                $m->forceFill(['review_status' => 'completed', 'review_submitted_at' => now(), 'feedback_session_id' => $session->id,
                    'review_opened_at' => $m->review_opened_at ?? $session->started_at ?? now()])->save();
            }
        });
    }

    public function reviewStatusLabel(): string
    {
        return self::REVIEW_STATUSES[$this->review_status] ?? ($this->review_type === 'direct' ? 'Not tracked (Google)' : '—');
    }

    public function client()
    {
        return $this->belongsTo(WhatsappClient::class, 'whatsapp_client_id');
    }

    public function profile()
    {
        return $this->belongsTo(BusinessProfile::class, 'business_profile_id');
    }

    public function campaign()
    {
        return $this->belongsTo(ReviewCampaign::class, 'review_campaign_id');
    }

    /** The link in the WhatsApp message. It opens the review page with this message's tracking GUID. */
    public function link(): string
    {
        return url('/w/'.$this->token);
    }

    /** "sent" only means Meta accepted the message; it is not on the client's phone until a delivery report says so. */
    public function displayStatus(): string
    {
        return $this->status === 'sent' ? 'awaiting_delivery' : $this->status;
    }

    /** Meta accepted the message: from here on it uses one credit. A delivery report may already have arrived. */
    public function markAccepted(string $waMessageId, ?string $note = null): void
    {
        $this->locked(function (self $m) use ($waMessageId, $note) {
            $m->wa_message_id = $waMessageId;
            if ($m->status === 'queued') {
                $m->fill(['status' => 'sent', 'error' => $note]);
            }
            $m->save();
            if ($m->status !== 'failed') {
                app(WhatsappCredits::class)->charge($m);
            }
        });
    }

    /**
     * Delivery reports can arrive late, twice or in the wrong order; a message never moves back (read → delivered),
     * and after "failed" only a real delivery counts. The message credit follows the status.
     */
    public function applyStatus(string $status, ?string $code = null, ?string $error = null): void
    {
        $this->locked(function (self $m) use ($status, $code, $error) {
            if ($status === 'failed') {
                if (! in_array($m->status, ['delivered', 'read'], true)) {
                    $m->update(['status' => 'failed', 'error_code' => $code, 'error' => $error ? mb_substr($error, 0, 500) : null]);
                    app(WhatsappCredits::class)->release($m);
                }
            } elseif (isset(self::ORDER[$status]) && self::ORDER[$status] > (self::ORDER[$m->status] ?? self::ORDER['sent'])) {
                $m->update(['status' => $status, 'error_code' => null, 'error' => null]);
                app(WhatsappCredits::class)->charge($m);
            }
        });
    }

    /** Run a change on the current database row, one at a time per message. */
    private function locked(\Closure $change): void
    {
        DB::transaction(function () use ($change) {
            if ($m = self::whereKey($this->id)->lockForUpdate()->first()) {
                $change($m);
                $this->setRawAttributes($m->fresh()->getAttributes(), true);
            }
        });
    }

    /** What to fix for the common Meta error codes. */
    private const FIXES = [
        '190' => 'The WhatsApp token is wrong or has expired. Create a new System User token and update WHATSAPP_TOKEN in .env.',
        '3' => 'The token does not have permission. Create it again with whatsapp_business_messaging and assign the WhatsApp account to the System User.',
        '10' => 'The token does not have permission. Create it again with whatsapp_business_messaging and assign the WhatsApp account to the System User.',
        '200' => 'The token does not have permission. Create it again with whatsapp_business_messaging and assign the WhatsApp account to the System User.',
        '100' => 'Usually WHATSAPP_PHONE_NUMBER_ID is wrong (it is not the mobile number), or the token belongs to another WhatsApp account.',
        '130472' => 'Meta did not deliver this marketing message because this person is part of a WhatsApp experiment. Nothing is wrong with the number.',
        '130497' => 'Meta does not allow this WhatsApp account to message people in this country.',
        '131021' => 'The sender and the receiver are the same number. Use another number.',
        '131026' => 'The number may not be on WhatsApp, its WhatsApp app may be too old, or the person has not accepted the latest WhatsApp terms.',
        '131031' => 'Meta locked or restricted the WhatsApp Business account. Check Account Quality in Meta.',
        '131030' => 'You are using a Meta test number. Add this mobile to the allowed list in API Setup, or use your real business number.',
        '131042' => 'There is a payment problem. Add or fix the payment method of the WhatsApp Business account in Meta.',
        '131047' => 'A template message is needed because this client has not written to you in the last 24 hours.',
        '131048' => 'Meta limited your number because too many messages were blocked or reported.',
        '131049' => 'WhatsApp limits how many marketing messages each person receives, and held this one back. The number is correct. Wait at least 24 hours before trying again.',
        '131050' => 'This client has stopped marketing messages from your number.',
        '132000' => 'The template has a different number of variables than the app sends. Check the header and button of the template in Meta.',
        '132001' => 'The template name or language does not exist in this WhatsApp account, or is not approved yet.',
        '132012' => 'The template variables do not match. Check that the button URL is Dynamic and the header has one variable.',
        '132015' => 'Meta paused this template because of low quality.',
        '132016' => 'Meta disabled this template.',
        '133010' => 'The WhatsApp number is not registered on the Cloud API.',
    ];

    /** Why the message was not sent: what to fix, followed by the exact answer from Meta. */
    public function failureReason(): string
    {
        if (! Setting::bool('whatsapp.show_error_details', true)) {
            return 'WhatsApp could not send the message. Please try again or contact support.';
        }
        $exact = trim((string) $this->error) ?: 'WhatsApp gave no reason.';

        return isset(self::FIXES[$this->error_code ?? ''])
            ? self::FIXES[$this->error_code]." Meta says: {$exact} (code {$this->error_code})"
            : $exact.($this->error_code ? " (code {$this->error_code})" : '');
    }
}
