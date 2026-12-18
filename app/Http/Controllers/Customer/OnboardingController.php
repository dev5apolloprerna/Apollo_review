<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\BusinessAccount;
use App\Models\BusinessProfile;
use App\Models\Industry;
use App\Models\Question;
use App\Models\ReviewCampaign;
use App\Services\Ai\AiException;
use App\Services\Ai\QuestionGenerator;
use App\Services\CampaignService;
use App\Services\Questionnaire\QuestionnaireService;
use App\Services\Questionnaire\TemplateSelector;
use App\Services\Subscription\EntitlementService;
use App\Support\BusinessFiles;
use App\Support\Gstin;
use App\Support\RatingFlow;
use App\Support\SafeRedirect;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Step-by-step business setup with a side menu. The SAME wizard is used for:
 *   - the first business, right after sign-up / email verification   (/onboarding/{step})
 *   - every additional business the customer adds later            (/business-setup/new, /business-setup/{profile}/{step})
 *
 * Steps (shown to the user as 1–5; step 2 is part of step 1 since 18 Dec 2026, its URL opens step 1):
 *   1. Business information + products & services (pre-filled from the sign-up details: business name, mobile …)
 *   2. (merged into step 1)
 *   3. Google review link        (creates the business's QR campaign)
 *   4. Choose questions          (template / AI / write my own → all go to step 5)
 *   5. Manage questions          (add, edit, delete, re-order; "Save & continue" publishes them)
 *   6. Preview & activate
 */
class OnboardingController extends Controller
{
    public const STEPS = [
        1 => ['Business information', 'Name, category, contact, products & services'],
        3 => ['Google review link', 'Where happy customers post reviews'],
        4 => ['Choose questions', 'Template, AI or your own'],
        5 => ['Manage questions', 'Add, edit or delete questions'],
        6 => ['Preview & activate', 'See it and switch your QR on'],
    ];

    public function __construct(private CampaignService $campaigns, private QuestionnaireService $questionnaires, private TemplateSelector $templates) {}

    /* ================================================================== progress */

    /** First step the account still has to complete for its first business (1–6). Used by EnsureOnboarded. */
    public static function nextStep(BusinessAccount $account): int
    {
        return self::profileNextStep($account->profiles()->oldest()->first());
    }

    /** The number the user sees for a step (1–5): step 2 no longer exists on its own. */
    public static function displayNumber(int $step): int
    {
        return (int) array_search($step, array_keys(self::STEPS), true) + 1;
    }

    /** First step this business profile still has to complete (1, 3–6). Products & services are part of step 1. */
    public static function profileNextStep(?BusinessProfile $profile): int
    {
        $campaign = $profile?->campaigns()->oldest()->first();

        return match (true) {
            ! $profile => 1,
            ! $profile->productsServices()->where('is_active', true)->exists() => 1,
            ! $profile->google_review_url || ! $campaign => 3,
            ! $campaign->active_questionnaire_version_id => 4,
            default => 6,
        };
    }

    /** Furthest step that may be opened: steps 4 and 5 can be visited freely once step 3 is done. */
    private static function maxStep(?BusinessProfile $profile): int
    {
        $next = self::profileNextStep($profile);

        return $next === 4 ? 5 : $next;
    }

    /* ================================================================== first business (onboarding) */

    public function show(int $step, QuestionGenerator $generator)
    {
        // Still on the reseller's auto-generated password → set own password first.
        if (auth('web')->user()?->must_change_password) {
            return redirect()->route('password.first');
        }
        $account = current_business();
        // Setup already finished → never show the first-time wizard again (new businesses use /business-setup).
        if ($account->onboarded_at || $account->campaigns()->where('status', 'active')->exists()) {
            $account->onboarded_at ?? $account->forceFill(['onboarded_at' => now()])->save();

            return redirect()->route('dashboard');
        }
        $profile = $account->profiles()->oldest()->first();
        if ($step === 2) {
            return redirect()->route('onboarding.show', 1); // products & services are part of step 1
        }
        if ($step > ($max = self::maxStep($profile))) {
            return redirect()->route('onboarding.show', self::profileNextStep($profile));
        }

        return $this->render('onboarding', $account, $profile, $step, $generator);
    }

    public function store(Request $request, int $step, QuestionGenerator $generator)
    {
        if ($request->user('web')?->must_change_password) {
            return redirect()->route('password.first');
        }
        $account = current_business();
        if ($account->onboarded_at) {
            return redirect()->route('dashboard');
        }

        return $this->handle('onboarding', $request, $account, $account->profiles()->oldest()->first(), $step, $generator);
    }

    /* ================================================================== additional businesses */

    /** "+ Add another business" → step 1 of the same wizard. */
    public function create(EntitlementService $e, QuestionGenerator $generator)
    {
        $account = current_business();
        if ($account->profiles()->count() >= $e->profileAllowance($account)) {
            return redirect()->route('profiles.index')->withErrors(['profile' => 'You can have up to '.$e->profileAllowance($account).' business profiles. Contact support if you need more.']);
        }

        return $this->render('business', $account, null, 1, $generator);
    }

    public function storeNew(Request $request, EntitlementService $e, QuestionGenerator $generator)
    {
        $account = current_business();
        if ($account->profiles()->count() >= $e->profileAllowance($account)) {
            throw ValidationException::withMessages(['name' => 'You can have up to '.$e->profileAllowance($account).' business profiles. Contact support if you need more.']);
        }

        return $this->handle('business', $request, $account, null, 1, $generator);
    }

    public function showBusiness(BusinessProfile $profile, int $step, QuestionGenerator $generator)
    {
        $this->own($profile);
        if ($step === 2) {
            return redirect()->route('business.setup.show', [$profile, 1]); // products & services are part of step 1
        }
        if ($step > self::maxStep($profile)) {
            return redirect()->route('business.setup.show', [$profile, self::profileNextStep($profile)]);
        }

        return $this->render('business', current_business(), $profile, $step, $generator);
    }

    public function storeBusiness(Request $request, BusinessProfile $profile, int $step, QuestionGenerator $generator)
    {
        $this->own($profile);

        return $this->handle('business', $request, current_business(), $profile, $step, $generator);
    }

    /* ================================================================== shared */

    private function stepUrl(string $mode, ?BusinessProfile $profile, int $step): string
    {
        if ($mode === 'onboarding') {
            return route('onboarding.show', $step);
        }

        return $profile ? route('business.setup.show', [$profile, $step]) : route('business.setup.create');
    }

    private function storeUrl(string $mode, ?BusinessProfile $profile, int $step): string
    {
        if ($mode === 'onboarding') {
            return route('onboarding.store', $step);
        }

        return $profile ? route('business.setup.store', [$profile, $step]) : route('business.setup.store-new');
    }

    private function render(string $mode, BusinessAccount $account, ?BusinessProfile $profile, int $step, QuestionGenerator $generator)
    {
        $step = min(max($step, 1), 6);
        $campaign = $profile?->campaigns()->oldest()->first();
        if ($campaign && $step === 4) {
            $this->questionnaires->applyDefaultTemplate($campaign);
        }
        $draft = $campaign && in_array($step, [4, 5], true) ? $campaign->draftVersion()->load('questions', 'template.industry') : null;
        $questions = $draft ? $draft->questions->sortBy('sort_order')->values() : collect();

        return view('customer.onboarding', [
            'mode' => $mode, 'step' => $step, 'steps' => self::STEPS, 'displayNumber' => fn (int $n) => self::displayNumber($n), 'maxStep' => self::maxStep($profile), 'nextStep' => self::profileNextStep($profile),
            'stepUrl' => fn (int $n) => $this->stepUrl($mode, $profile, $n),
            'storeUrl' => fn (int $n) => $this->storeUrl($mode, $profile, $n),
            'account' => $account, 'profile' => $profile, 'campaign' => $campaign, 'draft' => $draft, 'questions' => $questions,
            'coverage' => QuestionnaireService::coverage($questions),
            'prefill' => $this->prefill($mode, $account, $profile),
            'industries' => Industry::where('is_active', true)->orderBy('sort_order')->get(),
            'templates' => $profile ? $this->templates->candidates($profile) : collect(),
            'suggested' => $profile ? $this->templates->defaultFor($profile) : null,
            'aiReady' => $generator->available(),
            'states' => Gstin::STATES, 'languages' => config('apollo.supported_languages'),
            'newQuestion' => new Question(['type' => 'multi_select', 'is_required' => false, 'is_active' => true, 'allow_other' => true, 'show_for' => []]),
        ]);
    }

    /**
     * Values for an empty "Business information" form, so nothing typed at sign-up has to be typed again:
     *   - first business: business name, owner's mobile and email from the sign-up / reseller form;
     *   - another business: location, language, website and contact number copied from the first business.
     */
    private function prefill(string $mode, BusinessAccount $account, ?BusinessProfile $profile): array
    {
        $owner = $account->owner ?? auth('web')->user();
        $base = ['name' => null, 'owner_name' => $owner?->name, 'contact_number' => $owner?->mobile, 'email' => $owner?->email, 'state' => 'Gujarat', 'country' => 'India', 'preferred_language' => 'en',
            'city' => null, 'website' => null, 'address' => null, 'industry_id' => null];
        if ($mode === 'onboarding') {
            return array_merge($base, ['name' => $account->name]);
        }
        if (! $profile && ($first = $account->profiles()->oldest()->first())) {
            return array_merge($base, array_filter($first->only(['city', 'state', 'country', 'preferred_language', 'website', 'contact_number', 'industry_id'])));
        }

        return $base;
    }

    private function handle(string $mode, Request $request, BusinessAccount $account, ?BusinessProfile $profile, int $step, QuestionGenerator $generator)
    {
        if ($step > 1 && ! $profile) {
            return redirect()->to($this->stepUrl($mode, null, 1));
        }
        $next = fn (BusinessProfile $p, int $n, ?string $msg = null) => redirect()->to($this->stepUrl($mode, $p, $n))->with('status', $msg);
        if ($step === 1 && $request->has('items')) {
            // Products & services are on the same form: at least one, checked before anything is saved.
            $request->validate(['items' => 'required|array|min:1|max:50', 'items.*.name' => 'required|string|max:120', 'items.*.type' => 'required|in:product,service', 'items.*.id' => 'nullable|integer'],
                ['items.required' => 'Add at least one product or service.', 'items.min' => 'Add at least one product or service.']);
        }

        switch ($step) {
            case 1:
                $data = $request->validate([
                    'name' => 'required|string|max:160', 'owner_name' => 'nullable|string|max:120', 'industry_id' => 'nullable|exists:industries,id', 'custom_industry' => 'nullable|required_without:industry_id|string|max:100',
                    // Description, City, State, Country, PIN code and Website are not on this form; values already saved stay untouched.
                    'category' => 'nullable|string|max:100', 'logo' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:2048',
                    'contact_number' => 'nullable|string|max:20',
                ]);
                // Address is not asked any more (saved values are kept); review pages are English-only for now.
                $data['preferred_language'] = 'en';
                unset($data['logo']);
                $ownerName = \App\Support\OwnerName::pull($data);
                $created = ! $profile;
                // A new business gets the City, State and Country given on the signup page.
                $profile = $profile ? tap($profile)->update($data) : $account->profiles()->create($data + $account->locationDefaults());
                \App\Support\OwnerName::save($profile, $ownerName);
                BusinessFiles::storeLogoFromRequest($profile, $request); // <public_html>/<business-slug>/logo/
                if ($request->has('items')) {
                    $this->saveItems($profile, (array) $request->input('items'));
                } elseif ($created && $profile->industry) {
                    foreach (array_merge((array) $profile->industry->default_services, (array) $profile->industry->default_products) as $i => $name) {
                        $profile->productsServices()->create(['name' => $name, 'type' => in_array($name, (array) $profile->industry->default_products, true) ? 'product' : 'service', 'sort_order' => $i]);
                    }
                }
                // Going back and changing the industry / category switches an untouched default template too.
                $this->questionnaires->refreshDefaultTemplates($profile);

                if (! $profile->productsServices()->where('is_active', true)->exists()) {
                    return $next($profile, 1, 'Business information saved. Add at least one product or service.');
                }

                return $next($profile, 3, $created ? 'Business information and services saved. Next: your Google review link.' : 'Business information saved.');

            case 2:
                // Older links / forms: products & services only (now part of step 1).
                $data = $request->validate(['items' => 'array|max:50', 'items.*.name' => 'required|string|max:120', 'items.*.type' => 'required|in:product,service', 'items.*.id' => 'nullable|integer']);
                if (! $this->saveItems($profile, $data['items'] ?? [])) {
                    throw ValidationException::withMessages(['items' => 'Add at least one product or service.']);
                }

                return $next($profile, 3);

            case 3:
                $data = $request->validate(['google_review_url' => ['required', 'string', 'max:500', fn ($a, $v, $f) => SafeRedirect::isAllowedGoogleReviewUrl($v) ? null : $f('Enter your https Google review link (g.page, search.google.com or maps.app.goo.gl).')]]);
                $profile->update($data);
                if (! $profile->campaigns()->exists()) {
                    // Every business gets its own QR (and its category's default questions).
                    $this->campaigns->create($account, $profile, ['name' => $profile->name.' — Main QR']);
                }

                return $next($profile, 4);

            case 4:
                $campaign = $this->campaign($account, $profile);
                $draft = $campaign->draftVersion();
                switch ($request->input('action')) {
                    case 'ai':
                        try {
                            $this->questionnaires->replaceDraftQuestions($draft, $generator->generate($profile, null, null, $draft->template), 'ai');
                        } catch (AiException $e) {
                            return back()->withErrors(['ai' => $e->getMessage().' You can use a template or add questions manually.']);
                        }

                        return $next($profile, 5, 'AI created questions for '.$profile->name.'. Edit or delete them below, or add your own.');

                    case 'template':
                        $request->validate(['template_id' => 'required|integer']);
                        $template = $this->templates->findForProfile($profile, $request->integer('template_id'));
                        $this->questionnaires->applyTemplate($draft, $template);

                        return $next($profile, 5, "Template “{$template->name}” applied. These are template generated questions — edit, delete or add questions below.");

                    case 'manual':
                        // Writing their own: start with the overall star rating, which decides the follow-up questions.
                        if (! RatingFlow::driver($draft->questions()->get())) {
                            $this->questionnaires->saveQuestion($draft, ['title' => QuestionnaireService::RATING_QUESTION, 'type' => 'star_rating', 'scale' => 5, 'is_required' => true]);
                            $draft->questions()->where('title', QuestionnaireService::RATING_QUESTION)->update(['sort_order' => 0]);
                        }

                        return $next($profile, 5, 'Add your own questions and answer options below.');
                }

                return $next($profile, 5);

            case 5:
                $campaign = $this->campaign($account, $profile);
                $this->questionnaires->publish($campaign->draftVersion());

                return $next($profile, 6, 'Questions saved.');

            case 6:
                $campaign = $this->campaign($account, $profile);
                $result = $this->campaigns->activate($campaign);
                if ($mode === 'onboarding') {
                    $account->update(['onboarded_at' => $account->onboarded_at ?? now()]);
                }
                $msg = match ($result) {
                    'trial_started' => 'Your QR campaign is live and your free trial has started!',
                    'active', 'complimentary' => "{$profile->name}: your QR campaign is live!",
                    default => "{$profile->name} is set up. Choose a plan for its QR to enable AI review drafting.",
                };

                return redirect()->route($mode === 'onboarding' ? 'dashboard' : 'profiles.index')->with('status', $msg);
        }
        abort(404);
    }

    /** Save the products & services list in the order given. Returns the ids kept (empty = nothing saved). */
    private function saveItems(BusinessProfile $profile, array $rows): array
    {
        $keep = [];
        foreach (array_values($rows) as $i => $row) {
            if (trim((string) ($row['name'] ?? '')) === '') {
                continue;
            }
            $attrs = ['name' => trim($row['name']), 'type' => ($row['type'] ?? 'service') === 'product' ? 'product' : 'service', 'sort_order' => $i, 'is_active' => true];
            $item = ! empty($row['id']) ? $profile->productsServices()->find($row['id']) : null;
            $item ? $item->update($attrs) : $item = $profile->productsServices()->create($attrs);
            $keep[] = $item->id;
        }
        if (! $keep) {
            return [];
        }
        $profile->productsServices()->whereNotIn('id', $keep)->get()->each(
            // Items used in past feedback are hidden instead of deleted so history stays intact.
            fn ($item) => \App\Models\FeedbackSession::where('business_products_service_id', $item->id)->exists() ? $item->update(['is_active' => false]) : $item->delete()
        );
        $profile->campaigns->each(fn ($c) => $c->productsServices()->sync($keep));
        $this->questionnaires->refreshDefaultTemplates($profile);

        return $keep;
    }

    private function campaign(BusinessAccount $account, BusinessProfile $profile): ReviewCampaign
    {
        return $profile->campaigns()->oldest()->first() ?? $this->campaigns->create($account, $profile, ['name' => $profile->name.' — Main QR']);
    }
}
