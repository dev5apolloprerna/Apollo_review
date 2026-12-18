<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\BusinessProfile;
use App\Models\Industry;
use App\Models\ProductService;
use App\Services\BusinessDeletionService;
use App\Services\CampaignService;
use App\Services\Questionnaire\QuestionnaireService;
use App\Services\Subscription\CustomerPlanVisibility;
use App\Services\Subscription\EntitlementService;
use App\Services\Whatsapp\ReviewRequestService;
use App\Services\Whatsapp\WhatsappCredits;
use App\Support\BusinessFiles;
use App\Support\SafeRedirect;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class BusinessProfileController extends Controller
{
    private function rules(?BusinessProfile $profile = null): array
    {
        return [
            'slug' => ['nullable', 'string', 'max:100', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', \Illuminate\Validation\Rule::unique('business_profiles', 'slug')->ignore($profile?->id),
                fn ($a, $v, $f) => $v && BusinessProfile::isReserved($v) ? $f('This name is used by the app. Please choose another.') : null],
            'name' => 'required|string|max:160', 'owner_name' => 'nullable|string|max:120', 'industry_id' => 'nullable|exists:industries,id', 'custom_industry' => 'nullable|string|max:100',
            // Description, City, State, Country, PIN code and Website are not on the form; values already saved stay untouched.
            'category' => 'nullable|string|max:100', 'logo' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:2048',
            // Address is not on the form any more (saved values are kept). Preferred language: English only for now (see store/update).
            'contact_number' => 'nullable|string|max:20',
            'google_review_url' => ['nullable', 'string', fn ($a, $v, $f) => $v && ! SafeRedirect::isAllowedGoogleReviewUrl($v) ? $f('Enter a valid https Google review link.') : null],
            'is_active' => 'boolean',
        ];
    }

    /** Each profile is listed with its own QR campaign(s) and the subscription of each — profiles are paid for separately. */
    public function index(EntitlementService $e, ReviewRequestService $requests, CustomerPlanVisibility $plans, WhatsappCredits $credits)
    {
        $profiles = current_business()->profiles()->withCount('productsServices')->with(['campaigns' => fn ($q) => $q->withCount('feedbackSessions')])->oldest()->get();
        $profiles->each(fn ($p) => $p->campaigns->each(fn ($c) => $plans->apply($c)));

        // "Share review link" popup: which link types work for each profile.
        $share = $profiles->mapWithKeys(fn ($p) => [$p->id => ['campaign' => $c = $requests->campaignFor($p), 'google' => ReviewRequestService::googleUrl($p, $c) !== null]]);

        return view('customer.profiles.index', ['share' => $share, 'credits' => $credits->customerSummary(current_business()->id), 'profiles' => $profiles, 'max' => $e->profileAllowance(current_business())]);
    }

    /** New businesses are set up with the same step-by-step wizard as the first business. */
    public function create()
    {
        return redirect()->route('business.setup.create');
    }

    public function store(Request $request, EntitlementService $e, CampaignService $campaigns)
    {
        $account = current_business();
        if ($account->profiles()->count() >= $e->profileAllowance($account)) {
            throw ValidationException::withMessages(['name' => 'You can have up to '.$e->profileAllowance($account).' business profiles. Contact support if you need more.']);
        }
        $data = $request->validate($this->rules()) + ['preferred_language' => 'en'];
        unset($data['logo']);
        $ownerName = \App\Support\OwnerName::pull($data);
        // City, State and Country are not on the form: they come from the signup page (or the first business).
        $profile = $account->profiles()->create($data + $account->locationDefaults());
        \App\Support\OwnerName::save($profile, $ownerName);
        // Logo goes to the web root: <public_html>/<business-slug>/logo/
        BusinessFiles::storeLogoFromRequest($profile, $request);
        // Every profile gets its own QR campaign, which carries its own subscription (and its category's default template).
        $campaign = $campaigns->create($account, $profile, ['name' => $profile->name.' — Main QR']);
        $draft = $campaign->draftVersion();
        $template = $draft->isAutoTemplate() ? $draft->template : null;

        return redirect()->route('profiles.edit', $profile)->with('status', 'Business profile created with its own QR.'
            .($template ? " The default “{$template->name}” questions for this category were added automatically." : '')
            .' Next: add products & services below, check its questions, then choose a plan for it under Business Profiles.');
    }

    public function edit(BusinessProfile $profile)
    {
        $this->own($profile);

        return view('customer.profiles.form', ['profile' => $profile->load('productsServices'), 'industries' => Industry::where('is_active', true)->get()]);
    }

    public function update(Request $request, BusinessProfile $profile, QuestionnaireService $questionnaires)
    {
        $this->own($profile);
        $data = $request->validate($this->rules($profile)) + ['preferred_language' => 'en'];
        $data['slug'] = ($data['slug'] ?? null) ?: $profile->ensureSlug();
        unset($data['logo']);
        $ownerName = \App\Support\OwnerName::pull($data);
        \App\Support\OwnerName::save($profile, $ownerName);
        $profile->update($data); // a changed slug also moves the business folder (see BusinessProfile::booted)
        BusinessFiles::storeLogoFromRequest($profile, $request);
        if ($profile->wasChanged(['industry_id', 'category', 'custom_industry', 'preferred_language'])) {
            $questionnaires->refreshDefaultTemplates($profile);
        }

        return back()->with('status', 'Saved. Printed QR codes keep working — the new Google link applies immediately.');
    }

    /**
     * Delete a business profile PERMANENTLY with all of its data (QR campaigns, questions, products & services,
     * ratings, reviews, feedback answers, logo). The owner must type the business name to confirm.
     * Invoices and payments are kept (tax records).
     */
    public function destroy(Request $request, BusinessProfile $profile, BusinessDeletionService $service)
    {
        $this->own($profile);
        $request->validate(['confirm_name' => ['required', 'string', function ($a, $v, $fail) use ($profile) {
            if (mb_strtolower(trim($v)) !== mb_strtolower(trim($profile->name))) {
                $fail('Type the business name exactly to confirm.');
            }
        }]]);
        $name = $profile->name;
        $service->deleteProfile($profile, 'Deleted by customer');

        return redirect()->route('profiles.index')->with('status', "“{$name}” and all of its QR codes, questions, ratings and reviews were deleted permanently.");
    }

    public function storeItem(Request $request, BusinessProfile $profile, QuestionnaireService $questionnaires)
    {
        $this->own($profile);
        $data = $request->validate(['name' => 'required|string|max:120', 'type' => 'required|in:product,service', 'description' => 'nullable|string|max:500']);
        $item = $profile->productsServices()->create($data + ['sort_order' => (int) $profile->productsServices()->max('sort_order') + 1]);
        $profile->campaigns->each(fn ($c) => $c->productsServices()->syncWithoutDetaching([$item->id]));
        $questionnaires->refreshDefaultTemplates($profile);

        return back()->with('status', 'Added.');
    }

    public function updateItem(Request $request, BusinessProfile $profile, ProductService $item, QuestionnaireService $questionnaires)
    {
        $this->own($profile);
        abort_unless($item->business_profile_id === $profile->id, 404);
        $item->update($request->validate(['name' => 'required|string|max:120', 'type' => 'required|in:product,service', 'description' => 'nullable|string|max:500', 'is_active' => 'boolean']));
        $questionnaires->refreshDefaultTemplates($profile);

        return back()->with('status', 'Updated.');
    }

    public function destroyItem(BusinessProfile $profile, ProductService $item, QuestionnaireService $questionnaires)
    {
        $this->own($profile);
        abort_unless($item->business_profile_id === $profile->id, 404);
        // Historical feedback keeps its reference (nullOnDelete); deactivate instead if it has feedback.
        \App\Models\FeedbackSession::where('business_products_service_id', $item->id)->exists() ? $item->update(['is_active' => false]) : $item->delete();
        $questionnaires->refreshDefaultTemplates($profile);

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
