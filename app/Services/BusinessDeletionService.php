<?php

namespace App\Services;

use App\Models\BusinessAccount;
use App\Models\BusinessProfile;
use App\Models\ReviewCampaign;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * Deletes a business profile or a whole customer (business account).
 *
 * Both are "soft" deletes: the record disappears from every list, its QR codes stop collecting feedback and the
 * customer can no longer log in, but invoices, payments, commissions and feedback history are kept — tax
 * invoices must be retained by law and other customers' reports must not change.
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

    public function deleteProfile(BusinessProfile $profile, ?string $reason = null): void
    {
        DB::transaction(function () use ($profile, $reason) {
            foreach ($profile->campaigns()->get() as $campaign) {
                $this->archiveCampaign($campaign);
            }
            $before = $profile->only(['name', 'slug', 'business_account_id']);
            // Free the QR link name so a new profile can use it; old printed QR codes show a "closed" page.
            $profile->forceFill([
                'slug' => Str::limit((string) $profile->slug, 80, '').'-deleted-'.$profile->id,
                'is_active' => false,
            ])->saveQuietly();
            $profile->delete();
            $this->audit->log('business_profile.deleted', $profile, $before, null, $reason);
        });
    }

    public function deleteAccount(BusinessAccount $account, string $reason): void
    {
        DB::transaction(function () use ($account, $reason) {
            foreach ($account->profiles()->get() as $profile) {
                $this->deleteProfile($profile, 'Customer deleted: '.$reason);
            }
            // Campaigns without a profile, if any.
            foreach ($account->campaigns()->get() as $campaign) {
                $this->archiveCampaign($campaign);
            }
            // Users can no longer log in, and their email can be used to register again.
            foreach ($account->users()->get() as $user) {
                $user->forceFill([
                    'email' => 'deleted-'.$user->id.'-'.now()->timestamp.'@deleted.invalid',
                    'password' => Hash::make(Str::random(40)),
                    'remember_token' => null,
                ])->saveQuietly();
            }
            \App\Models\BusinessApiKey::where('business_account_id', $account->id)->whereNull('revoked_at')->update(['revoked_at' => now()]);
            // Status "deleted" (not a database delete): orders, invoices, subscriptions and commissions all point at
            // this account and must keep showing the customer's name in finance reports. The customer list hides it.
            $before = ['status' => $account->status, 'name' => $account->name];
            $account->forceFill(['status' => 'deleted', 'deletion_requested_at' => $account->deletion_requested_at ?? now()])->save();
            $this->audit->log('customer.deleted', $account, $before, ['status' => 'deleted'], $reason);
        });
    }

    private function archiveCampaign(ReviewCampaign $campaign): void
    {
        if ($campaign->status !== 'archived') {
            $campaign->forceFill(['status' => 'archived'])->save();
        }
    }
}
