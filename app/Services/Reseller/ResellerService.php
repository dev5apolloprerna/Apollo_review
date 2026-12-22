<?php

namespace App\Services\Reseller;

use App\Models\Admin;
use App\Models\BusinessAccount;
use App\Models\PhysicalProduct;
use App\Models\Reseller;
use App\Models\ResellerCustomerAssignment;
use App\Models\ResellerCustomerTransferLog;
use App\Models\ResellerProductDiscount;
use App\Models\ResellerReferralEvent;
use App\Models\ResellerUser;
use App\Models\Setting;
use App\Models\SubscriptionPlan;
use App\Models\User;
use App\Notifications\CustomerCredentials;
use App\Notifications\ResellerCredentials;
use App\Services\AuditLogger;
use App\Services\Notifier;
use App\Support\Mobile;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ResellerService
{
    public function __construct(private AuditLogger $audit, private Notifier $notifier) {}

    /**
     * Resellers are created ONLY by Admin (no public application). The account is active immediately,
     * gets a reseller code, the product-wise discounts agreed with the reseller, and a login that is
     * emailed to the reseller with a temporary password (must be changed on first login).
     *
     * @param  array<string,array<int,array{type?:string,value?:string|float|null,renewal?:bool}>>  $discounts
     */
    public function createByAdmin(array $data, array $discounts, Admin $admin): Reseller
    {
        $password = $this->temporaryPassword();

        $reseller = DB::transaction(function () use ($data, $discounts, $admin, $password) {
            $reseller = new Reseller(collect($data)->only([
                'contact_name', 'company_name', 'business_type', 'email', 'mobile', 'website', 'address', 'city', 'state',
                'state_code', 'pin_code', 'gst_registered', 'gstin', 'pan', 'expected_volume',
                'commission_enabled', 'renewal_commission_enabled', 'reseller_pricing_profile_id',
            ])->all());
            $reseller->forceFill([
                'status' => 'active', 'approved_at' => now(), 'approved_by' => $admin->id,
                'code' => $this->uniqueCode($data['company_name']),
            ])->save();

            $user = new ResellerUser(['name' => $data['contact_name'], 'email' => strtolower($data['email']), 'password' => $password]);
            $user->reseller_id = $reseller->id;
            $user->role = 'owner';
            $user->must_change_password = true;
            $user->save();

            $this->saveDiscounts($reseller, $discounts, $admin);
            $this->audit->log('reseller.created_by_admin', $reseller, null, ['code' => $reseller->code, 'admin_id' => $admin->id]);

            return $reseller;
        });

        // Send only after the commit so a rolled-back reseller never receives a login.
        $this->sendCredentials($reseller->users()->first(), $password, $reseller);

        return $reseller;
    }

    /** Admin "resend login": issues a NEW temporary password (we never store or re-send the old one). */
    public function resetCredentials(Reseller $reseller, Admin $admin): bool
    {
        $user = $reseller->users()->where('role', 'owner')->first() ?? $reseller->users()->firstOrFail();
        $password = $this->temporaryPassword();
        $user->forceFill(['password' => $password, 'must_change_password' => true, 'remember_token' => Str::random(60)])->save();
        $this->audit->log('reseller.credentials_reset', $reseller, null, ['admin_id' => $admin->id]);

        return $this->sendCredentials($user, $password, $reseller);
    }

    /**
     * A mail failure must not lose the reseller that was just created: it is reported, credentials_sent_at stays
     * empty (shown on the Admin page) and Admin can use "Reset & email new login" once mail works.
     */
    private function sendCredentials(ResellerUser $user, string $password, Reseller $reseller): bool
    {
        try {
            $user->notify(new ResellerCredentials($user->email, $password, $reseller->code));
        } catch (\Throwable $e) {
            report($e);

            return false;
        }
        $user->forceFill(['credentials_sent_at' => now()])->save();

        return true;
    }

    /** Auto-generated password: 12 chars, letters + digits (satisfies the portal password rule), no look-alike symbols. */
    public function temporaryPassword(): string
    {
        return Str::password(10, symbols: false).random_int(10, 99);
    }

    /**
     * Upsert product-wise discounts. A blank value removes the reseller-specific discount for that product
     * (the generic Commission Rules then apply). Already-earned commission is never changed — it keeps its snapshot.
     */
    public function saveDiscounts(Reseller $reseller, array $discounts, Admin $admin): void
    {
        $valid = [
            'plan' => SubscriptionPlan::pluck('id')->all(),
            // AI generation packages are no longer part of the reseller discount form (21 Dec 2026).
            'whatsapp_package' => \App\Models\WhatsappPackage::pluck('id')->all(),
            'physical_product' => PhysicalProduct::pluck('id')->all(),
        ];
        $before = $reseller->productDiscounts()->get(['product_type', 'product_id', 'discount_type', 'value', 'applies_to_renewal'])->toArray();

        foreach ($discounts as $type => $rows) {
            if (! isset($valid[$type]) || ! is_array($rows)) {
                continue;
            }
            foreach ($rows as $productId => $row) {
                if (! in_array((int) $productId, $valid[$type], true)) {
                    continue;
                }
                $value = $row['value'] ?? null;
                $key = ['reseller_id' => $reseller->id, 'product_type' => $type, 'product_id' => (int) $productId];
                if ($value === null || $value === '') {
                    ResellerProductDiscount::where($key)->delete();

                    continue;
                }
                $calc = ($row['type'] ?? 'percent') === 'fixed' ? 'fixed' : 'percent';
                if (! is_numeric($value) || $value < 0 || ($calc === 'percent' && $value > 100)) {
                    throw ValidationException::withMessages(["discounts.{$type}.{$productId}.value" => 'Discount must be 0–100 % or a positive ₹ amount.']);
                }
                ResellerProductDiscount::updateOrCreate($key, [
                    'discount_type' => $calc, 'value' => $value, 'applies_to_renewal' => ! empty($row['renewal']),
                    'is_active' => true, 'updated_by' => $admin->id,
                ]);
            }
        }
        $after = $reseller->productDiscounts()->get(['product_type', 'product_id', 'discount_type', 'value', 'applies_to_renewal'])->toArray();
        if ($before != $after) {
            $this->audit->log('reseller.discounts_updated', $reseller, ['discounts' => $before], ['discounts' => $after]);
        }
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
        $self = $owner && (strcasecmp($owner->email, $reseller->email) === 0 || ($owner->mobile && $owner->mobile === Mobile::normalize($reseller->mobile))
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

    /** Back-compat: create the customer and return the user (the password is emailed to the customer). */
    public function inviteCustomer(Reseller $reseller, array $data): User
    {
        return $this->createCustomer($reseller, $data)['user'];
    }

    /**
     * Reseller adds a customer: business account + owner login with an AUTO-GENERATED password.
     * The password is emailed to the customer and returned ONCE so the reseller can share it (copy / WhatsApp);
     * it is never stored in plain text. The customer must choose their own password on first login.
     * Mobile number is unique system-wide (validation + DB unique index), so a customer can never be created
     * twice by two different resellers. The message never reveals WHICH reseller owns the number.
     *
     * @return array{user:User,password:string,emailed:bool}
     */
    public function createCustomer(Reseller $reseller, array $data): array
    {
        if (! $reseller->isOperational()) {
            abort(403);
        }
        $data['email'] = strtolower($data['email']);
        $data['country_code'] = Mobile::code($data['country_code'] ?? null);
        $data['mobile'] = Mobile::normalize($data['mobile'], $data['country_code']);
        if (User::where('mobile', $data['mobile'])->exists()) {
            throw ValidationException::withMessages(['mobile' => 'This mobile number is already registered with Apollo Review. Each customer can be added only once — contact support if you believe this customer should be yours.']);
        }
        if (User::where('email', $data['email'])->exists()) {
            throw ValidationException::withMessages(['email' => 'An Apollo Review account already exists for this email. Contact support if this customer should be assigned to you.']);
        }
        if ($data['mobile'] === Mobile::normalize($reseller->mobile) || strcasecmp($data['email'], $reseller->email) === 0) {
            throw ValidationException::withMessages(['mobile' => 'You cannot add yourself as a customer.']);
        }
        $password = $this->temporaryPassword();

        try {
            $user = DB::transaction(function () use ($reseller, $data, $password) {
                // City / State / Country / GST asked on the reseller's "Add customer" form, as on the signup page.
                $account = BusinessAccount::create(['name' => $data['business_name']] + array_filter([
                    'city' => trim((string) ($data['city'] ?? '')), 'state' => $data['state'] ?? null,
                    'country' => \App\Support\Location::country($data['country'] ?? null), 'gstin' => $data['gstin'] ?? null,
                ], fn ($v) => $v !== null && $v !== ''));
                $user = new User(['name' => $data['owner_name'], 'email' => $data['email'], 'country_code' => $data['country_code'], 'mobile' => $data['mobile'], 'password' => $password]);
                $user->business_account_id = $account->id;
                $user->role = 'owner';
                $user->must_change_password = true;
                // The login is sent to this email, so it is treated as verified; the customer can sign in right away.
                $user->email_verified_at = now();
                $user->save();
                ResellerCustomerAssignment::create(['reseller_id' => $reseller->id, 'business_account_id' => $account->id, 'source' => 'reseller_onboarding', 'attributed_at' => now(), 'is_current' => true]);
                $this->audit->log('reseller.customer_created', $account, null, ['reseller_id' => $reseller->id, 'login' => 'auto_password']);

                return $user;
            });
        } catch (QueryException $e) {
            // Two resellers submitted the same mobile/email at the same moment — the DB unique index decides.
            if (! in_array($e->getCode(), ['23000', '23505'], true)) {
                throw $e;
            }
            throw ValidationException::withMessages(['mobile' => 'This mobile number or email was just registered by someone else.']);
        }

        return ['user' => $user, 'password' => $password, 'emailed' => $this->sendCustomerCredentials($user, $password, $reseller)];
    }

    /**
     * Reseller "Reset & resend login" for one of its customers: a NEW auto-generated password (the old one is never
     * stored or re-sent). Allowed only while the customer has not yet set their own password, so a reseller can
     * never take over an account the customer is already using.
     *
     * @return array{user:User,password:string,emailed:bool}
     */
    public function resetCustomerPassword(Reseller $reseller, User $user): array
    {
        abort_unless($reseller->ownsCustomer((int) $user->business_account_id), 404);
        if (! $user->must_change_password && ! $user->activation_token) {
            throw ValidationException::withMessages(['password' => 'This customer has already set their own password. They can use “Forgot password” on the login page.']);
        }
        $password = $this->temporaryPassword();
        $user->forceFill([
            'password' => $password, 'must_change_password' => true, 'remember_token' => Str::random(60),
            'activation_token' => null, 'activation_expires_at' => null, 'email_verified_at' => $user->email_verified_at ?? now(),
        ])->save();
        $this->audit->log('reseller.customer_password_reset', $user->businessAccount, null, ['reseller_id' => $reseller->id, 'user_id' => $user->id]);

        return ['user' => $user, 'password' => $password, 'emailed' => $this->sendCustomerCredentials($user, $password, $reseller)];
    }

    private function sendCustomerCredentials(User $user, string $password, Reseller $reseller): bool
    {
        try {
            $user->notify(new CustomerCredentials($user->email, $password, $reseller->company_name));
        } catch (\Throwable $e) {
            report($e); // the reseller still sees the password once on screen and can share it

            return false;
        }
        $user->forceFill(['credentials_sent_at' => now()])->save();

        return true;
    }
}
