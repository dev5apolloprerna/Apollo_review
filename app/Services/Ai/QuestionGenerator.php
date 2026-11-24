<?php

namespace App\Services\Ai;

use App\Models\BusinessProfile;
use App\Models\Setting;

class QuestionGenerator
{
    public function __construct(private OpenAiClient $client) {}

    /**
     * Generates questions once (at setup); results are saved and reused, never generated per QR scan.
     *
     * @return array<int,array<string,mixed>> validated question definitions
     */
    public function generate(BusinessProfile $profile, ?int $count = null, ?string $language = null): array
    {
        $min = Setting::int('questionnaire.min_questions', 3);
        $max = Setting::int('questionnaire.max_questions', 8);
        $count = max($min, min($max, $count ?? Setting::int('questionnaire.default_questions', 5)));
        $language ??= $profile->preferred_language;
        $types = config('apollo.question_types');

        $data = [
            'industry' => $profile->industry?->name ?? $profile->custom_industry,
            'industry_context' => $profile->industry?->ai_context,
            'business_category' => $profile->category,
            'business_description' => mb_substr((string) $profile->description, 0, 1000),
            'products_and_services' => $profile->productsServices()->where('is_active', true)->pluck('name')->take(30)->all(),
            'preferred_language' => config('apollo.supported_languages')[$language] ?? 'English',
            'question_count' => $count,
            'supported_question_types' => $types,
        ];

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
                        'required' => ['question', 'type', 'options', 'required', 'allow_other'],
                        'properties' => [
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

        $result = $this->client->structured(
            'question_generation',
            Prompts::get('question_generation'),
            "<business_data>\n".json_encode($data, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT)."\n</business_data>",
            'questionnaire',
            $schema,
            ['business_account_id' => $profile->business_account_id, 'business_profile_id' => $profile->id],
        );

        return self::validate($result['questions'] ?? [], $count);
    }

    /** Server-side validation of AI output: types, option counts, lengths, limits. */
    public static function validate(array $questions, int $limit): array
    {
        $types = config('apollo.question_types');
        $needsOptions = ['single_select', 'multi_select', 'dropdown'];
        $clean = [];
        foreach ($questions as $q) {
            $title = trim(strip_tags((string) ($q['question'] ?? '')));
            $type = $q['type'] ?? null;
            if ($title === '' || mb_strlen($title) > 300 || ! in_array($type, $types, true)) {
                continue;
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
            $clean[] = [
                'title' => $title,
                'type' => $type,
                'options' => in_array($type, $needsOptions, true) ? array_slice($options, 0, 12) : [],
                'is_required' => (bool) ($q['required'] ?? false),
                'allow_other' => in_array($type, $needsOptions, true) && $allowOther,
            ];
            if (count($clean) >= $limit) {
                break;
            }
        }
        if (! $clean) {
            throw new AiException('invalid_output', 'The AI did not return any usable questions.');
        }

        return $clean;
    }
}
