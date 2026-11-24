<?php

namespace App\Services\Questionnaire;

use App\Models\Question;
use App\Models\QuestionnaireVersion;
use App\Models\QuestionTemplate;
use App\Models\ReviewCampaign;
use App\Models\Setting;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Questionnaires are versioned. Customers edit a draft version; publishing freezes it and points the campaign at it.
 * Historical feedback answers keep referencing the exact question rows they were collected against.
 */
class QuestionnaireService
{
    public function newDraft(ReviewCampaign $campaign): QuestionnaireVersion
    {
        return DB::transaction(function () use ($campaign) {
            $next = (int) $campaign->versions()->lockForUpdate()->max('version') + 1;
            $draft = $campaign->versions()->create(['version' => $next, 'status' => 'draft']);
            if ($active = $campaign->activeVersion) {
                foreach ($active->questions as $q) {
                    $draft->questions()->create($q->only([
                        'title', 'type', 'options', 'placeholder', 'help_text', 'is_required', 'allow_other', 'allow_neutral',
                        'min_select', 'max_select', 'max_chars', 'scale', 'sort_order', 'is_active', 'source',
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
        DB::transaction(function () use ($draft, $questions, $source) {
            $draft->questions()->delete();
            foreach (array_values($questions) as $i => $q) {
                $draft->questions()->create(self::normalise($q) + ['sort_order' => $i + 1, 'source' => $source]);
            }
        });
    }

    public function applyTemplate(QuestionnaireVersion $draft, QuestionTemplate $template): void
    {
        $this->replaceDraftQuestions($draft, array_map(fn ($q) => [
            'title' => $q['question'] ?? $q['title'] ?? '', 'type' => $q['type'], 'options' => $q['options'] ?? [],
            'is_required' => $q['required'] ?? false, 'allow_other' => $q['allow_other'] ?? false,
        ], $template->questions), 'template');
    }

    public function saveQuestion(QuestionnaireVersion $draft, array $data, ?Question $question = null): Question
    {
        $this->assertDraft($draft);
        $max = Setting::int('questionnaire.max_questions', 8);
        if (! $question && $draft->questions()->count() >= $max) {
            throw ValidationException::withMessages(['title' => "A questionnaire can have at most {$max} questions."]);
        }
        $attrs = self::normalise($data);
        if ($question) {
            abort_unless($question->questionnaire_version_id === $draft->id, 404);
            $question->update($attrs);

            return $question;
        }

        return $draft->questions()->create($attrs + ['sort_order' => (int) $draft->questions()->max('sort_order') + 1, 'source' => 'manual']);
    }

    /** @param int[] $orderedIds */
    public function reorder(QuestionnaireVersion $draft, array $orderedIds): void
    {
        $this->assertDraft($draft);
        DB::transaction(function () use ($draft, $orderedIds) {
            foreach (array_values($orderedIds) as $i => $id) {
                $draft->questions()->whereKey($id)->update(['sort_order' => $i + 1]);
            }
        });
    }

    public function publish(QuestionnaireVersion $draft): void
    {
        $this->assertDraft($draft);
        $active = $draft->questions()->where('is_active', true)->count();
        $min = Setting::int('questionnaire.min_questions', 1);
        if ($active < $min) {
            throw ValidationException::withMessages(['questions' => "Add at least {$min} active question(s) before publishing."]);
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
        ];
    }
}
