<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\BusinessAccount;
use App\Models\BusinessProfile;
use App\Models\Industry;
use App\Services\Ai\AiException;
use App\Services\Ai\QuestionGenerator;
use App\Services\CampaignService;
use App\Services\Questionnaire\QuestionnaireService;
use App\Services\Questionnaire\TemplateSelector;
use App\Support\BusinessFiles;
use App\Support\Gstin;
use App\Support\SafeRedirect;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class OnboardingController extends Controller
{
    public function __construct(private CampaignService $campaigns, private QuestionnaireService $questionnaires, private TemplateSelector $templates) {}

    private function profile(): ?BusinessProfile
    {
        return current_business()->profiles()->oldest()->first();
    }

    /** First step the account still has to complete (1–5). */
    public static function nextStep(BusinessAccount $account): int
    {
        $profile = $account->profiles()->oldest()->first();
        $campaign = $account->campaigns()->oldest()->first();

        return match (true) {
            ! $profile => 1,
            ! $profile->productsServices()->exists() => 2,
            ! $profile->google_review_url || ! $campaign => 3,
            ! $campaign->active_questionnaire_version_id => 4,
            default => 5,
        };
    }

    public function show(int $step, QuestionGenerator $generator)
    {
        // Still on the reseller's auto-generated password → set own password first.
        if (auth('web')->user()?->must_change_password) {
            return redirect()->route('password.first');
        }
        $account = current_business();
        // Setup already finished → never show the setup wizard again.
        if ($account->onboarded_at || $account->campaigns()->where('status', 'active')->exists()) {
            $account->onboarded_at ?? $account->forceFill(['onboarded_at' => now()])->save();

            return redirect()->route('dashboard');
        }
        // Do not let people skip ahead past an unfinished step.
        if ($step > ($next = self::nextStep($account))) {
            return redirect()->route('onboarding.show', $next);
        }
        $profile = $this->profile();
        if ($step > 1 && ! $profile) {
            return redirect()->route('onboarding.show', 1);
        }
        $campaign = $account->campaigns()->oldest()->first();
        if ($campaign && $step === 4) {
            $this->questionnaires->applyDefaultTemplate($campaign);
        }
        $draft = $campaign?->draftVersion();

        return view('customer.onboarding', [
            'step' => min(max($step, 1), 5), 'account' => $account, 'profile' => $profile, 'campaign' => $campaign, 'draft' => $draft?->load('questions', 'template.industry'),
            'industries' => Industry::where('is_active', true)->orderBy('sort_order')->get(),
            'templates' => $profile ? $this->templates->candidates($profile) : collect(),
            'suggested' => $profile ? $this->templates->defaultFor($profile) : null,
            'aiReady' => $generator->available(),
            'states' => Gstin::STATES, 'languages' => config('apollo.supported_languages'),
        ]);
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
        $profile = $this->profile();
        if ($step > 1 && ! $profile) {
            return redirect()->route('onboarding.show', 1);
        }

        switch ($step) {
            case 1:
                $data = $request->validate([
                    'name' => 'required|string|max:160', 'industry_id' => 'nullable|exists:industries,id', 'custom_industry' => 'nullable|required_without:industry_id|string|max:100',
                    'category' => 'nullable|string|max:100', 'description' => 'nullable|string|max:1000', 'logo' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:2048',
                    'address' => 'nullable|string|max:255', 'city' => 'required|string|max:100', 'state' => 'required|string|max:100', 'country' => 'required|string|max:80',
                    'website' => 'nullable|url|max:190', 'contact_number' => 'nullable|string|max:20', 'preferred_language' => 'required|in:'.implode(',', array_keys(config('apollo.supported_languages'))),
                ]);
                unset($data['logo']);
                $profile = $profile ? tap($profile)->update($data) : $account->profiles()->create($data);
                BusinessFiles::storeLogoFromRequest($profile, $request); // <public_html>/<business-slug>/logo/
                if ($profile->wasRecentlyCreated && $profile->industry) {
                    foreach (array_merge((array) $profile->industry->default_services, (array) $profile->industry->default_products) as $i => $name) {
                        $profile->productsServices()->create(['name' => $name, 'type' => in_array($name, (array) $profile->industry->default_products, true) ? 'product' : 'service', 'sort_order' => $i]);
                    }
                }
                // Going back and changing the industry / category switches an untouched default template too.
                $this->questionnaires->refreshDefaultTemplates($profile);
                break;

            case 2:
                $data = $request->validate(['items' => 'array|max:50', 'items.*.name' => 'required|string|max:120', 'items.*.type' => 'required|in:product,service', 'items.*.id' => 'nullable|integer']);
                $rows = array_values($data['items'] ?? []);
                // Validate before touching the database so an empty submit never wipes existing items.
                if (! $rows) {
                    throw ValidationException::withMessages(['items' => 'Add at least one product or service.']);
                }
                $keep = [];
                foreach ($rows as $i => $row) {
                    $attributes = ['name' => $row['name'], 'type' => $row['type'], 'sort_order' => $i];
                    // Only reuse an id that belongs to THIS profile; never mass-assign the primary key.
                    $item = ! empty($row['id']) ? $profile->productsServices()->whereKey($row['id'])->first() : null;
                    if ($item) {
                        $item->update($attributes);
                    } else {
                        $item = $profile->productsServices()->create($attributes);
                    }
                    $keep[] = $item->id;
                }
                $profile->productsServices()->whereNotIn('id', $keep)->delete();
                $this->questionnaires->refreshDefaultTemplates($profile);
                break;

            case 3:
                $data = $request->validate(['google_review_url' => ['required', 'string', 'max:500', fn ($a, $v, $f) => SafeRedirect::isAllowedGoogleReviewUrl($v) ? null : $f('Enter your https Google review link (g.page, search.google.com or maps.app.goo.gl).')]]);
                $profile->update($data);
                if (! $account->campaigns()->exists()) {
                    $this->campaigns->create($account, $profile, ['name' => $profile->name.' — Main QR']);
                }
                break;

            case 4:
                $campaign = $account->campaigns()->oldest()->firstOrFail();
                $draft = $campaign->draftVersion();
                if ($request->input('action') === 'ai') {
                    try {
                        $this->questionnaires->replaceDraftQuestions($draft, $generator->generate($profile, null, null, $draft->template), 'ai');
                    } catch (AiException $e) {
                        return back()->withErrors(['ai' => $e->getMessage().' You can use a template or add questions manually.']);
                    }

                    return back()->with('status', 'Questions generated. Review and edit them below.');
                }
                if ($request->input('action') === 'template') {
                    $request->validate(['template_id' => 'required|integer']);
                    $template = $this->templates->findForProfile($profile, $request->integer('template_id'));
                    $this->questionnaires->applyTemplate($draft, $template);

                    return back()->with('status', "Template “{$template->name}” applied.");
                }
                $this->questionnaires->publish($draft);
                break;

            case 5:
                $campaign = $account->campaigns()->oldest()->firstOrFail();
                $result = $this->campaigns->activate($campaign);
                $account->update(['onboarded_at' => $account->onboarded_at ?? now()]);
                $msg = match ($result) {
                    'trial_started' => 'Your QR campaign is live and your free trial has started!',
                    'active', 'complimentary' => 'Your QR campaign is live!',
                    default => 'Your QR is ready. Choose a plan to enable AI review drafting.',
                };

                return redirect()->route('dashboard')->with('status', $msg);
        }

        return redirect()->route('onboarding.show', $step + 1);
    }
}
