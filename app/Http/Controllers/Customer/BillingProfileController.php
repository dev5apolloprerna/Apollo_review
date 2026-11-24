<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\BillingProfile;
use App\Support\Gstin;
use Illuminate\Http\Request;

class BillingProfileController extends Controller
{
    public static function rules(Request $request): array
    {
        return [
            'is_registered' => 'boolean', 'legal_name' => 'required|string|max:190',
            'gstin' => ['nullable', 'required_if:is_registered,1', fn ($a, $v, $f) => $v && ! Gstin::isValid($v, $request->state_code) ? $f('GSTIN format/checksum is invalid or does not match the selected state. (Format validation does not confirm active registration.)') : null],
            'address' => 'required|string|max:255', 'city' => 'required|string|max:100', 'state_code' => 'required|in:'.implode(',', array_keys(Gstin::STATES)),
            'pin_code' => ['required', 'regex:/^\d{6}$/'], 'email' => 'required|email|max:190', 'mobile' => 'nullable|string|max:20', 'is_default' => 'boolean',
        ];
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
        return view('customer.billing.profile-form', ['profile' => new BillingProfile(['country' => 'India']), 'states' => Gstin::STATES]);
    }

    public function store(Request $request)
    {
        $data = $request->validate(self::rules($request));
        $data['state'] = Gstin::STATES[$data['state_code']];
        $data['gstin'] = $data['gstin'] ? strtoupper($data['gstin']) : null;
        $account = current_business();
        if (! empty($data['is_default']) || ! $account->billingProfiles()->exists()) {
            $account->billingProfiles()->update(['is_default' => false]);
            $data['is_default'] = true;
        }
        $account->billingProfiles()->create($data);

        return redirect($request->input('return_to') ?: route('billing-profiles.index'))->with('status', 'Billing profile saved.');
    }

    public function edit(int $billing_profile)
    {
        return view('customer.billing.profile-form', ['profile' => $this->find($billing_profile), 'states' => Gstin::STATES]);
    }

    public function update(Request $request, int $billing_profile)
    {
        $profile = $this->find($billing_profile);
        $data = $request->validate(self::rules($request));
        $data['state'] = Gstin::STATES[$data['state_code']];
        $data['gstin'] = $data['gstin'] ? strtoupper($data['gstin']) : null;
        if (! empty($data['is_default'])) {
            current_business()->billingProfiles()->update(['is_default' => false]);
        }
        // Issued invoices keep their own snapshot; editing a profile never changes past invoices.
        $profile->update($data);

        return redirect()->route('billing-profiles.index')->with('status', 'Billing profile updated.');
    }

    public function destroy(int $billing_profile)
    {
        $this->find($billing_profile)->delete();

        return back()->with('status', 'Billing profile removed.');
    }
}
