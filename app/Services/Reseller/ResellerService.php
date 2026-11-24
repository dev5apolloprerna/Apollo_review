<?php

namespace App\Services\Reseller;

use App\Models\Admin;
use App\Models\BusinessAccount;
use App\Models\Reseller;
use App\Models\ResellerCustomerAssignment;
use App\Models\ResellerCustomerTransferLog;
use App\Models\ResellerReferralEvent;
use App\Models\ResellerUser;
use App\Models\Setting;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\Notifier;
use App\Services\PolicyService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ResellerService
{
    public function __construct(private AuditLogger $audit, private Notifier $notifier, private PolicyService $policies) {}

    public function apply(array $data, string $ip): Reseller
    {
        return DB::transaction(function () use ($data, $ip) {
            $reseller = new Reseller(collect($data)->only([
                'contact_name', 'company_name', 'business_type', 'email', 'mobile', 'website', 'address', 'city', 'state',
                'state_code', 'pin_code', 'country', 'gst_registered', 'gstin', 'pan', 'expected_volume', 'reason_for_joining',
            ])->all());
            $reseller->status = 'pending_approval';
            $reseller->save();
            $user = new ResellerUser(['name' => $data['contact_name'], 'email' => $data['email'], 'password' => $data['password']]);
            $user->reseller_id = $reseller->id;
            $user->role = 'owner';
            $user->save();
            $this->policies->recordRequired('reseller', $user->id, 'reseller_signup', $ip);
            $this->notifier->send('reseller_application_received', $user, ['name' => $user->name], "rs_app:{$reseller->id}");
            // Optional auto-approval (off by default). Auto-approved resellers get the commission model only;
            // the prepaid wallet model always needs an explicit Admin decision.
            if (Setting::bool('reseller.auto_approve', false)) {
                $this->approve($reseller, null);
            }

            return $reseller;
        });
    }

    public function approve(Reseller $reseller, ?Admin $admin): void
    {
        if (! in_array($reseller->status, ['pending_verification', 'pending_approval', 'rejected'], true)) {
            throw new \DomainException('Only pending applications can be approved.');
        }
        DB::transaction(function () use ($reseller, $admin) {
            $reseller->forceFill([
                'status' => 'active', 'approved_at' => now(), 'approved_by' => $admin?->id,
                'code' => $reseller->code ?? $this->uniqueCode($reseller->company_name),
            ])->save();
            $this->audit->log('reseller.approved', $reseller, null, ['code' => $reseller->code]);
            $this->notifier->send('reseller_approved', $reseller->users()->first(), ['name' => $reseller->contact_name, 'code' => $reseller->code, 'referral_url' => $reseller->referralUrl(), 'action_url' => route('reseller.login')], "rs_approved:{$reseller->id}");
        });
    }

    public function setStatus(Reseller $reseller, string $status, string $reason): void
    {
        $before = $reseller->status;
        $reseller->forceFill(['status' => $status, 'rejection_reason' => $status === 'rejected' ? $reason : $reseller->rejection_reason])->save();
        $this->audit->log('reseller.status', $reseller, ['status' => $before], ['status' => $status], $reason);
        $key = ['rejected' => 'reseller_rejected', 'suspended' => 'reseller_suspended'][$status] ?? null;
        if ($key) {
            $this->notifier->send($key, $reseller->users()->first(), ['name' => $reseller->contact_name, 'reason' => $reason], "rs_{$status}:{$reseller->id}:".now()->timestamp);
        }
    }

    private function uniqueCode(string $company): string
    {
        $base = Str::upper(Str::substr(preg_replace('/[^A-Za-z]/', '', $company) ?: 'AR', 0, 4));
        do {
            $code = $base.random_int(1000, 9999);
        } while (Reseller::where('code', $code)->exists());

        return $code;
    }

    public function validCode(?string $code): ?Reseller
    {
        if (! $code || ! preg_match('/^[A-Z0-9]{4,20}$/i', $code)) {
            return null;
        }
        $r = Reseller::where('code', strtoupper($code))->first();

        return $r && $r->isOperational() ? $r : null;
    }

    /**
     * First valid referral wins; existing customers are never silently reassigned by clicking another link.
     * Self-referral (same email/mobile as the reseller) is rejected.
     */
    public function attribute(BusinessAccount $account, ?string $code, string $source, string $ip): ?ResellerCustomerAssignment
    {
        $reseller = $this->validCode($code);
        if (! $reseller) {
            return null;
        }
        $owner = $account->owner;
        $ipHash = hash('sha256', $ip.config('app.key'));
        $self = $owner && (strcasecmp($owner->email, $reseller->email) === 0 || ($owner->mobile && $owner->mobile === $reseller->mobile)
            || ResellerUser::where('email', $owner->email)->exists());
        if ($self) {
            ResellerReferralEvent::create(['reseller_id' => $reseller->id, 'type' => 'rejected_self', 'business_account_id' => $account->id, 'ip_hash' => $ipHash]);

            return null;
        }
        if (ResellerCustomerAssignment::where('business_account_id', $account->id)->where('is_current', true)->exists()) {
            ResellerReferralEvent::create(['reseller_id' => $reseller->id, 'type' => 'rejected_existing', 'business_account_id' => $account->id, 'ip_hash' => $ipHash]);

            return null;
        }
        $months = Setting::int('reseller.attribution_months', 0);
        $a = ResellerCustomerAssignment::create([
            'reseller_id' => $reseller->id, 'business_account_id' => $account->id, 'source' => $source,
            'attributed_at' => now(), 'ends_at' => $months > 0 ? now()->addMonths($months) : null, 'is_current' => true,
        ]);
        ResellerReferralEvent::create(['reseller_id' => $reseller->id, 'type' => 'signup', 'business_account_id' => $account->id, 'ip_hash' => $ipHash]);
        $this->notifier->send('reseller_customer_registered', $reseller->users()->first(), ['customer' => $account->name], "rs_cust_reg:{$account->id}");

        return $a;
    }

    /** Admin-only transfer with mandatory reason + audit. Earned commissions are not retroactively changed. */
    public function transfer(BusinessAccount $account, ?Reseller $to, Admin $admin, string $reason): void
    {
        DB::transaction(function () use ($account, $to, $admin, $reason) {
            $current = ResellerCustomerAssignment::where('business_account_id', $account->id)->where('is_current', true)->lockForUpdate()->first();
            $current?->update(['is_current' => false, 'ends_at' => now()]);
            if ($to) {
                ResellerCustomerAssignment::create(['reseller_id' => $to->id, 'business_account_id' => $account->id, 'source' => 'admin', 'attributed_at' => now(), 'is_current' => true]);
            }
            ResellerCustomerTransferLog::create(['business_account_id' => $account->id, 'from_reseller_id' => $current?->reseller_id, 'to_reseller_id' => $to?->id, 'admin_id' => $admin->id, 'reason' => $reason]);
            $this->audit->log('reseller.customer_transferred', $account, ['reseller_id' => $current?->reseller_id], ['reseller_id' => $to?->id], $reason);
        });
    }

    /** Reseller onboards a customer: account + invitation; the customer sets their own password. */
    public function inviteCustomer(Reseller $reseller, array $data): User
    {
        if (! $reseller->isOperational()) {
            abort(403);
        }
        if (User::where('email', $data['email'])->exists()) {
            throw ValidationException::withMessages(['email' => 'An Apollo Review account already exists for this email. Ask the customer to sign up with your referral link or contact support.']);
        }

        return DB::transaction(function () use ($reseller, $data) {
            $account = BusinessAccount::create(['name' => $data['business_name']]);
            $user = new User(['name' => $data['owner_name'], 'email' => $data['email'], 'mobile' => $data['mobile']]);
            $user->business_account_id = $account->id;
            $user->role = 'owner';
            $user->activation_token = hash('sha256', $token = Str::random(48));
            $user->activation_expires_at = now()->addDays(Setting::int('reseller.invite_valid_days', 7));
            $user->save();
            ResellerCustomerAssignment::create(['reseller_id' => $reseller->id, 'business_account_id' => $account->id, 'source' => 'reseller_onboarding', 'attributed_at' => now(), 'is_current' => true]);
            $this->notifier->send('customer_invitation', $user, ['name' => $user->name, 'reseller' => $reseller->company_name, 'action_url' => route('activation.show', $token)], "invite:{$user->id}");
            $this->audit->log('reseller.customer_invited', $account, null, ['reseller_id' => $reseller->id]);

            return $user;
        });
    }
}
