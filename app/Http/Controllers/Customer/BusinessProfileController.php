<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\BusinessProfile;
use App\Models\Industry;
use App\Models\ProductService;
use App\Services\Subscription\EntitlementService;
use App\Support\SafeRedirect;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class BusinessProfileController extends Controller
{
    private function rules(): array
    {
        return [
            'name' => 'required|string|max:160', 'industry_id' => 'nullable|exists:industries,id', 'custom_industry' => 'nullable|string|max:100',
            'category' => 'nullable|string|max:100', 'description' => 'nullable|string|max:1000', 'logo' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:2048',
            'address' => 'nullable|string|max:255', 'city' => 'nullable|string|max:100', 'state' => 'nullable|string|max:100', 'country' => 'nullable|string|max:80',
            'website' => 'nullable|url|max:190', 'contact_number' => 'nullable|string|max:20',
            'preferred_language' => 'required|in:'.implode(',', array_keys(config('apollo.supported_languages'))),
            'google_review_url' => ['nullable', 'string', fn ($a, $v, $f) => $v && ! SafeRedirect::isAllowedGoogleReviewUrl($v) ? $f('Enter a valid https Google review link.') : null],
            'is_active' => 'boolean',
        ];
    }

    public function index()
    {
        return view('customer.profiles.index', ['profiles' => current_business()->profiles()->withCount('campaigns', 'productsServices')->get()]);
    }

    public function create(EntitlementService $e)
    {
        $account = current_business();
        if ($account->profiles()->count() >= $e->profileAllowance($account)) {
            return redirect()->route('profiles.index')->withErrors(['profile' => 'Your current plan allows '.$e->profileAllowance($account).' business profile(s).']);
        }

        return view('customer.profiles.form', ['profile' => new BusinessProfile(['preferred_language' => 'en', 'country' => 'India']), 'industries' => Industry::where('is_active', true)->get()]);
    }

    public function store(Request $request, EntitlementService $e)
    {
        $account = current_business();
        if ($account->profiles()->count() >= $e->profileAllowance($account)) {
            throw ValidationException::withMessages(['name' => 'Business profile limit reached for your plan.']);
        }
        $data = $request->validate($this->rules());
        if ($request->hasFile('logo')) {
            $data['logo_path'] = $request->file('logo')->store('logos', 'public');
        }
        unset($data['logo']);
        $profile = $account->profiles()->create($data);

        return redirect()->route('profiles.edit', $profile)->with('status', 'Business profile created. Add products and services below.');
    }

    public function edit(BusinessProfile $profile)
    {
        $this->own($profile);

        return view('customer.profiles.form', ['profile' => $profile->load('productsServices'), 'industries' => Industry::where('is_active', true)->get()]);
    }

    public function update(Request $request, BusinessProfile $profile)
    {
        $this->own($profile);
        $data = $request->validate($this->rules());
        if ($request->hasFile('logo')) {
            $data['logo_path'] = $request->file('logo')->store('logos', 'public');
        }
        unset($data['logo']);
        $profile->update($data);

        return back()->with('status', 'Saved. Printed QR codes keep working — the new Google link applies immediately.');
    }

    public function storeItem(Request $request, BusinessProfile $profile)
    {
        $this->own($profile);
        $data = $request->validate(['name' => 'required|string|max:120', 'type' => 'required|in:product,service', 'description' => 'nullable|string|max:500']);
        $item = $profile->productsServices()->create($data + ['sort_order' => (int) $profile->productsServices()->max('sort_order') + 1]);
        $profile->campaigns->each(fn ($c) => $c->productsServices()->syncWithoutDetaching([$item->id]));

        return back()->with('status', 'Added.');
    }

    public function updateItem(Request $request, BusinessProfile $profile, ProductService $item)
    {
        $this->own($profile);
        abort_unless($item->business_profile_id === $profile->id, 404);
        $item->update($request->validate(['name' => 'required|string|max:120', 'type' => 'required|in:product,service', 'description' => 'nullable|string|max:500', 'is_active' => 'boolean']));

        return back()->with('status', 'Updated.');
    }

    public function destroyItem(BusinessProfile $profile, ProductService $item)
    {
        $this->own($profile);
        abort_unless($item->business_profile_id === $profile->id, 404);
        // Historical feedback keeps its reference (nullOnDelete); deactivate instead if it has feedback.
        \App\Models\FeedbackSession::where('business_products_service_id', $item->id)->exists() ? $item->update(['is_active' => false]) : $item->delete();

        return back()->with('status', 'Removed.');
    }

    public function reorderItems(Request $request, BusinessProfile $profile)
    {
        $this->own($profile);
        foreach (array_values($request->validate(['ids' => 'required|array', 'ids.*' => 'integer'])['ids']) as $i => $id) {
            $profile->productsServices()->whereKey($id)->update(['sort_order' => $i]);
        }

        return back();
    }
}
