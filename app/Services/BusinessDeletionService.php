<?php

namespace App\Services;

use App\Models\AiUsageLog;
use App\Models\AiUsageReservation;
use App\Models\ApprovedPrintDesign;
use App\Models\BusinessAccount;
use App\Models\BusinessProfile;
use App\Models\FeedbackAnswer;
use App\Models\FeedbackSession;
use App\Models\OrderItem;
use App\Models\PhysicalOrder;
use App\Models\Question;
use App\Models\QuestionnaireVersion;
use App\Models\ReviewCampaign;
use App\Models\ReviewDraft;
use App\Models\ReviewEvent;
use App\Models\Subscription;
use App\Support\BusinessFiles;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Deletes a business profile or a whole customer (business account).
 *
 * Business profile: deleted PERMANENTLY together with everything that belongs to it — its QR campaigns,
 * questionnaires and questions, products & services, every feedback session with its answers, AI review drafts,
 * ratings and review events, and its logo. Old printed QR codes then show a "QR code no longer active" page.
 *
 * Kept on purpose (tax records must be retained by law): orders, invoices, payments, credit notes, commissions,
 * print orders and AI cost logs. Their link to the deleted QR campaign is cleared; subscriptions of the deleted
 * QR codes are cancelled so no renewal reminders are sent for them.
 *
 * Customer (business account): all of its profiles are deleted as above; the account itself is only marked
 * "deleted" because orders, invoices and commissions point at it.
 */
class BusinessDeletionService
{
    public function __construct(private AuditLogger $audit) {}

    /** Paid (non-trial) subscriptions that are still running on this profile's QR codes. */
    public function runningPaidPlans(BusinessProfile $profile): int
    {
        $ids = $profile->campaigns()->pluck('id');

        return \App\Models\Subscription::whereIn('review_campaign_id', $ids)
            ->where('status', 'active')->where('expires_at', '>', now())
            ->where(fn ($q) => $q->whereNull('is_trial')->orWhere('is_trial', false))
            ->count();
    }

    /** How many records a delete would remove (shown in the confirmation box). */
    public function summary(BusinessProfile $profile): array
    {
        $campaignIds = ReviewCampaign::where('business_profile_id', $profile->id)->pluck('id');

        return [
            'campaigns' => $campaignIds->count(),
            'feedback' => FeedbackSession::whereIn('review_campaign_id', $campaignIds)->count(),
            'questions' => Question::whereIn('questionnaire_version_id', QuestionnaireVersion::whereIn('review_campaign_id', $campaignIds)->select('id'))->count(),
        ];
    }

    public function deleteProfile(BusinessProfile $profile, ?string $reason = null): void
    {
        $counts = DB::transaction(function () use ($profile, $reason) {
            $before = $profile->only(['name', 'slug', 'business_account_id']);
            $counts = ['campaigns' => 0, 'feedback_sessions' => 0, 'answers' => 0, 'review_drafts' => 0, 'questions' => 0];
            foreach (ReviewCampaign::where('business_profile_id', $profile->id)->get() as $campaign) {
                foreach ($this->purgeCampaign($campaign) as $k => $n) {
                    $counts[$k] += $n;
                }
            }
            // AI cost logs are kept for finance reports, without the link to the deleted profile.
            AiUsageLog::where('business_profile_id', $profile->id)->update(['business_profile_id' => null]);
            $counts['products_services'] = $profile->productsServices()->count();
            $profile->productsServices()->delete();
            BusinessFiles::deleteLogo($profile);
            $this->removeEmptyFolder($profile);
            // WhatsApp messages of this profile, then clients who only belonged to it (STOP requests are kept).
            app(\App\Services\Whatsapp\WhatsappCredits::class)->releaseHeld(\App\Models\WhatsappMessage::where('business_profile_id', $profile->id));
            \App\Models\WhatsappMessage::where('business_profile_id', $profile->id)->delete();
            \App\Models\WhatsappClient::where('business_account_id', $profile->business_account_id)->whereNull('opted_out_at')->doesntHave('messages')->delete();
            $profile->forceDelete();
            $this->audit->log('business_profile.deleted', $profile, $before + ['deleted' => $counts], null, $reason);

            return $counts;
        });
        Log::info('Business profile deleted permanently', ['profile_id' => $profile->id] + $counts);
    }

    public function deleteAccount(BusinessAccount $account, string $reason): void
    {
        DB::transaction(function () use ($account, $reason) {
            foreach ($account->profiles()->get() as $profile) {
                $this->deleteProfile($profile, 'Customer deleted: '.$reason);
            }
            // Campaigns without a profile, if any.
            foreach ($account->campaigns()->get() as $campaign) {
                $this->purgeCampaign($campaign);
            }
            // Users can no longer log in, and their email can be used to register again.
            foreach ($account->users()->get() as $user) {
                $user->forceFill([
                    'email' => 'deleted-'.$user->id.'-'.now()->timestamp.'@deleted.invalid',
                    'password' => Hash::make(Str::random(40)),
                    'remember_token' => null,
                ])->saveQuietly();
            }
            \App\Models\WhatsappClient::where('business_account_id', $account->id)->whereNull('opted_out_at')->delete();
            \App\Models\WhatsappClient::where('business_account_id', $account->id)->update(['name' => 'Removed']); // STOP requests stay valid
            \App\Models\BusinessApiKey::where('business_account_id', $account->id)->whereNull('revoked_at')->update(['revoked_at' => now()]);
            // Status "deleted" (not a database delete): orders, invoices, subscriptions and commissions all point at
            // this account and must keep showing the customer's name in finance reports. The customer list hides it.
            $before = ['status' => $account->status, 'name' => $account->name];
            $account->forceFill(['status' => 'deleted', 'deletion_requested_at' => $account->deletion_requested_at ?? now()])->save();
            $this->audit->log('customer.deleted', $account, $before, ['status' => 'deleted'], $reason);
        });
    }

    /**
     * Remove one QR campaign and all of its review data. Returns how many rows of each kind were removed.
     *
     * @return array<string,int>
     */
    private function purgeCampaign(ReviewCampaign $campaign): array
    {
        $sessionIds = FeedbackSession::where('review_campaign_id', $campaign->id)->pluck('id');
        $versionIds = QuestionnaireVersion::where('review_campaign_id', $campaign->id)->pluck('id');
        $counts = ['campaigns' => 1, 'feedback_sessions' => $sessionIds->count(), 'answers' => 0, 'review_drafts' => 0,
            'questions' => Question::whereIn('questionnaire_version_id', $versionIds)->count()];

        foreach ($sessionIds->chunk(500) as $ids) {
            AiUsageReservation::whereIn('feedback_session_id', $ids)->update(['feedback_session_id' => null]);
            $counts['answers'] += FeedbackAnswer::whereIn('feedback_session_id', $ids)->delete();
            $counts['review_drafts'] += ReviewDraft::whereIn('feedback_session_id', $ids)->delete();
        }
        ReviewEvent::where('review_campaign_id', $campaign->id)->delete();
        foreach ($sessionIds->chunk(500) as $ids) {
            FeedbackSession::whereIn('id', $ids)->delete();
        }
        // Answers are gone, so the questions and questionnaire versions can go too.
        $campaign->forceFill(['active_questionnaire_version_id' => null])->saveQuietly();
        Question::whereIn('questionnaire_version_id', $versionIds)->delete();
        QuestionnaireVersion::whereIn('id', $versionIds)->delete();
        $campaign->productsServices()->detach();

        // Financial records stay; only their link to this QR is cleared. Running subscriptions of this QR are cancelled.
        Subscription::where('review_campaign_id', $campaign->id)
            ->whereIn('status', ['pending_payment', 'trial', 'active', 'payment_failed', 'grace_period', 'suspended'])
            ->update(['status' => 'cancelled']);
        Subscription::where('review_campaign_id', $campaign->id)->update(['review_campaign_id' => null]);
        OrderItem::where('review_campaign_id', $campaign->id)->update(['review_campaign_id' => null]);
        AiUsageLog::where('review_campaign_id', $campaign->id)->update(['review_campaign_id' => null]);
        PhysicalOrder::where('review_campaign_id', $campaign->id)->update(['review_campaign_id' => null]);
        ApprovedPrintDesign::where('review_campaign_id', $campaign->id)->update(['review_campaign_id' => null]);

        $campaign->delete();

        return $counts;
    }

    /** Remove the business's own folder (<root>/<slug>/logo) when nothing else is left in it. */
    private function removeEmptyFolder(BusinessProfile $profile): void
    {
        if (! $profile->slug) {
            return;
        }
        $folder = BusinessFiles::root().'/'.BusinessFiles::folder($profile->slug);
        foreach ([$folder.'/logo', $folder] as $dir) {
            if (is_dir($dir) && count(scandir($dir)) === 2) {
                @rmdir($dir);
            }
        }
    }
}
