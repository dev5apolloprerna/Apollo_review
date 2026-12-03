<?php

namespace App\Services;

use App\Models\BusinessAccount;
use App\Models\BusinessProfile;
use App\Models\ComplimentaryEntitlement;
use App\Models\ReviewCampaign;
use App\Models\Subscription;
use App\Services\Subscription\EntitlementService;
use App\Services\Subscription\ExtensionService;
use App\Services\Subscription\TrialService;
use App\Support\SafeRedirect;
use Illuminate\Validation\ValidationException;

class CampaignService
{
    public function __construct(
        private TrialService $trials,
        private EntitlementService $entitlements,
        private ExtensionService $extensions,
        private AuditLogger $audit,
    ) {}

    public function create(BusinessAccount $account, BusinessProfile $profile, array $data): ReviewCampaign
    {
        abort_unless($profile->business_account_id === $account->id, 404);
        if (! empty($data['google_review_url']) && ! SafeRedirect::isAllowedGoogleReviewUrl($data['google_review_url'])) {
            throw ValidationException::withMessages(['google_review_url' => 'Enter a valid https Google review link.']);
        }
        $campaign = new ReviewCampaign($data + ['business_profile_id' => $profile->id]);
        $campaign->business_account_id = $account->id;
        $campaign->status = 'draft';
        $campaign->save();
        $campaign->productsServices()->sync($profile->productsServices()->where('is_active', true)->pluck('id'));
        $questionnaires = app(Questionnaire\QuestionnaireService::class);
        $questionnaires->newDraft($campaign);
        // Start from the default review template of the business's industry / category / services, if Admin set one.
        $questionnaires->applyDefaultTemplate($campaign->setRelation('profile', $profile));

        return $campaign;
    }

    /**
     * Activation rules:
     *  - first campaign of a never-trialled account → starts the free trial
     *  - campaign with a usable paid/complimentary subscription → active
     *  - unconsumed complimentary QR grant → consumed into a complimentary subscription
     *  - otherwise → the customer must buy a plan / additional QR for this campaign
     */
    public function activate(ReviewCampaign $campaign): string
    {
        if (! $campaign->active_questionnaire_version_id) {
            throw ValidationException::withMessages(['questionnaire' => 'Publish the questionnaire before activating this campaign.']);
        }
        if (! $campaign->googleReviewUrl()) {
            throw ValidationException::withMessages(['google_review_url' => 'Add your Google review link before activating.']);
        }
        $account = $campaign->businessAccount;

        if ($this->entitlements->currentFor($campaign)) {
            $this->setStatus($campaign, 'active');

            return 'active';
        }
        if ($this->trials->isEligible($account)) {
            $this->setStatus($campaign, 'active');
            $this->trials->start($account, $campaign);

            return 'trial_started';
        }
        $grant = ComplimentaryEntitlement::where('business_account_id', $account->id)->where('type', 'qr_campaign')->where('consumed', false)->first();
        if ($grant) {
            $this->extensions->grantComplimentarySubscription($campaign, $grant->admin,(int) $grant->days, (int) $grant->quantity, $grant->reason, $grant);

            return 'complimentary';
        }
        // Campaign stays available as draft; QR still works for direct Google review.
        if (Subscription::where('review_campaign_id', $campaign->id)->exists()) {
            $this->setStatus($campaign, 'active');

            return 'needs_renewal';
        }

        return 'needs_purchase';
    }

    public function setStatus(ReviewCampaign $campaign, string $status): void
    {
        $allowed = ['draft' => ['active', 'archived'], 'active' => ['paused', 'archived'], 'paused' => ['active', 'archived'], 'archived' => ['active']];
        if ($campaign->status !== $status && ! in_array($status, $allowed[$campaign->status] ?? [], true)) {
            throw new \DomainException("Cannot move campaign from {$campaign->status} to {$status}.");
        }
        $before = $campaign->status;
        $campaign->forceFill(['status' => $status, 'activated_at' => $campaign->activated_at ?? ($status === 'active' ? now() : null)])->save();
        $this->audit->log('campaign.status', $campaign, ['status' => $before], ['status' => $status]);
    }
}
