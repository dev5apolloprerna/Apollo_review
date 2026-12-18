<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\BillingProfile;
use App\Models\BusinessAccount;
use App\Support\Gstin;
use Illuminate\Http\Request;

class BillingProfileController extends Controller
{
    public static function rules(Request $request): array
    {
        return [
            'is_registered' => 'boolean', 'legal_name' => 'required|string|max:190', 'contact_name' => 'nullable|string|max:120',
            'gstin' => ['nullable', 'required_if:is_registered,1', fn ($a, $v, $f) => $v && ! Gstin::isValid($v, $request->state_code) ? $f('GSTIN format/checksum is invalid or does not match the selected state. (Format validation does not confirm active registration.)') : null],
            'address' => 'required|string|max:255', 'city' => 'required|string|max:100', 'state_code' => 'required|in:'.implode(',', array_keys(Gstin::STATES)),
            'pin_code' => ['required', 'regex:/^\d{6}$/'], 'email' => 'required|email|max:190', 'mobile' => 'nullable|string|max:20', 'is_default' => 'boolean',
        ];
    }

    /**
     * A new, unsaved billing profile filled with what the customer already gave us, so nothing has to be typed twice:
     * business name, owner (contact person), email, mobile, and the address / city / state of the first business.
     */
    public static function prefill(BusinessAccount $account): BillingProfile
    {
        $owner = $account->owner ?? auth('web')->user();
        $business = $account->profiles()->oldest()->first();
        // City, State and GST number from the signup page first, then the first business profile.
        $state = $account->state ?: $business?->state;
        $stateCode = $state ? array_search(mb_strtolower(trim($state)), array_map('mb_strtolower', Gstin::STATES), true) : false;
        $gstin = $account->gstin && Gstin::isValid($account->gstin) ? $account->gstin : null;

        return new BillingProfile(array_filter([
            'legal_name' => $business?->name ?: $account->name, 'contact_name' => $owner?->name, 'email' => $owner?->email,
            'mobile' => $owner?->mobile ?: $business?->contact_number, 'address' => $business?->address, 'city' => $account->city ?: $business?->city,
            'state_code' => $stateCode !== false ? (string) $stateCode : ($gstin ? substr($gstin, 0, 2) : null), 'country' => $account->country ?: 'India',
            'gstin' => $gstin, 'is_registered' => $gstin ? true : null,
        ], fn ($v) => $v !== null && $v !== ''));
    }

    /** Only a path on this site may be used to come back (e.g. to the checkout), never another website. */
    private static function back(Request $request, string $fallback)
    {
        $to = (string) $request->input('return_to');
        $ok = $to !== '' && (str_starts_with($to, '/') && ! str_starts_with($to, '//') || str_starts_with($to, rtrim(url('/'), '/').'/'));

        return redirect($ok ? $to : $fallback);
    }

    private function find(int $id): BillingProfile
    {
        return current_business()->billingProfiles()->findOrFail($id);
    }

    public function index()
    {
        return view('customer.billing.profiles', ['profiles' => current_business()->billingProfiles()->get()]);
    }

    public function create()
    {
        return view('customer.billing.profile-form', ['profile' => self::prefill(current_business()), 'states' => Gstin::STATES, 'returnTo' => request('return_to')]);
    }

    public function store(Request $request)
    {
        $data = $request->validate(self::rules($request));
        $data['state'] = Gstin::STATES[$data['state_code']];
        $data['gstin'] = ! empty($data['gstin']) ? strtoupper($data['gstin']) : null;
        $account = current_business();
        if (! empty($data['is_default']) || ! $account->billingProfiles()->exists()) {
            $account->billingProfiles()->update(['is_default' => false]);
            $data['is_default'] = true;
        }
        $account->billingProfiles()->create($data);

        return self::back($request, route('billing-profiles.index'))->with('status', 'Billing profile saved.');
    }

    public function edit(int $billing_profile)
    {
        return view('customer.billing.profile-form', ['profile' => $this->find($billing_profile), 'states' => Gstin::STATES, 'returnTo' => request('return_to')]);
    }

    public function update(Request $request, int $billing_profile)
    {
        $profile = $this->find($billing_profile);
        $data = $request->validate(self::rules($request));
        $data['state'] = Gstin::STATES[$data['state_code']];
        $data['gstin'] = ! empty($data['gstin']) ? strtoupper($data['gstin']) : null;
        if (! empty($data['is_default'])) {
            current_business()->billingProfiles()->update(['is_default' => false]);
        }
        // Issued invoices keep their own snapshot; editing a profile never changes past invoices.
        $profile->update($data);

        return self::back($request, route('billing-profiles.index'))->with('status', 'Billing profile updated.');
    }

    public function destroy(int $billing_profile)
    {
        $this->find($billing_profile)->delete();

        return back()->with('status', 'Billing profile removed.');
    }
}
