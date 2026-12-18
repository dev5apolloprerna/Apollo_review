<?php

namespace App\Services\Ai;

use App\Models\BusinessProfile;
use App\Models\QuestionTemplate;
use App\Models\Setting;
use App\Services\Questionnaire\QuestionnaireService;
use App\Services\Questionnaire\RecommendedQuestions;
use App\Services\Questionnaire\TemplateSelector;
use Illuminate\Support\Facades\Cache;

/**
 * Generates a rating-based questionnaire once (at setup); results are saved and reused, never generated per QR scan.
 *
 * Questions per rating group: always at least 3 and at most 5 (MIN_PER_RATING / MAX_PER_RATING), checked here when
 * the AI answers, again when the questions are saved/published (QuestionnaireService) and when they are shown
 * on the public review page (RatingFlow::capAiFollowUps).
 *
 * Output order (this becomes the sort_order the customer sees and the order the AI review follows):
 *   1. "How would you rate your overall experience?" — 5-star rating (decides the follow-up questions)
 *   2. Questions + answer options for a GOOD rating   (4–5★)  → show_for = ['good']
 *   3. Questions + answer options for an AVERAGE rating (3★)  → show_for = ['average']
 *   4. Questions + answer options for a POOR rating   (1–2★)  → show_for = ['poor']
 * The business can edit, re-order and publish them in Questions & Rating Flow.
 *
 * Template integration: when the business's category / service has a review template (the one on the draft, or the
 * Admin default), its questions are sent as reference_questions so the AI keeps the approved coverage and tailors
 * the wording to this business instead of starting from nothing.
 */
class QuestionGenerator
{
    public const RATING_QUESTION = QuestionnaireService::RATING_QUESTION;

    public const MIN_PER_RATING = 3;

    public const MAX_PER_RATING = 5;

    /** How many questions per rating group to ask the AI for: $requested (or the Admin setting) kept within 3–5. */
    public static function perRating(?int $requested = null): int
    {
        $n = $requested ?: Setting::int('questionnaire.ai_questions_per_rating', 4);

        return max(self::MIN_PER_RATING, min(self::MAX_PER_RATING, $n));
    }

    public function __construct(private OpenAiClient $client, private TemplateSelector $templates) {}

    /** AI question generation can be used right now (switched on in Admin → AI Management and an API key is set). */
    public function available(): bool
    {
        return $this->client->isConfigured();
    }

    /** AI question generations this business has used this month (its own and its reseller's together), and the limit. */
    public function usage(int $businessAccountId): array
    {
        return [(int) Cache::get(self::usageKey($businessAccountId), 0), Setting::int('ai.question_generations_per_month', 10)];
    }

    public function countUse(int $businessAccountId): void
    {
        Cache::put(self::usageKey($businessAccountId), $this->usage($businessAccountId)[0] + 1, now()->endOfMonth());
    }

    private static function usageKey(int $businessAccountId): string
    {
        return "qgen:{$businessAccountId}:".now()->format('Ym');
    }

    /**
     * @param  int|null  $count  questions per rating group (kept within 3–5; default: Admin setting, 4)
     * @param  QuestionTemplate|null  $reference  template to build on; defaults to the business's default template
     * @return array<int,array<string,mixed>> validated question definitions (rating question first)
     */
    public function generate(BusinessProfile $profile, ?int $count = null, ?string $language = null, ?QuestionTemplate $reference = null): array
    {
        $perRating = self::perRating($count);
        $min = self::MIN_PER_RATING;
        $max = self::MAX_PER_RATING;
        $language ??= $profile->preferred_language;
        $types = array_values(array_diff(config('apollo.question_types'), ['star_rating', 'emoji_rating']));
        $reference ??= $this->templates->defaultFor($profile);

        $data = [
            'business_name' => $profile->name,
            'industry' => $profile->industry?->name ?? $profile->custom_industry,
            'industry_context' => $profile->industry?->ai_context,
            'business_category' => $profile->category,
            'business_description' => mb_substr((string) $profile->description, 0, 1000),
            'city' => $profile->city,
            'products_and_services' => $profile->productsServices()->where('is_active', true)->pluck('name')->take(30)->all(),
            'preferred_language' => config('apollo.supported_languages')[$language] ?? 'English',
            'questions_per_rating_group' => $perRating,
            'min_questions_per_rating_group' => $min,
            'max_questions_per_rating_group' => $max,
            'supported_question_types' => $types,
        ];
        if ($ref = self::referenceQuestions($reference)) {
            $data['reference_questions'] = $ref;
        } else {
            // No approved template for this category: give typical topics for this kind of business as a starting point.
            $data['typical_topics_for_this_kind_of_business'] = RecommendedQuestions::topics($profile);
        }

        $schema = [
            'type' => 'object',
            'additionalProperties' => false,
            'required' => ['industry', 'questions'],
            'properties' => [
                'industry' => ['type' => 'string'],
                'questions' => [
                    'type' => 'array',
                    'items' => [
                        'type' => 'object',
                        'additionalProperties' => false,
                        'required' => ['rating_group', 'question', 'type', 'options', 'required', 'allow_other'],
                        'properties' => [
                            'rating_group' => ['type' => 'string', 'enum' => ['good', 'average', 'poor']],
                            'question' => ['type' => 'string'],
                            'type' => ['type' => 'string', 'enum' => $types],
                            'options' => ['type' => 'array', 'items' => ['type' => 'string']],
                            'required' => ['type' => 'boolean'],
                            'allow_other' => ['type' => 'boolean'],
                        ],
                    ],
                ],
            ],
        ];

        $instructions = "The customer first gives an overall 1–5 star rating (this question is added automatically — do NOT create a rating question)."
            ."\nThen create exactly {$perRating} follow-up questions for EACH rating_group, in this order: good (4–5 stars), average (3 stars), poor (1–2 stars)."
            ."\nSTRICT LIMIT: every rating_group must have at least {$min} and at most {$max} questions. Never fewer than {$min}, never more than {$max}."
            ."\n- good: what the customer liked (e.g. staff, quality, speed, value, specific services) — these answers are used to write their review."
            ."\n- average: what would have made the experience better."
            ."\n- poor: what went wrong, so the owner can fix it."
            ."\nPrefer multi_select or single_select with 4–6 short, specific answer options (2–5 words each). Do not include \"Other\" as an option; set allow_other instead."
            ."\nBUSINESS-SPECIFIC: every question and option must fit THIS business — its industry, business_category, description and"
            .' products_and_services. Use the words customers of this kind of business really use (e.g. a dental clinic: "painless treatment",'
            .' "doctor explained clearly"; a restaurant: "tasty food", "quick service"; a car service centre: "vehicle delivered on time").'
            .' Where it helps, name the actual products / services in the options. Avoid vague, one-size-fits-all options such as'
            .' "Overall experience" or "Good service" when a specific option is possible.'
            ."\nThe good, average and poor questions must each cover different, relevant aspects; do not repeat the same question with other words."
            .(isset($data['typical_topics_for_this_kind_of_business'])
                ? "\ntypical_topics_for_this_kind_of_business lists common topics per rating group; adapt them to this business rather than copying them blindly."
                : '')
            .(isset($data['reference_questions'])
                ? "\nreference_questions is the approved review template for this business category / service. Cover the same topics and keep its rating groups, but tailor the wording and answer options to this business's products and services. Do not copy questions that do not fit."
                : '')
            ."\nWrite everything in the preferred language.";

        $prompt = $instructions."\n<business_data>\n".json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)."\n</business_data>";
        // One more try when the answer breaks the 3–5 rule (e.g. a group came back with 2 usable questions).
        for ($attempt = 1; ; $attempt++) {
            $result = $this->client->structured(
                'question_generation',
                Prompts::get('question_generation'),
                $prompt,
                'questionnaire',
                $schema,
                // A whole questionnaire is much longer than one review (most of all in Hindi and Gujarati): the review limit would cut it off.
                ['business_account_id' => $profile->business_account_id, 'business_profile_id' => $profile->id, 'min_output_tokens' => 4000, 'min_timeout' => 60],
            );
            try {
                $questions = self::validate($result['questions'] ?? [], $max);
                self::assertPerRating($questions);
                break;
            } catch (AiException $e) {
                if ($attempt >= 2) {
                    throw $e;
                }
                $prompt .= "\n\nYour previous answer was not accepted: {$e->getMessage()} Return {$perRating} questions (at least {$min}, at most {$max}) for EACH of good, average and poor.";
            }
        }
        // Group in a fixed order: good → average → poor (stable within each group).
        $rank = ['good' => 0, 'average' => 1, 'poor' => 2];
        usort($questions, fn ($a, $b) => ($rank[$a['show_for'][0] ?? 'good'] ?? 0) <=> ($rank[$b['show_for'][0] ?? 'good'] ?? 0));

        // The overall star rating always comes first: it decides which follow-up questions are asked.
        array_unshift($questions, [
            'title' => self::RATING_QUESTION, 'type' => 'star_rating', 'scale' => 5, 'options' => [],
            'is_required' => true, 'allow_other' => false, 'show_for' => null,
        ]);

        return $questions;
    }

    /** Compact, data-only view of a template's follow-up questions (rating questions are left out; at most 12). */
    public static function referenceQuestions(?QuestionTemplate $template): array
    {
        if (! $template) {
            return [];
        }
        $out = [];
        foreach ((array) $template->questions as $q) {
            $type = $q['type'] ?? null;
            $title = trim(strip_tags((string) ($q['question'] ?? $q['title'] ?? '')));
            if ($title === '' || in_array($type, ['star_rating', 'emoji_rating'], true)) {
                continue;
            }
            $out[] = array_filter([
                'question' => mb_substr($title, 0, 300), 'type' => $type,
                'options' => array_slice(array_map(fn ($o) => mb_substr((string) $o, 0, 120), (array) ($q['options'] ?? [])), 0, 12),
                'rating_groups' => $q['show_for'] ?? null,
            ], fn ($v) => $v !== null && $v !== []);
            if (count($out) >= 12) {
                break;
            }
        }

        return $out;
    }

    /**
     * Server-side validation of AI output: types, option counts, lengths, rating group, and at most $perRatingMax
     * questions per rating group (extra ones are dropped). Questions without a valid rating group are dropped too:
     * every AI follow-up question belongs to exactly one group.
     */
    public static function validate(array $questions, int $perRatingMax = self::MAX_PER_RATING): array
    {
        $perGroup = ['good' => 0, 'average' => 0, 'poor' => 0];
        $types = config('apollo.question_types');
        $needsOptions = ['single_select', 'multi_select', 'dropdown'];
        $clean = [];
        foreach ($questions as $q) {
            $title = trim(strip_tags((string) ($q['question'] ?? '')));
            $type = $q['type'] ?? null;
            if ($title === '' || mb_strlen($title) > 300 || ! in_array($type, $types, true) || in_array($type, ['star_rating', 'emoji_rating'], true)) {
                continue; // the overall rating question is added by generate(); extra rating questions would confuse the flow
            }
            $options = array_values(array_unique(array_filter(array_map(
                fn ($o) => mb_substr(trim(strip_tags((string) $o)), 0, 120), (array) ($q['options'] ?? [])
            ))));
            $allowOther = (bool) ($q['allow_other'] ?? false);
            // "Other" is handled by the allow_other flag, not a literal option.
            $withoutOther = array_values(array_filter($options, fn ($o) => mb_strtolower($o) !== 'other'));
            if (count($withoutOther) !== count($options)) {
                $allowOther = true;
            }
            $options = $withoutOther;
            if (in_array($type, $needsOptions, true) && count($options) < 2) {
                continue;
            }
            $group = $q['rating_group'] ?? null;
            if (! isset($perGroup[$group]) || $perGroup[$group] >= $perRatingMax) {
                continue;
            }
            $perGroup[$group]++;
            $clean[] = [
                'title' => $title,
                'type' => $type,
                'options' => in_array($type, $needsOptions, true) ? array_slice($options, 0, 12) : [],
                'is_required' => (bool) ($q['required'] ?? false),
                'allow_other' => in_array($type, $needsOptions, true) && $allowOther,
                'show_for' => [$group],
            ];
        }
        if (! $clean) {
            throw new AiException('invalid_output', 'The AI did not return any usable questions.');
        }

        return $clean;
    }

    /** Every rating group must have 3–5 questions. Throws with a readable reason otherwise. */
    public static function assertPerRating(array $questions): void
    {
        foreach (self::countPerRating($questions) as $group => $n) {
            if ($n < self::MIN_PER_RATING || $n > self::MAX_PER_RATING) {
                throw new AiException('invalid_output', sprintf('The AI returned %d question(s) for the %s rating; %d to %d are needed.',
                    $n, \App\Support\RatingFlow::describe($group), self::MIN_PER_RATING, self::MAX_PER_RATING));
            }
        }
    }

    /** @return array{good:int,average:int,poor:int} */
    public static function countPerRating(array $questions): array
    {
        $out = ['good' => 0, 'average' => 0, 'poor' => 0];
        foreach ($questions as $q) {
            foreach ((array) ($q['show_for'] ?? []) as $g) {
                if (isset($out[$g])) {
                    $out[$g]++;
                }
            }
        }

        return $out;
    }
}
