<?php

namespace App\Http\Controllers\Reseller;

use App\Http\Controllers\Controller;
use App\Models\BusinessAccount;
use App\Models\BusinessProfile;
use App\Models\FeedbackSession;
use App\Models\Industry;
use App\Models\Question;
use App\Models\ReviewCampaign;
use App\Services\Ai\AiException;
use App\Services\Ai\QuestionGenerator;
use App\Services\CampaignService;
use App\Services\Qr\QrCodeService;
use App\Services\Questionnaire\QuestionnaireService;
use App\Services\Questionnaire\TemplateSelector;
use App\Services\Subscription\EntitlementService;
use App\Support\BusinessFiles;
use App\Support\SafeRedirect;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Reseller builds the customer's complete setup on one page:
 *   1. Business profile (name, industry, city, language, Google review link)
 *   2. Services / products (shown to end customers on step 2 of the review page)
 *   3. Rating-based questions + answer options (default template / AI generate / template / recommended / manual), then Publish
 *   4. Pay (reseller pays online) → the QR code is generated and downloadable (PNG / A4 poster / 4×6 print)
 *   5. Reviews & answers collected by the customer's QR
 * Only for the reseller's own customers, and only while the customer allows partner access.
 */
class CustomerSetupController extends Controller
{
    public function __construct(
        private CampaignService $campaigns,
        private QuestionnaireService $questionnaires,
        private EntitlementService $entitlements,
        private TemplateSelector $templates,
    ) {}

    /* ------------------------------------------------------------------ helpers */

    private function account(int $id): BusinessAccount
    {
        abort_unless(current_reseller()->ownsCustomer($id), 404);
        $acc = BusinessAccount::findOrFail($id);
        if (! $acc->reseller_access_allowed) {
            abort(403, 'This customer has turned off partner access to their setup.');
        }

        return $acc;
    }

    private function profile(BusinessAccount $acc, int $profileId): BusinessProfile
    {
        return $acc->profiles()->findOrFail($profileId);
    }

    /** Every business profile has one main QR campaign (created on demand). */
    private function campaign(BusinessAccount $acc, BusinessProfile $p): ReviewCampaign
    {
        return $p->campaigns()->oldest()->first() ?? $this->campaigns->create($acc, $p, ['name' => $p->name.' — Main QR']);
    }

    private function question(ReviewCampaign $campaign, int $id): Question
    {
        $draft = $campaign->draftVersion();
        $q = Question::findOrFail($id);
        abort_unless($q->questionnaire_version_id === $draft->id, 404);

        return $q;
    }

    private function back(BusinessAccount $acc, BusinessProfile $p, string $step, string $msg)
    {
        return redirect()->route('reseller.customers.setup', [$acc->id, 'profile' => $p->id, 'step' => $step])->with('status', $msg);
    }

    /** Same validation as the business owner's question editor. */
    private function questionPayload(Request $request): array
    {
        $types = implode(',', config('apollo.question_types'));
        $data = $request->validate([
            'title' => 'required|string|max:300', 'type' => "required|in:{$types}",
            'options_text' => 'nullable|string|max:2000', 'placeholder' => 'nullable|string|max:120', 'help_text' => 'nullable|string|max:200',
            'is_required' => 'boolean', 'allow_other' => 'boolean', 'allow_neutral' => 'boolean', 'is_active' => 'boolean',
            'min_select' => 'nullable|integer|min:1|max:12', 'max_select' => 'nullable|integer|min:1|max:12|gte:min_select',
            'max_chars' => 'nullable|integer|min:10|max:2000', 'scale' => 'nullable|integer|min:3|max:10',
            'show_for' => 'nullable|array', 'show_for.*' => 'in:poor,average,good',
        ]);
        $data['options'] = ! empty($data['options_text']) ? preg_split('/\R/', $data['options_text']) : [];
        if (in_array($data['type'], ['single_select', 'multi_select', 'dropdown'], true) && count(array_filter($data['options'])) < 2) {
            throw ValidationException::withMessages(['options_text' => 'Add at least two answer options (one per line).']);
        }

        return $data;
    }

    /* ------------------------------------------------------------------ page */

    public function show(Request $request, int $account, QrCodeService $qr, QuestionGenerator $generator)
    {
        $acc = $this->account($account);
        $profiles = $acc->profiles()->oldest()->get();
        $profile = $request->query('profile') === 'new' ? null
            : ($request->integer('profile') ? $profiles->firstWhere('id', $request->integer('profile')) : $profiles->first());
        $campaign = $profile ? $this->campaign($acc, $profile) : null;
        if ($campaign) {
            // Existing customers whose questions were never set up get their category's default template now.
            $this->questionnaires->applyDefaultTemplate($campaign);
        }
        $draft = $campaign?->draftVersion()->load('template.industry');
        $questions = $draft ? $draft->questions()->orderBy('sort_order')->get() : collect();
        $current = $campaign ? $this->entitlements->currentFor($campaign) : null;
        $latest = $campaign ? $this->entitlements->latestFor($campaign) : null;
        $live = $campaign && $current && $campaign->active_questionnaire_version_id;
        $sessions = $campaign ? FeedbackSession::where('review_campaign_id', $campaign->id)->whereNotNull('completed_at')->latest('completed_at') : null;

        return view('reseller.customers.setup', [
            'account' => $acc, 'profiles' => $profiles, 'profile' => $profile ?? new BusinessProfile(['preferred_language' => 'en', 'country' => 'India']),
            'campaign' => $campaign, 'draft' => $draft, 'questions' => $questions,
            'coverage' => QuestionnaireService::coverage($questions),
            'published' => $campaign?->activeVersion,
            'current' => $current, 'latest' => $latest, 'live' => $live,
            'qr' => $live ? $qr->dataUri($campaign, 400) : null,
            'industries' => Industry::where('is_active', true)->orderBy('sort_order')->get(),
            'languages' => config('apollo.supported_languages'),
            'templates' => $profile ? $this->templates->candidates($profile) : collect(),
            'suggested' => $profile ? $this->templates->defaultFor($profile) : null,
            'aiReady' => $generator->available(), 'aiUsage' => $generator->usage($acc->id),
            'defaultQuestions' => \App\Models\Setting::int('questionnaire.default_questions', 5),
            'feedback' => $sessions ? (clone $sessions)->with('productService')->take(10)->get() : collect(),
            'feedbackCount' => $sessions ? (clone $sessions)->count() : 0,
            'step' => $request->query('step', $profile ? null : 'profile'),
        ]);
    }

    /* ------------------------------------------------------------------ 1. profile */

    public function saveProfile(Request $request, int $account)
    {
        $acc = $this->account($account);
        $data = $request->validate([
            'profile_id' => 'nullable|integer',
            'name' => 'required|string|max:160', 'owner_name' => 'nullable|string|max:120', 'industry_id' => 'nullable|exists:industries,id', 'custom_industry' => 'nullable|required_without:industry_id|string|max:100',
            // Description, City, State, PIN code, Address and Website were removed from the business form; values already saved stay untouched.
            'logo' => 'nullable|image|mimes:png,jpg,jpeg,webp|max:2048',
            'contact_number' => 'nullable|string|max:20',
            // English only for now (21 Dec 2026): the field is read-only and the server always saves English.
            'google_review_url' => ['required', 'string', 'max:500', fn ($a, $v, $f) => SafeRedirect::isAllowedGoogleReviewUrl($v) ? null : $f('Enter the https Google review link (g.page, search.google.com or maps.app.goo.gl).')],
        ]);
        $profileId = $data['profile_id'] ?? null;
        unset($data['logo'], $data['profile_id']);
        $ownerName = \App\Support\OwnerName::pull($data);
        $data['country'] = 'India';
        $data['preferred_language'] = 'en';

        if ($profileId) {
            $profile = $this->profile($acc, (int) $profileId);
            $profile->update($data);
            if ($profile->wasChanged(['industry_id', 'custom_industry', 'preferred_language'])) {
                $this->questionnaires->refreshDefaultTemplates($profile);
            }
            $msg = 'Business profile saved.';
        } else {
            if ($acc->profiles()->count() >= $this->entitlements->profileAllowance($acc)) {
                throw ValidationException::withMessages(['name' => 'This customer already has the maximum number of business profiles.']);
            }
            // A new business takes City / State / Country from the customer's account (asked on "Add customer"), as after signup.
            $profile = $acc->profiles()->create(array_merge($data, array_filter(['city' => $acc->city, 'state' => $acc->state, 'country' => $acc->country])));
            // Start with the industry's usual services / products; the reseller can edit them in step 2.
            if ($profile->industry) {
                foreach (array_merge((array) $profile->industry->default_services, (array) $profile->industry->default_products) as $i => $name) {
                    $profile->productsServices()->create(['name' => $name, 'type' => in_array($name, (array) $profile->industry->default_products, true) ? 'product' : 'service', 'sort_order' => $i]);
                }
            }
            $msg = 'Business profile created. Next: check the services.';
        }
        \App\Support\OwnerName::save($profile, $ownerName);
        // Logo goes to the web root: <public_html>/<business-slug>/logo/
        BusinessFiles::storeLogoFromRequest($profile, $request);
        // Creating the campaign also applies the default template for this industry / category / services.
        $this->campaign($acc, $profile);

        return $this->back($acc, $profile, 'services', $msg);
    }

    /* ------------------------------------------------------------------ 2. services */

    public function saveServices(Request $request, int $account, int $profile)
    {
        $acc = $this->account($account);
        $p = $this->profile($acc, $profile);
        $data = $request->validate([
            'items' => 'array|max:100', 'items.*.id' => 'nullable|integer', 'items.*.type' => 'required|in:product,service',
            'items.*.name' => 'nullable|string|max:2000',
        ]);
        $existing = $p->productsServices()->get()->keyBy('id');
        $rows = [];
        foreach ($data['items'] ?? [] as $row) {
            $saved = $existing[$row['id'] ?? 0] ?? null;
            $text = (string) ($row['name'] ?? '');
            // A comma separates two names; a saved name that already contains a comma stays as it is.
            foreach ($saved && $saved->name === $text ? [$text] : preg_split('/[,\r\n]+/', $text) as $part) {
                $name = mb_substr(trim(strip_tags($part)), 0, 120);
                if ($name !== '' && ! isset($rows[mb_strtolower($name)])) {
                    $rows[mb_strtolower($name)] = ['id' => $saved?->id, 'name' => $name, 'type' => $row['type']];
                    $saved = null; // only the first name keeps the saved row
                }
            }
        }
        if (! $rows) {
            throw ValidationException::withMessages(['items' => 'Add at least one service or product.']);
        }
        $used = array_filter(array_column($rows, 'id'));
        $keep = [];
        foreach ($rows as $key => $row) {
            // A re-added name reuses its old (hidden or removed) row, so its past feedback stays linked.
            $item = $row['id'] ? $existing[$row['id']]
                : $existing->first(fn ($i) => mb_strtolower($i->name) === $key && ! in_array($i->id, $used, true) && ! in_array($i->id, $keep, true));
            $attrs = ['name' => $row['name'], 'type' => $row['type'], 'sort_order' => count($keep), 'is_active' => true];
            $item ? $item->update($attrs) : $item = $p->productsServices()->create($attrs);
            $keep[] = $item->id;
        }
        foreach ($existing as $item) {
            if (! in_array($item->id, $keep, true)) {
                // Items used in past feedback are hidden instead of deleted so history stays intact.
                FeedbackSession::where('business_products_service_id', $item->id)->exists() ? $item->update(['is_active' => false]) : $item->delete();
            }
        }
        $p->campaigns->each(fn ($c) => $c->productsServices()->sync($keep));
        // A service-specific default template may now fit better (only untouched drafts are switched).
        $this->questionnaires->refreshDefaultTemplates($p);

        return $this->back($acc, $p, 'questions', 'Services saved. Next: set up the questions for each rating.');
    }

    /* ------------------------------------------------------------------ 3. questions */

    public function questionsAction(Request $request, int $account, int $profile, string $action, QuestionGenerator $generator)
    {
        $acc = $this->account($account);
        $p = $this->profile($acc, $profile);
        $campaign = $this->campaign($acc, $p);
        $draft = $campaign->draftVersion();

        switch ($action) {
            case 'ai':
                $request->validate(['count' => 'nullable|integer|min:3|max:5', 'language' => 'nullable|in:'.implode(',', array_keys(config('apollo.supported_languages')))]);
                [$used, $limit] = $generator->usage($acc->id);
                if ($used >= $limit) {
                    return back()->withErrors(['questions' => 'This customer has reached this month\'s AI question generation limit. Use a template or add questions manually.']);
                }
                try {
                    $this->questionnaires->replaceDraftQuestions($draft, $generator->generate($p, $request->integer('count') ?: null, $request->input('language') ?: $p->preferred_language, $draft->template), 'ai');
                    $generator->countUse($acc->id);
                } catch (AiException $e) {
                    return back()->withErrors(['questions' => $e->getMessage().' Use a template, "Add recommended questions" or add them manually.']);
                }

                return $this->back($acc, $p, 'questions', 'AI created the star rating plus questions for Good, Average and Poor ratings. Check them, then click Publish.');

            case 'template':
                $request->validate(['template_id' => 'required|integer']);
                $template = $this->templates->findForProfile($p, $request->integer('template_id'));
                $this->questionnaires->applyTemplate($draft, $template);

                return $this->back($acc, $p, 'questions', "Template “{$template->name}” applied. Check the questions, then click Publish.");

            case 'recommended':
                $n = $this->questionnaires->addRatingFlow($draft);

                return $this->back($acc, $p, 'questions', $n ? "Added {$n} recommended question(s). Edit if needed, then click Publish." : 'The recommended questions are already there.');

            case 'publish':
                $this->questionnaires->publish($draft);
                $paid = $this->entitlements->currentFor($campaign);

                return $this->back($acc, $p, $paid ? 'qr' : 'pay', $paid
                    ? 'Questions published — the live QR now shows them.'
                    : 'Questions published. Next: pay for the subscription to generate the QR code.');
        }
        abort(404);
    }

    public function storeQuestion(Request $request, int $account, int $profile)
    {
        $acc = $this->account($account);
        $p = $this->profile($acc, $profile);
        $this->questionnaires->saveQuestion($this->campaign($acc, $p)->draftVersion(), $this->questionPayload($request));

        return $this->back($acc, $p, 'questions', 'Question added. Click Publish when you are done.');
    }

    public function updateQuestion(Request $request, int $account, int $profile, int $question)
    {
        $acc = $this->account($account);
        $p = $this->profile($acc, $profile);
        $campaign = $this->campaign($acc, $p);
        $this->questionnaires->saveQuestion($campaign->draftVersion(), $this->questionPayload($request), $this->question($campaign, $question));

        return $this->back($acc, $p, 'questions', 'Question saved. Click Publish to make it live.');
    }

    public function destroyQuestion(int $account, int $profile, int $question)
    {
        $acc = $this->account($account);
        $p = $this->profile($acc, $profile);
        $campaign = $this->campaign($acc, $p);
        $this->questionnaires->deleteQuestion($campaign->draftVersion(), $this->question($campaign, $question));

        return $this->back($acc, $p, 'questions', 'Question removed. Click Publish to make it live.');
    }

    /** Move a question one place up / down (this order is used on the QR page and in the AI review). */
    public function moveQuestion(int $account, int $profile, int $question, string $dir)
    {
        $acc = $this->account($account);
        $p = $this->profile($acc, $profile);
        $campaign = $this->campaign($acc, $p);
        $q = $this->question($campaign, $question);
        $draft = $campaign->draftVersion();
        $ids = $draft->questions()->orderBy('sort_order')->pluck('id')->all();
        $i = array_search($q->id, $ids, true);
        $j = $dir === 'up' ? $i - 1 : $i + 1;
        if ($i !== false && isset($ids[$j])) {
            [$ids[$i], $ids[$j]] = [$ids[$j], $ids[$i]];
            $this->questionnaires->reorder($draft, $ids);
        }

        return $this->back($acc, $p, 'questions', 'Order changed. Click Publish to make it live.');
    }

    /* ------------------------------------------------------------------ 4. QR (after payment) */

    public function qr(int $account, int $profile, string $format, QrCodeService $qr)
    {
        $acc = $this->account($account);
        $p = $this->profile($acc, $profile);
        $campaign = $this->campaign($acc, $p);
        if (! $this->entitlements->currentFor($campaign)) {
            return $this->back($acc, $p, 'pay', 'The QR code is generated after the subscription is paid.');
        }
        $name = 'apollo-review-qr-'.$p->ensureSlug();

        return match ($format) {
            'png' => response($qr->png($campaign), 200, ['Content-Type' => 'image/png', 'Content-Disposition' => "attachment; filename={$name}.png"]),
            'pdf' => response($qr->posterPdf($campaign), 200, ['Content-Type' => 'application/pdf', 'Content-Disposition' => "attachment; filename={$name}-poster.pdf"]),
            'print' => response($qr->printArtworkPdf($campaign, ['business_name' => $p->name, 'logo_path' => $p->logo_path, 'headline' => 'Share Your Experience', 'subline' => 'Scan to tell us how we did']), 200,
                ['Content-Type' => 'application/pdf', 'Content-Disposition' => "attachment; filename={$name}-4x6.pdf"]),
            default => abort(404),
        };
    }

    /* ------------------------------------------------------------------ 5. reviews & answers */

    public function feedback(Request $request, int $account)
    {
        $acc = $this->account($account);
        $q = FeedbackSession::whereIn('review_campaign_id', $acc->campaigns()->pluck('id'))->whereNotNull('completed_at')
            ->with('campaign.profile', 'productService')->latest('completed_at');
        if (array_key_exists($b = (string) $request->query('rating'), \App\Support\RatingFlow::BUCKETS)) {
            $q->where('rating_bucket', $b);
        }

        return view('reseller.customers.feedback', ['account' => $acc, 'sessions' => $q->paginate(25)->withQueryString()]);
    }

    /**
     * One feedback session of this customer. Feedback sessions are addressed by their UUID (FeedbackSession::getRouteKeyName);
     * older links that used the numeric id (/feedback/46) still work. Only sessions of this customer's own QR campaigns
     * are found, so a reseller can never open another customer's feedback.
     */
    public function feedbackShow(int $account, string $session)
    {
        $acc = $this->account($account);
        $found = FeedbackSession::whereIn('review_campaign_id', $acc->campaigns()->pluck('id'))
            ->where(fn ($q) => $q->where('uuid', $session)->when(ctype_digit($session), fn ($q) => $q->orWhere('id', (int) $session)))
            ->firstOrFail();

        return view('reseller.customers.feedback-show', ['account' => $acc,
            'session' => $found->load('answers.question', 'drafts', 'campaign.profile', 'productService', 'events')]);
    }
}
