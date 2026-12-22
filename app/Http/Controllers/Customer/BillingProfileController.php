<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\BillingProfile;
use App\Models\BusinessAccount;
use App\Support\Gstin;
use App\Support\Location;
use Illuminate\Http\Request;

class BillingProfileController extends Controller
{
    public static function rules(Request $request): array
    {
        // Outside India (21 Dec 2026): typed state, any postal code, no GSTIN; place of supply "96 – Other Country" (IGST).
        if (! Location::isIndia($request->input('country'))) {
            return [
                'is_registered' => 'boolean', 'legal_name' => 'required|string|max:190', 'contact_name' => 'nullable|string|max:120',
                'gstin' => ['nullable', fn ($a, $v, $f) => $v ? $f('A GSTIN is only for businesses in India. Leave it empty for another country.') : null],
                'address' => 'required|string|max:255', 'city' => 'required|string|max:100', 'state' => 'required|string|max:100', 'country' => 'required|string|max:80',
                'pin_code' => ['required', 'regex:/^[A-Za-z0-9 \-]{3,10}$/'], 'email' => 'required|email|max:190', 'mobile' => 'nullable|string|max:20', 'is_default' => 'boolean',
            ];
        }

        return [
            'is_registered' => 'boolean', 'legal_name' => 'required|string|max:190', 'contact_name' => 'nullable|string|max:120',
            'gstin' => ['nullable', 'required_if:is_registered,1', fn ($a, $v, $f) => $v && ! Gstin::isValid($v, $request->state_code) ? $f('GSTIN format/checksum is invalid or does not match the selected state. (Format validation does not confirm active registration.)') : null],
            'address' => 'required|string|max:255', 'city' => 'required|string|max:100', 'state_code' => 'required|in:'.implode(',', array_keys(Gstin::STATES)),
            'pin_code' => ['required', 'regex:/^\d{6}$/'], 'email' => 'required|email|max:190', 'mobile' => 'nullable|string|max:20', 'is_default' => 'boolean',
            'country' => 'nullable|string|max:80',
        ];
    }

    /** Fills state / state code / country after validation: Indian state from the list, or the typed state with code 96. */
    public static function location(array $data): array
    {
        if (! Location::isIndia($data['country'] ?? null)) {
            return ['state_code' => Location::FOREIGN_STATE_CODE, 'country' => Location::country($data['country']), 'gstin' => null, 'is_registered' => false] + $data;
        }

        return ['state' => Gstin::STATES[$data['state_code']], 'country' => 'India'] + $data;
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
        $abroad = ! Location::isIndia($account->country);
        $stateCode = $abroad ? Location::FOREIGN_STATE_CODE : ($state ? array_search(mb_strtolower(trim($state)), array_map('mb_strtolower', Gstin::STATES), true) : false);
        $gstin = ! $abroad && $account->gstin && Gstin::isValid($account->gstin) ? $account->gstin : null;

        return new BillingProfile(array_filter([
            'legal_name' => $business?->name ?: $account->name, 'contact_name' => $owner?->name, 'email' => $owner?->email,
            'mobile' => $owner?->mobile ?: $business?->contact_number, 'address' => $business?->address, 'city' => $account->city ?: $business?->city,
            'state_code' => $stateCode !== false ? (string) $stateCode : ($gstin ? substr($gstin, 0, 2) : null), 'country' => Location::country($account->country),
            'state' => $abroad ? $state : null,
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
        $data = self::location($request->validate(self::rules($request)));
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
        $data = self::location($request->validate(self::rules($request)));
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
