<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\Question;
use App\Models\QuestionTemplate;
use App\Models\ReviewCampaign;
use App\Models\Setting;
use App\Services\Ai\AiException;
use App\Services\Ai\QuestionGenerator;
use App\Services\Questionnaire\QuestionnaireService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;

class QuestionnaireController extends Controller
{
    public function __construct(private QuestionnaireService $service) {}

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
            ? "Added {$added} rating-based question(s). Edit the wording or options if you like, then click Publish."
            : 'Your questionnaire already has the rating-based follow-up questions.');
    }

    public function edit(ReviewCampaign $campaign)
    {
        $this->own($campaign);
        $draft = $campaign->draftVersion()->load('questions');

        return view('customer.questionnaire', [
            'campaign' => $campaign, 'draft' => $draft, 'types' => config('apollo.question_types'),
            'templates' => QuestionTemplate::where('is_active', true)->where(fn ($q) => $q->whereNull('industry_id')->orWhere('industry_id', $campaign->profile->industry_id))->get(),
            'aiUsed' => (int) Cache::get("qgen:{$campaign->business_account_id}:".now()->format('Ym'), 0),
            'aiLimit' => Setting::int('ai.question_generations_per_month', 10),
            'recommended' => [Setting::int('questionnaire.min_questions', 3), Setting::int('questionnaire.default_questions', 5)],
        ]);
    }

    public function generate(Request $request, ReviewCampaign $campaign, QuestionGenerator $generator)
    {
        $this->own($campaign);
        $key = "qgen:{$campaign->business_account_id}:".now()->format('Ym');
        if ((int) Cache::get($key, 0) >= Setting::int('ai.question_generations_per_month', 10)) {
            return back()->withErrors(['ai' => 'You have reached this month\'s AI question generation limit. Use a template or add questions manually.']);
        }
        try {
            $questions = $generator->generate($campaign->profile, $request->integer('count') ?: null, $request->input('language'));
        } catch (AiException $e) {
            return back()->withErrors(['ai' => $e->getMessage()]);
        }
        Cache::put($key, (int) Cache::get($key, 0) + 1, now()->endOfMonth());
        $this->service->replaceDraftQuestions($campaign->draftVersion(), $questions, 'ai');

        return back()->with('status', 'AI generated '.count($questions).' questions. Review, edit and publish.');
    }

    public function template(Request $request, ReviewCampaign $campaign)
    {
        $this->own($campaign);
        $this->service->applyTemplate($campaign->draftVersion(), QuestionTemplate::where('is_active', true)->findOrFail($request->integer('template_id')));

        return back()->with('status', 'Template applied.');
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
        $draft = $campaign->draftVersion();
        abort_unless($question->questionnaire_version_id === $draft->id, 404);
        $question->delete();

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

    public function preview(ReviewCampaign $campaign)
    {
        $this->own($campaign);
        $draft = $campaign->draftVersion();

        return view('qr.show', [
            'campaign' => $campaign, 'profile' => $campaign->profile, 'collecting' => true, 'aiAvailable' => false, 'preview' => true,
            'googleUrl' => null, 'items' => $campaign->productsServices()->where('is_active', true)->get(['business_products_services.id', 'name', 'type']),
            'questions' => $draft->questions()->where('is_active', true)->orderBy('sort_order')->get()->map->toPublicArray()->values(),
            'languages' => config('apollo.supported_languages'),
        ]);
    }
}
