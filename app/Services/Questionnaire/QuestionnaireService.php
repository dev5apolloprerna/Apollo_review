<?php

namespace App\Services\Questionnaire;

use App\Models\BusinessProfile;
use App\Services\Ai\QuestionGenerator;
use App\Models\Question;
use App\Models\QuestionnaireVersion;
use App\Models\QuestionTemplate;
use App\Models\ReviewCampaign;
use App\Models\Setting;
use App\Support\RatingFlow;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Questionnaires are versioned. Customers edit a draft version; publishing freezes it and points the campaign at it.
 * Historical feedback answers keep referencing the exact question rows they were collected against.
 *
 * Default templates: when a campaign's questionnaire has never been published and nobody has touched the draft,
 * the default template for the business's industry / category / services is applied automatically
 * (template_mode = 'auto'). Any edit, AI generation or manual template choice switches the draft to 'manual',
 * after which it is never replaced automatically. Published versions are never changed.
 */
class QuestionnaireService
{
    public const RATING_QUESTION = 'How would you rate your overall experience?';

    public function __construct(private TemplateSelector $templates) {}

    public function newDraft(ReviewCampaign $campaign): QuestionnaireVersion
    {
        return DB::transaction(function () use ($campaign) {
            $next = (int) $campaign->versions()->lockForUpdate()->max('version') + 1;
            $active = $campaign->activeVersion;
            $draft = $campaign->versions()->create(['version' => $next, 'status' => 'draft',
                // A copy of the live version keeps its origin, but is the user's own questionnaire from now on.
                'question_template_id' => $active?->question_template_id, 'template_mode' => $active ? 'manual' : null]);
            if ($active) {
                foreach ($active->questions as $q) {
                    $draft->questions()->create($q->only([
                        'title', 'type', 'options', 'placeholder', 'help_text', 'is_required', 'allow_other', 'allow_neutral',
                        'min_select', 'max_select', 'max_chars', 'scale', 'sort_order', 'is_active', 'source', 'show_for',
                    ]));
                }
            }

            return $draft;
        });
    }

    /** @param array<int,array<string,mixed>> $questions */
    public function replaceDraftQuestions(QuestionnaireVersion $draft, array $questions, string $source): void
    {
        $this->assertDraft($draft);
        if ($source === 'ai') {
            // AI questions are saved only when every rating group has 3–5 of them (same rule as QuestionGenerator).
            $counts = QuestionGenerator::countPerRating(array_map(fn ($q) => ['show_for' => RatingFlow::normaliseShowFor($q['show_for'] ?? null)], $questions));
            self::assertPerRatingCounts($counts, 'ai');
        }
        DB::transaction(function () use ($draft, $questions, $source) {
            $draft->questions()->delete();
            foreach (array_values($questions) as $i => $q) {
                $draft->questions()->create(self::normalise($q) + ['sort_order' => $i + 1, 'source' => $source]);
            }
            if ($source !== 'template') {
                $draft->forceFill(['question_template_id' => null, 'template_mode' => 'manual'])->save();
            }
        });
    }

    /**
     * Replace the draft with a template's questions. A template without an overall rating question gets the
     * standard 5-star rating question first (same as AI output), so the questionnaire can be published as is.
     *
     * @param  'manual'|'auto'  $mode
     */
    public function applyTemplate(QuestionnaireVersion $draft, QuestionTemplate $template, string $mode = 'manual'): void
    {
        $questions = array_map(fn ($q) => [
            'title' => $q['question'] ?? $q['title'] ?? '', 'type' => $q['type'], 'options' => $q['options'] ?? [],
            'is_required' => $q['required'] ?? $q['is_required'] ?? false, 'allow_other' => $q['allow_other'] ?? false,
            'show_for' => $q['show_for'] ?? null, 'scale' => $q['scale'] ?? null, 'placeholder' => $q['placeholder'] ?? null,
        ], (array) $template->questions);
        if (! collect($questions)->contains(fn ($q) => RatingFlow::isRatingType($q['type']))) {
            array_unshift($questions, ['title' => self::RATING_QUESTION, 'type' => 'star_rating', 'scale' => 5, 'is_required' => true]);
        }
        DB::transaction(function () use ($draft, $template, $questions, $mode) {
            $this->replaceDraftQuestions($draft, $questions, 'template');
            $draft->forceFill(['question_template_id' => $template->id, 'template_mode' => $mode === 'auto' ? 'auto' : 'manual'])->save();
        });
    }

    /* ------------------------------------------------------------------ default templates */

    /**
     * Apply the default template of the campaign's business to its draft when that is safe:
     *   - the questionnaire was never published (a live QR is never changed automatically), and
     *   - the draft is empty and untouched, or still holds an earlier automatic default nobody edited.
     * When the business no longer has a default (e.g. its industry changed), an untouched automatic default is
     * cleared so the user picks a template, uses AI or writes questions instead.
     * Returns the template now applied automatically, or null.
     */
    public function applyDefaultTemplate(ReviewCampaign $campaign): ?QuestionTemplate
    {
        if (! Setting::bool('questionnaire.auto_apply_default_template', true) || $campaign->active_questionnaire_version_id || ! $campaign->profile || $campaign->profile->trashed()) {
            return null;
        }
        $draft = $campaign->draftVersion();
        $untouched = $draft->template_mode === null && ! $draft->questions()->exists();
        if (! $untouched && ! $draft->isAutoTemplate()) {
            return null;
        }
        $template = $this->templates->defaultFor($campaign->profile);
        if (! $template) {
            if ($draft->isAutoTemplate()) {
                DB::transaction(function () use ($draft) {
                    $draft->questions()->delete();
                    $draft->forceFill(['question_template_id' => null, 'template_mode' => null])->save();
                });
            }

            return null;
        }
        if ($draft->isAutoTemplate() && (int) $draft->question_template_id === (int) $template->id) {
            return $template; // already applied
        }
        $this->applyTemplate($draft, $template, 'auto');

        return $template;
    }

    /** Re-check every campaign of a profile after its industry, category, language or services changed. */
    public function refreshDefaultTemplates(BusinessProfile $profile): void
    {
        $profile->unsetRelation('industry');
        $profile->campaigns()->get()->each(fn (ReviewCampaign $c) => $this->applyDefaultTemplate($c->setRelation('profile', $profile)));
    }

    /** The user has changed the questions by hand: never replace them automatically again. */
    public function markCustomised(QuestionnaireVersion $draft): void
    {
        if ($draft->template_mode !== 'manual') {
            $draft->forceFill(['template_mode' => 'manual'])->save();
        }
    }

    /* ------------------------------------------------------------------ editing */

    public function saveQuestion(QuestionnaireVersion $draft, array $data, ?Question $question = null): Question
    {
        $this->assertDraft($draft);
        $attrs = self::normalise($data);
        if (! $question) {
            $this->assertRoom($draft, $attrs['show_for'] ? 0 : 1, $attrs['show_for'] ? [$attrs['show_for']] : []);
        }
        $this->markCustomised($draft);
        if ($question) {
            abort_unless($question->questionnaire_version_id === $draft->id, 404);
            $question->update($attrs);

            return $question;
        }

        return $draft->questions()->create($attrs + ['sort_order' => (int) $draft->questions()->max('sort_order') + 1, 'source' => 'manual']);
    }

    public function deleteQuestion(QuestionnaireVersion $draft, Question $question): void
    {
        $this->assertDraft($draft);
        abort_unless($question->questionnaire_version_id === $draft->id, 404);
        $question->delete();
        $this->markCustomised($draft);
    }

    /**
     * The question limit applies to questions asked to everyone. Rating-based follow-ups (asked only to some
     * customers) have their own limit: at most 5 per rating group (good / average / poor).
     *
     * @param  array<int,array<int,string>>  $addFollowUps  show_for groups of each follow-up question being added
     */
    private function assertRoom(QuestionnaireVersion $draft, int $addCommon, array $addFollowUps = []): void
    {
        $max = Setting::int('questionnaire.max_questions', 8);
        $all = $draft->questions()->get(['id', 'show_for']);
        $followUps = $all->filter(fn ($q) => ! empty($q->show_for))->count();
        if ($addCommon && $all->count() - $followUps + $addCommon > $max) {
            throw ValidationException::withMessages(['title' => "A questionnaire can have at most {$max} questions asked to everyone."]);
        }
        if ($addFollowUps) {
            $counts = QuestionGenerator::countPerRating($all->map(fn ($q) => ['show_for' => $q->show_for])->all());
            foreach (QuestionGenerator::countPerRating(array_map(fn ($g) => ['show_for' => $g], $addFollowUps)) as $group => $n) {
                if ($n && $counts[$group] + $n > QuestionGenerator::MAX_PER_RATING) {
                    throw ValidationException::withMessages(['title' => 'A rating group can have at most '.QuestionGenerator::MAX_PER_RATING.' follow-up questions. '.RatingFlow::describe($group).' already has '.$counts[$group].'.']);
                }
            }
        }
    }

    /** Active follow-up questions per rating group (the overall rating question itself is not counted). */
    public static function perRatingCounts(iterable $questions): array
    {
        $active = collect($questions)->filter(fn ($q) => ($q->is_active ?? true) && ! RatingFlow::isRatingType($q->type));

        return QuestionGenerator::countPerRating($active->map(fn ($q) => ['show_for' => $q->show_for])->all());
    }

    /** 3–5 questions in every rating group, or a validation error that names the group. */
    public static function assertPerRatingCounts(array $counts, string $field = 'questions'): void
    {
        foreach ($counts as $group => $n) {
            if ($n < QuestionGenerator::MIN_PER_RATING || $n > QuestionGenerator::MAX_PER_RATING) {
                throw ValidationException::withMessages([$field => sprintf('AI questions need %d to %d questions for each rating. %s has %d.',
                    QuestionGenerator::MIN_PER_RATING, QuestionGenerator::MAX_PER_RATING, RatingFlow::describe($group), $n)]);
            }
        }
    }

    /**
     * Adds a ready-made rating flow: an overall star rating (if missing) followed by follow-up questions for
     * good, average and poor ratings. The answer options fit the business's industry / category (see
     * RecommendedQuestions). Questions with the same title are not added twice. Returns how many were added.
     */
    public function addRatingFlow(QuestionnaireVersion $draft, ?BusinessProfile $profile = null): int
    {
        $this->assertDraft($draft);
        $profile ??= $draft->campaign?->profile;

        return DB::transaction(function () use ($draft, $profile) {
            $existing = $draft->questions()->get();
            $titles = $existing->map(fn ($q) => mb_strtolower(trim($q->title)))->all();
            $added = 0;

            if (! RatingFlow::driver($existing)) {
                $this->assertRoom($draft, 1, 0);
                Question::where('questionnaire_version_id', $draft->id)->increment('sort_order');
                $draft->questions()->create(self::normalise([
                    'title' => self::RATING_QUESTION, 'type' => 'star_rating', 'scale' => 5, 'is_required' => true,
                ]) + ['sort_order' => 1, 'source' => 'template']);
                $added++;
            }

            $followUps = array_values(array_filter(self::ratingFollowUps($profile), fn ($q) => ! in_array(mb_strtolower($q['title']), $titles, true)));
            // "Fix: add missing questions": when some rating groups have no questions, only add questions for those groups.
            $missing = self::coverage($draft->questions()->get())['missing'];
            if ($missing) {
                $followUps = array_values(array_filter($followUps, fn ($q) => array_intersect($q['show_for'] ?? [], $missing)));
            }
            if ($followUps) {
                $this->assertRoom($draft, 0, array_map(fn ($q) => RatingFlow::normaliseShowFor($q['show_for'] ?? null) ?? [], $followUps));
            }
            $order = (int) $draft->questions()->max('sort_order');
            foreach ($followUps as $q) {
                $draft->questions()->create(self::normalise($q) + ['sort_order' => ++$order, 'source' => 'template']);
                $added++;
            }
            if ($added) {
                $this->markCustomised($draft);
            }

            return $added;
        });
    }

    /**
     * Recommended follow-up questions per rating group, with answer options for the business's industry / category.
     * Balanced options; nothing pushes the customer toward a rating.
     */
    public static function ratingFollowUps(?BusinessProfile $profile = null): array
    {
        return RecommendedQuestions::for($profile);
    }

    /** The general (industry-independent) follow-up questions. */
    public static function genericFollowUps(): array
    {
        return [
            ['title' => 'Glad you liked it! What did you like the most?', 'type' => 'multi_select', 'show_for' => ['good'], 'allow_other' => true,
                'options' => ['Friendly staff', 'Quality of service / product', 'Quick service', 'Value for money', 'Cleanliness', 'Overall experience']],
            ['title' => 'What would have made it a 5-star experience?', 'type' => 'multi_select', 'show_for' => ['average'], 'allow_other' => true,
                'options' => ['Shorter waiting time', 'Better staff support', 'Better quality', 'Better pricing', 'Cleaner place', 'Clearer communication']],
            ['title' => 'Sorry about that. What went wrong?', 'type' => 'multi_select', 'show_for' => ['poor'], 'allow_other' => true,
                'options' => ['Long waiting time', 'Staff behaviour', 'Quality of service / product', 'Pricing', 'Cleanliness', 'Communication']],
            ['title' => 'Please tell us a little more so we can improve', 'type' => 'long_text', 'show_for' => ['poor', 'average'],
                'placeholder' => 'What happened and what should we do better?'],
        ];
    }

    /** @param int[] $orderedIds */
    public function reorder(QuestionnaireVersion $draft, array $orderedIds): void
    {
        $this->assertDraft($draft);
        DB::transaction(function () use ($draft, $orderedIds) {
            foreach (array_values($orderedIds) as $i => $id) {
                $draft->questions()->whereKey($id)->update(['sort_order' => $i + 1]);
            }
            $this->markCustomised($draft);
        });
    }

    /**
     * Does the questionnaire give every customer the full flow? Needs an overall star / emoji rating question and at
     * least one follow-up question (tagged for that rating, or asked to everyone) for Good, Average and Poor.
     *
     * @return array{has_rating:bool,good:int,average:int,poor:int,missing:list<string>}
     */
    public static function coverage(iterable $questions): array
    {
        $active = collect($questions)->filter(fn ($q) => $q->is_active ?? true);
        $driver = RatingFlow::driver($active);
        $out = ['has_rating' => (bool) $driver, 'missing' => []];
        foreach (array_keys(RatingFlow::BUCKETS) as $b) {
            $out[$b] = $active->filter(fn ($q) => ! ($driver && $q->id === $driver->id) && ! RatingFlow::isRatingType($q->type) && RatingFlow::visible($q, $b, $driver))->count();
            if ($out[$b] < 1) {
                $out['missing'][] = $b;
            }
        }

        return $out;
    }

    public function publish(QuestionnaireVersion $draft): void
    {
        $this->assertDraft($draft);
        $active = $draft->questions()->where('is_active', true)->count();
        $min = Setting::int('questionnaire.min_questions', 1);
        if ($active < $min) {
            throw ValidationException::withMessages(['questions' => "Add at least {$min} active question(s) before publishing."]);
        }
        // Flow guard: Rating → Service → Questions for that rating → Review. Without this, a customer whose rating
        // group has no questions would jump from the service step straight to the AI review.
        if (Setting::bool('questionnaire.require_rating_flow', true)) {
            $cov = self::coverage($draft->questions()->get());
            if (! $cov['has_rating']) {
                throw ValidationException::withMessages(['questions' => 'Add the overall star rating question first (click "Add recommended follow-up questions").']);
            }
            if ($cov['missing']) {
                $names = implode(', ', array_map(fn ($b) => RatingFlow::describe($b), $cov['missing']));
                throw ValidationException::withMessages(['questions' => "Add at least one question for: {$names}. Otherwise these customers skip straight to the review."]);
            }
        }
        // AI-generated questionnaires: 3–5 questions per rating group, the same rule as when they were generated.
        $questions = $draft->questions()->get();
        if ($questions->contains(fn ($q) => $q->source === 'ai' && $q->is_active)) {
            self::assertPerRatingCounts(self::perRatingCounts($questions));
        }
        DB::transaction(function () use ($draft) {
            $campaign = $draft->campaign;
            $campaign->versions()->where('status', 'published')->update(['status' => 'superseded']);
            $draft->update(['status' => 'published', 'published_at' => now()]);
            $campaign->forceFill(['active_questionnaire_version_id' => $draft->id])->save();
        });
    }

    private function assertDraft(QuestionnaireVersion $v): void
    {
        if ($v->status !== 'draft') {
            throw new \DomainException('Published questionnaire versions cannot be edited. Create a new draft.');
        }
    }

    public static function normalise(array $q): array
    {
        $type = $q['type'];
        $needsOptions = in_array($type, ['single_select', 'multi_select', 'dropdown'], true);
        $options = $needsOptions ? array_values(array_filter(array_map(fn ($o) => trim((string) $o), (array) ($q['options'] ?? [])))) : [];
        $maxText = Setting::int('questionnaire.max_text_chars', 500);

        return [
            'title' => trim($q['title']),
            'type' => $type,
            'options' => $options,
            'placeholder' => $q['placeholder'] ?? null,
            'help_text' => $q['help_text'] ?? null,
            'is_required' => (bool) ($q['is_required'] ?? false),
            'allow_other' => $needsOptions && (bool) ($q['allow_other'] ?? false),
            'allow_neutral' => in_array($type, ['like_dislike', 'yes_no'], true) && (bool) ($q['allow_neutral'] ?? false),
            'min_select' => $type === 'multi_select' ? ($q['min_select'] ?? null) : null,
            'max_select' => $type === 'multi_select' ? ($q['max_select'] ?? null) : null,
            'max_chars' => in_array($type, ['short_text', 'long_text'], true) ? min((int) ($q['max_chars'] ?? $maxText), $maxText) : null,
            'scale' => $type === 'star_rating' ? max(3, min(10, (int) ($q['scale'] ?? 5))) : 5,
            'is_active' => (bool) ($q['is_active'] ?? true),
            'show_for' => RatingFlow::normaliseShowFor($q['show_for'] ?? null),
        ];
    }
}
