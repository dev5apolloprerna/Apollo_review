<?php

namespace App\Services\Ai;

use App\Models\FeedbackSession;
use App\Models\Setting;

class ReviewGenerator
{
    public function __construct(private OpenAiClient $client) {}

    /** Back-compat: a single review (the first of the two options). */
    public function generate(FeedbackSession $session, bool $isRegeneration = false): string
    {
        return $this->generateOptions($session, $isRegeneration)[0];
    }

    /**
     * Two professional review drafts from ONE AI call (one allowance unit). The customer then sees three choices:
     *   Option 1 — AI, professional & concise
     *   Option 2 — AI, professional & more detailed
     *   Option 3 — write their own review
     *
     * The AI only receives the business's own questionnaire (the questions set in the business account for the
     * customer's star rating) and the customer's answers, in the questionnaire's order, plus the business name and
     * the service / product the customer picked. Works for every rating; the tone follows the stars.
     *
     * @return list<string> one or two usable reviews (never empty — throws instead)
     */
    public function generateOptions(FeedbackSession $session, bool $isRegeneration = false): array
    {
        $campaign = $session->campaign;
        $profile = $campaign->profile;
        $lengths = ['short' => '40-60 words', 'medium' => '60-100 words', 'long' => '100-150 words'];
        $length = $campaign->ai_settings['review_length'] ?? Setting::get('ai.review_length', 'medium');

        // Only the questions the business configured in its questionnaire, with the customer's selected answers,
        // numbered in the questionnaire's current order (sort_order). If the business re-orders its questions and
        // publishes, the review follows the new order.
        $responses = [];
        foreach ($this->selections($session) as $i => $s) {
            $responses[] = ['sequence' => $i + 1, 'question' => $s['question'], 'answer' => $s['answer']];
        }

        $business = [
            'business_name' => $profile->name,
            // Industry is given only so the AI uses the right vocabulary; it must not add facts from it.
            'industry_for_vocabulary_only' => $profile->industry?->name ?? $profile->custom_industry,
            // Chosen by the customer on step 2 of the review page (may be empty when they tapped Skip).
            'service_or_product_used' => $session->productService?->name,
        ];
        $bucket = $session->rating_bucket ?: 'good';
        $customer = [
            'overall_rating' => $session->overall_rating ? "{$session->overall_rating} out of {$session->overall_rating_max}" : null,
            'rating_group' => $bucket,
            'questionnaire_answers' => $responses,
            'overall_sentiment' => $session->sentiment ?? ['good' => 'positive', 'average' => 'neutral', 'poor' => 'negative'][$bucket],
        ];
        // Reviews are written for every rating; the tone always matches the stars the customer gave.
        $tone = [
            'good' => 'Positive and appreciative, without exaggeration.',
            'average' => 'Balanced: mention what was fine, then politely state what could be improved.',
            'poor' => 'Honest, calm and constructive: clearly state what went wrong, politely, without insults, threats or exaggeration.',
        ][$bucket] ?? 'Match the customer\'s sentiment.';
        $instructions = [
            'review_language' => config('apollo.supported_languages')[$session->language] ?? 'English',
            'review_length' => $lengths[$length] ?? $lengths['medium'],
            'cover_every_selected_answer' => true,
            'follow_question_sequence' => true,
            'tone' => $tone,
            'number_of_options' => 2,
        ];

        $schema = [
            'type' => 'object', 'additionalProperties' => false, 'required' => ['option_1', 'option_2'],
            'properties' => [
                'option_1' => ['type' => 'string'],
                'option_2' => ['type' => 'string'],
            ],
        ];

        $out = $this->client->structured(
            'review_generation',
            Prompts::get('review_generation'),
            'Instructions: '.json_encode($instructions, JSON_UNESCAPED_UNICODE)
            ."\n".Prompts::REVIEW_STYLE
            ."\nWrite TWO different professional review drafts the customer can choose between. Each one is a single well-structured paragraph"
            .' that reflects every answer in <customer_responses> (do not state star / emoji rating numbers).'
            ."\nIf service_or_product_used is given, name it naturally in the first or second sentence."
            ."\nSEQUENCE: mention the answers in exactly the same order as their \"sequence\" number in <customer_responses> (answer 1 first,"
            .' then answer 2, and so on) in BOTH options. Do not reorder, merge out of order or skip any answer.'
            ."\noption_1: professional and concise — clear, polished sentences in the lower part of the requested length."
            ."\noption_2: professional and more detailed — in the upper part of the requested length, with a different opening sentence and"
            .' different wording from option_1, but the same sequence of points.'
            ."\nBoth options must keep exactly the same facts and sentiment; only the wording and level of detail differ."
            ."\n<business_data>\n".json_encode($business, JSON_UNESCAPED_UNICODE)
            ."\n</business_data>\n<customer_responses>\n".json_encode($customer, JSON_UNESCAPED_UNICODE)."\n</customer_responses>",
            'review_draft_options',
            $schema,
            ['business_account_id' => $campaign->business_account_id, 'business_profile_id' => $profile->id,
                'review_campaign_id' => $campaign->id, 'is_regeneration' => $isRegeneration],
        );

        $reviews = [];
        foreach (['option_1', 'option_2'] as $key) {
            $text = self::clean((string) ($out[$key] ?? ''));
            if (mb_strlen($text) >= 15 && mb_strlen($text) <= 2000 && ! in_array($text, $reviews, true)) {
                $reviews[] = $text;
            }
        }
        if (! $reviews) {
            throw new AiException('invalid_output', 'The AI returned an unusable review.');
        }

        return $reviews;
    }

    /** Final tidy-up so what the customer sees is clean, professional text. */
    public static function clean(string $text): string
    {
        $text = trim(strip_tags($text));
        $text = preg_replace('/^(option\s*\d+\s*[:\-–]\s*)/iu', '', $text) ?? $text;              // "Option 1:" prefixes
        $text = preg_replace('/[\x{1F000}-\x{1FAFF}\x{2600}-\x{27BF}\x{FE0F}\x{200D}]/u', '', $text) ?? $text; // emojis
        $text = preg_replace('/#\w+/u', '', $text) ?? $text;                                         // hashtags
        $text = preg_replace('/!{2,}/u', '!', $text) ?? $text;                                       // "!!!"
        $text = preg_replace('/\s+/u', ' ', $text) ?? $text;
        $text = trim($text, " \t\n\r\0\x0B\"'“”‘’");

        return $text;
    }

    /**
     * Every question the customer answered, with the option(s) they selected, in questionnaire order.
     * "Other" is replaced by the customer's own text.
     *
     * @return list<array{question_id:int,question:string,type:string,answer:string,selected:list<string>,other:?string}>
     */
    public function selections(FeedbackSession $session): array
    {
        return $session->answers()->with('question')->get()
            ->filter(fn ($a) => $a->question)
            ->sortBy(fn ($a) => $a->question->sort_order)
            ->map(function ($a) {
                $q = $a->question;
                $other = $a->other_text ? trim($a->other_text) : null;
                $selected = array_map('strval', is_array($a->value) ? $a->value : [$a->value]);
                if ($other) {
                    $selected = array_map(fn ($v) => $v === 'Other' ? $other : $v, $selected);
                }
                $selected = array_values(array_filter($selected, fn ($v) => trim($v) !== ''));

                return [
                    'question_id' => $q->id,
                    'question' => $q->title,
                    'type' => $q->type,
                    'answer' => in_array($q->type, ['star_rating', 'emoji_rating'], true)
                        ? $this->humanAnswer($q->type, $a->value, (int) ($q->scale ?: 5))
                        : implode(', ', $selected),
                    'selected' => $selected,
                    'other' => $other,
                ];
            })
            ->values()->all();
    }

    private function humanAnswer(string $type, mixed $value, int $scale): string
    {
        return match ($type) {
            'star_rating' => "{$value} out of {$scale} stars",
            'emoji_rating' => ['1' => 'very dissatisfied', '2' => 'dissatisfied', '3' => 'neutral', '4' => 'satisfied', '5' => 'very satisfied'][(string) $value] ?? (string) $value,
            default => is_array($value) ? implode(', ', $value) : (string) $value,
        };
    }
}
