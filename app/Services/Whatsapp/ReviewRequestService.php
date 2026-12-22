<?php

namespace App\Services\Whatsapp;

use App\Models\BusinessProfile;
use App\Models\ReviewCampaign;
use App\Models\Setting;
use App\Models\User;
use App\Models\WhatsappClient;
use App\Models\WhatsappMessage;
use App\Services\Subscription\EntitlementService;
use App\Support\SafeRedirect;
use App\Support\Mobile;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

/** Registers a client and sends the approved WhatsApp template with a personal review link. */
class ReviewRequestService
{
    public function __construct(private WhatsappCloud $whatsapp, private EntitlementService $entitlements, private WhatsappCredits $credits) {}

    /** Newest active QR campaign of the profile with a running plan; its page is the "AI review" link. */
    public function campaignFor(BusinessProfile $profile): ?ReviewCampaign
    {
        return $profile->campaigns->where('status', 'active')->sortByDesc('id')
            ->first(fn ($c) => $c->active_questionnaire_version_id && $this->entitlements->currentFor($c));
    }

    public static function googleUrl(BusinessProfile $profile, ?ReviewCampaign $campaign): ?string
    {
        $url = $profile->google_review_url ?: $campaign?->google_review_url;

        return SafeRedirect::isAllowedGoogleReviewUrl($url) ? $url : null;
    }

    /** $mobile is the number without country code; $countryCode the calling code chosen with it ("91" when empty). */
    public function send(BusinessProfile $profile, User $user, string $name, string $mobile, string $type, ?string $countryCode = null): WhatsappMessage
    {
        $countryCode = Mobile::code($countryCode);
        $fail = fn (string $field, string $message) => throw ValidationException::withMessages([$field => $message])->errorBag('whatsapp');
        if (! $this->whatsapp->isConfigured()) {
            $missing = array_keys(array_filter(['WHATSAPP_TOKEN' => blank(config('whatsapp.meta.access_token')), 'WHATSAPP_PHONE_NUMBER_ID' => blank(config('whatsapp.meta.phone_number_id')), 'WHATSAPP_TEMPLATE_NAME' => blank(config('whatsapp.templates.review_request.name'))]));
            $fail('whatsapp', Setting::bool('whatsapp.show_error_details', true)
                ? 'WhatsApp is not connected. Missing in .env: '.implode(', ', $missing).'. Add it, then run php artisan config:clear.'
                : 'WhatsApp sending is not connected yet. Please contact support.');
        }
        $campaign = $this->campaignFor($profile);
        if (! $campaign) {
            $fail('whatsapp', 'This business needs an active QR campaign with a running plan.');
        }
        if ($type === 'direct' && ! self::googleUrl($profile, $campaign)) {
            $fail('review_type', 'Add the Google review link in this business profile first.');
        }

        // One request at a time per business, so a double click cannot send twice.
        $lock = Cache::lock('whatsapp-send:'.$profile->business_account_id, 30);
        if (! $lock->get()) {
            $fail('whatsapp', 'Another message is being sent. Please try again in a few seconds.');
        }
        try {
            $client = WhatsappClient::where('business_account_id', $profile->business_account_id)->where('country_code', $countryCode)->where('mobile', $mobile)->first();
            // Every business sends from the same number, so a STOP given to one applies to all.
            if (WhatsappClient::where('country_code', $countryCode)->where('mobile', $mobile)->whereNotNull('opted_out_at')->exists()) {
                $fail('mobile', 'This client replied STOP and does not want WhatsApp messages.');
            }
            if ($client && $client->messages()->where('business_profile_id', $profile->id)->where('status', '!=', 'failed')->where('created_at', '>', now()->subDay())->exists()) {
                $fail('mobile', 'A review request was already sent to this client in the last 24 hours.');
            }
            // Meta: retrying a person who reached the marketing limit within 24 hours only extends the block.
            if (WhatsappMessage::where('error_code', '131049')->where('updated_at', '>', now()->subDay())->whereHas('client', fn ($q) => $q->where('country_code', $countryCode)->where('mobile', $mobile))->exists()) {
                $fail('mobile', 'WhatsApp limited marketing messages to this person (code 131049). Please wait 24 hours before trying again.');
            }
            // The credit is held and the message is recorded together, before Meta is called.
            $message = DB::transaction(function () use ($profile, $campaign, $user, $client, $name, $mobile, $type, $countryCode) {
                $purchase = $this->credits->reserve($profile->business_account_id);
                if (! $purchase) {
                    return null;
                }
                $client ??= new WhatsappClient(['business_account_id' => $profile->business_account_id, 'country_code' => $countryCode, 'mobile' => $mobile]);
                $client->fill(['name' => $name, 'consent_at' => now()])->save();

                return WhatsappMessage::create([
                    'business_account_id' => $profile->business_account_id, 'whatsapp_client_id' => $client->id, 'business_profile_id' => $profile->id,
                    'review_campaign_id' => $campaign->id, 'user_id' => $user->id, 'review_type' => $type, 'status' => 'queued',
                    'whatsapp_package_purchase_id' => $purchase->id, 'credit_status' => 'reserved',
                ]);
            });
            if (! $message) {
                $fail('whatsapp', WhatsappCredits::EMPTY_MESSAGE);
            }
            try {
                $sent = $this->whatsapp->sendReviewRequest($mobile, ['customer_name' => $name, 'business_name' => $profile->name, 'review_link' => $message->link()], $message->token, $countryCode);
                $message->markAccepted($sent['id'], $sent['held'] ? WhatsappMessage::HELD : null);
            } catch (WhatsappException $e) {
                if ($e->uncertain) {
                    // Keep the credit held: the delivery report settles it, or WhatsappCredits::closeUnconfirmed() after a day.
                    $message->update(['error' => mb_substr(WhatsappMessage::UNCONFIRMED.' '.$e->getMessage(), 0, 500)]);
                } else {
                    $message->applyStatus('failed', $e->errorCode, $e->getMessage()); // also releases the credit
                }
                Log::warning('WhatsApp review request failed', ['message_id' => $message->id, 'code' => $e->errorCode, 'error' => $e->getMessage()]);
            }

            return $message;
        } finally {
            $lock->release();
        }
    }
}
