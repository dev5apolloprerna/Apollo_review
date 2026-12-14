<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Question;
use App\Models\ReviewCampaign;
use App\Models\Setting;
use App\Services\Ai\AiException;
use App\Services\Ai\QuestionGenerator;
use App\Services\Questionnaire\QuestionnaireService;
use App\Services\Questionnaire\TemplateSelector;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class QuestionnaireController extends Controller
{
    public function __construct(private QuestionnaireService $service, private TemplateSelector $templates) {}

    private function rules(): array
    {
        $types = implode(',', config('apollo.question_types'));

        return [
            'title' => 'required|string|max:300', 'type' => "required|in:{$types}",
            'options' => 'nullable|array|max:12', 'options.*' => 'nullable|string|max:120',
            'options_text' => 'nullable|string|max:2000',
            'placeholder' => 'nullable|string|max:120', 'help_text' => 'nullable|string|max:200',
            'is_required' => 'boolean', 'allow_other' => 'boolean', 'allow_neutral' => 'boolean', 'is_active' => 'boolean',
            'min_select' => 'nullable|integer|min:1|max:12', 'max_select' => 'nullable|integer|min:1|max:12|gte:min_select',
            'max_chars' => 'nullable|integer|min:10|max:2000', 'scale' => 'nullable|integer|min:3|max:10',
            'show_for' => 'nullable|array', 'show_for.*' => 'in:poor,average,good',
        ];
    }

    private function payload(Request $request): array
    {
        $data = $request->validate($this->rules());
        if (! empty($data['options_text'])) {
            $data['options'] = preg_split('/\R/', $data['options_text']);
        }
        if (in_array($data['type'], ['single_select', 'multi_select', 'dropdown'], true) && count(array_filter($data['options'] ?? [])) < 2) {
            throw \Illuminate\Validation\ValidationException::withMessages(['options_text' => 'Add at least two answer options (one per line).']);
        }

        return $data;
    }

    /** Menu entry "Questions & Rating Flow": straight to the editor when there is one campaign, otherwise a picker. */
    public function index()
    {
        $campaigns = current_business()->campaigns()->with('profile', 'activeVersion')->withCount('feedbackSessions')->orderBy('name')->get();
        if ($campaigns->count() === 1) {
            return redirect()->route('questionnaire.edit', $campaigns->first());
        }

        return view('customer.questionnaires', ['campaigns' => $campaigns]);
    }

    public function ratingFlow(ReviewCampaign $campaign)
    {
        $this->own($campaign);
        $added = $this->service->addRatingFlow($campaign->draftVersion());

        return back()->with('status', $added
            ? "Added {$added} recommended question(s) for your business. Edit the wording or options if you like, then save / publish your questions."
            : 'Your questionnaire already has the rating-based follow-up questions.');
    }

    public function edit(ReviewCampaign $campaign, QuestionGenerator $generator)
    {
        $this->own($campaign);
        // Existing campaigns whose questionnaire was never set up get their category's default template now.
        $this->service->applyDefaultTemplate($campaign);
        $draft = $campaign->draftVersion()->load('questions', 'template.industry');

        return view('customer.questionnaire', [
            'campaign' => $campaign, 'draft' => $draft, 'types' => config('apollo.question_types'),
            'templates' => $this->templates->candidates($campaign->profile),
            'suggested' => $this->templates->defaultFor($campaign->profile),
            'aiReady' => $generator->available(),
            'aiUsed' => (int) Cache::get("qgen:{$campaign->business_account_id}:".now()->format('Ym'), 0),
            'aiLimit' => Setting::int('ai.question_generations_per_month', 10),
            'recommended' => [Setting::int('questionnaire.min_questions', 3), Setting::int('questionnaire.default_questions', 5)],
        ]);
    }

    public function generate(Request $request, ReviewCampaign $campaign, QuestionGenerator $generator)
    {
        $this->own($campaign);
        $request->validate(['count' => 'nullable|integer|min:1|max:12', 'language' => 'nullable|in:'.implode(',', array_keys(config('apollo.supported_languages')))]);
        $key = "qgen:{$campaign->business_account_id}:".now()->format('Ym');
        if ((int) Cache::get($key, 0) >= Setting::int('ai.question_generations_per_month', 10)) {
            return back()->withErrors(['ai' => 'You have reached this month\'s AI question generation limit. Use a template or add questions manually.']);
        }
        $draft = $campaign->draftVersion();
        try {
            // The draft's template (chosen or default) guides the AI so the questions stay on-topic for the category.
            $questions = $generator->generate($campaign->profile, $request->integer('count') ?: null, $request->input('language'), $draft->template);
        } catch (AiException $e) {
            return back()->withErrors(['ai' => $e->getMessage().' You can use a template or add questions manually.']);
        }
        Cache::put($key, (int) Cache::get($key, 0) + 1, now()->endOfMonth());
        $this->service->replaceDraftQuestions($draft, $questions, 'ai');

        return back()->with('status', 'AI generated '.count($questions).' questions. Review, edit and publish.');
    }

    public function template(Request $request, ReviewCampaign $campaign)
    {
        $this->own($campaign);
        $request->validate(['template_id' => 'required|integer']);
        $template = $this->templates->findForProfile($campaign->profile, $request->integer('template_id'));
        $this->service->applyTemplate($campaign->draftVersion(), $template);

        return back()->with('status', "Template “{$template->name}” applied. Review the questions, then click Publish.");
    }

    public function store(Request $request, ReviewCampaign $campaign)
    {
        $this->own($campaign);
        $this->service->saveQuestion($campaign->draftVersion(), $this->payload($request));

        return back()->with('status', 'Question added.');
    }

    public function update(Request $request, ReviewCampaign $campaign, Question $question)
    {
        $this->own($campaign);
        $this->service->saveQuestion($campaign->draftVersion(), $this->payload($request), $question);

        return back()->with('status', 'Question updated.');
    }

    public function destroy(ReviewCampaign $campaign, Question $question)
    {
        $this->own($campaign);
        $this->service->deleteQuestion($campaign->draftVersion(), $question);

        return back()->with('status', 'Question removed.');
    }

    public function reorder(Request $request, ReviewCampaign $campaign)
    {
        $this->own($campaign);
        $this->service->reorder($campaign->draftVersion(), $request->validate(['ids' => 'required|array', 'ids.*' => 'integer'])['ids']);

        return $request->wantsJson() ? response()->json(['ok' => true]) : back();
    }

    public function publish(ReviewCampaign $campaign)
    {
        $this->own($campaign);
        $this->service->publish($campaign->draftVersion());

        return redirect()->route('campaigns.show', $campaign)->with('status', 'Questionnaire published. Your QR now shows the new questions.');
    }

    /**
     * Owner's preview (setup step 6 / question editor): the review options for the answers typed in the preview.
     * Uses AI when it is set up (no AI drafts are taken from the plan), otherwise the suggestions built from the answers.
     */
    public function previewReview(Request $request, ReviewCampaign $campaign, \App\Services\Ai\ReviewGenerator $generator)
    {
        $this->own($campaign);
        $data = $request->validate(['answers' => 'nullable|array', 'item_id' => 'nullable|integer', 'language' => 'nullable|string|max:5']);
        $questions = $campaign->draftVersion()->questions()->where('is_active', true)->orderBy('sort_order')->get();
        $driver = \App\Support\RatingFlow::driver($questions);
        $answers = $data['answers'] ?? [];
        [$overall, $bucket] = \App\Support\RatingFlow::evaluate($driver, $driver ? ($answers[$driver->id] ?? null) : null);
        $bucket ??= 'good';
        $asked = $questions->filter(fn ($q) => \App\Support\RatingFlow::visible($q, $bucket, $driver));
        $selections = $generator->selectionsFromAnswers($asked, $answers);
        $profile = $campaign->profile;
        $item = ! empty($data['item_id']) ? $campaign->productsServices()->whereKey($data['item_id'])->value('name') : null;
        $fallback = \App\Services\PublicReviewService::fallbackOptions($profile->name, $item, $selections, $bucket, \App\Services\PublicReviewService::businessExtras($profile));
        if (app(\App\Services\Ai\OpenAiClient::class)->isConfigured()) {
            try {
                $reviews = $generator->generateFor($profile, $campaign, $selections, [
                    'bucket' => $bucket, 'rating' => $overall && $driver ? "{$overall} out of ".\App\Support\RatingFlow::max($driver) : null,
                    'sentiment' => ['good' => 'positive', 'average' => 'neutral', 'poor' => 'negative'][$bucket] ?? 'positive',
                    'item' => $item, 'language' => $data['language'] ?? $profile->preferred_language,
                ]);

                return response()->json(['ok' => true, 'ai' => true, 'reviews' => $reviews, 'fallback_reviews' => $fallback]);
            } catch (\Throwable $e) {
                report($e);
            }
        }

        return response()->json(['ok' => true, 'ai' => false, 'reviews' => $fallback, 'fallback_reviews' => $fallback]);
    }

    public function preview(ReviewCampaign $campaign)
    {
        $this->own($campaign);
        $draft = $campaign->draftVersion();

        return view('qr.show', [
            'campaign' => $campaign, 'profile' => $campaign->profile, 'collecting' => true, 'aiAvailable' => false, 'preview' => true,
            'googleUrl' => null, 'items' => $campaign->productsServices()->where('is_active', true)->get(['business_products_services.id', 'name', 'type']),
            'questions' => $draft->questions()->where('is_active', true)->orderBy('sort_order')->get()->map->toPublicArray()->values(),
            'languages' => config('apollo.supported_languages'),
            'previewReviewUrl' => route('questionnaire.preview-review', $campaign),
        ]);
    }
}
