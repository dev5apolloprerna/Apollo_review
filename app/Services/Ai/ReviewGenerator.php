<?php

namespace App\Services\Ai;

use App\Models\BusinessProfile;
use App\Models\FeedbackSession;
use App\Models\ReviewCampaign;
use App\Models\Setting;

class ReviewGenerator
{
    public function __construct(private OpenAiClient $client) {}

    /** Back-compat: a single review (the first of the two options). */
    public function generate(FeedbackSession $session, bool $isRegeneration = false): string
    {
        return $this->generateOptions($session, $isRegeneration)[0];
    }

    /** Ways to open a review — one is picked at random per request so drafts never all start the same way. */
    public const OPENING_STYLES = [
        'start with the overall feeling about the visit in a short, natural sentence',
        'start with the reason for the visit (the service or product used), then how it went',
        'start with the one thing that stood out most',
        'start with a short, casual remark like a regular customer would make',
        'start with when / why they chose this business, kept short and general (no invented details)',
        'start directly with what the staff or team did well (or not well, for low ratings)',
    ];

    /** Writing voices — also picked at random, so two customers with the same answers still get different reviews. */
    public const VOICES = [
        'warm and conversational',
        'calm, matter-of-fact and clear',
        'friendly and to the point',
        'thoughtful and detailed',
        'simple, everyday language',
    ];

    /**
     * Two review drafts from ONE AI call (one allowance unit). The customer then sees three choices:
     *   Option 1 — AI, short Google review
     *   Option 2 — AI, more detailed Google review
     *   Option 3 — write their own review
     *
     * The drafts read like real Google reviews: written in the customer's voice, organised naturally (impression →
     * highlights → concerns → closing) and NOT in the order of the questions. They name the business, fit its
     * category, and thank the business owner / main person by name (from the business profile) where it fits.
     * Every request gets a random opening style and voice, and regenerations are told what was already written.
     * Facts come only from the business's own questions and the customer's answers.
     *
     * @return list<string> one or two usable reviews (never empty — throws instead)
     */
    public function generateOptions(FeedbackSession $session, bool $isRegeneration = false): array
    {
        $campaign = $session->campaign;
        $bucket = $session->rating_bucket ?: 'good';

        return $this->generateFor($campaign->profile, $campaign, $this->selections($session), [
            'bucket' => $bucket,
            'rating' => $session->overall_rating ? "{$session->overall_rating} out of {$session->overall_rating_max}" : null,
            'sentiment' => $session->sentiment ?? ['good' => 'positive', 'average' => 'neutral', 'poor' => 'negative'][$bucket] ?? 'positive',
            'item' => $session->productService?->name,
            'language' => $session->language,
            'comments' => $session->additional_comments,
            'previous' => $isRegeneration ? $session->drafts()->latest('id')->take(4)->pluck('content')->all() : [],
        ], $isRegeneration);
    }

    /**
     * The same two drafts for any set of answers — also used by the owner's setup preview (no feedback session).
     *
     * @param  list<array{question:string,type:string,answer:string,selected:list<string>}>  $selections
     * @param  array{bucket?:string,rating?:?string,sentiment?:?string,item?:?string,language?:?string,comments?:?string,previous?:list<string>}  $c
     * @return list<string>
     */
    public function generateFor(BusinessProfile $profile, ReviewCampaign $campaign, array $selections, array $c, bool $isRegeneration = false): array
    {
        $lengths = ['short' => '40-70 words', 'medium' => '60-110 words', 'long' => '100-160 words'];
        $length = $campaign->ai_settings['review_length'] ?? Setting::get('ai.review_length', 'medium');
        $bucket = $c['bucket'] ?? 'good';

        // The answers are facts to weave in — not an outline. Empty / meaningless answers ("nothing", "no", "na") are
        // dropped, and the order is shuffled so the review never walks through the questionnaire question by question.
        $points = [];
        foreach ($selections as $sel) {
            if (in_array($sel['type'], ['star_rating', 'emoji_rating'], true) && $sel['question'] === \App\Services\Questionnaire\QuestionnaireService::RATING_QUESTION) {
                continue; // the overall rating is given separately
            }
            $answer = in_array($sel['type'], ['short_text', 'long_text'], true) && ! self::meaningful($sel['answer']) ? '' : trim($sel['answer']);
            if ($answer !== '') {
                $points[] = ['asked' => $sel['question'], 'customer_answer' => $answer];
            }
        }
        shuffle($points);

        $business = [
            'business_name' => $profile->name,
            'business_category' => $profile->category ?: ($profile->industry?->name ?? $profile->custom_industry),
            'industry' => $profile->industry?->name ?? $profile->custom_industry,
            'city' => $profile->city,
            'owner_or_main_person' => self::ownerName($profile),
            // Chosen by the customer on step 2 of the review page (may be empty when they tapped Skip).
            'service_or_product_used' => $c['item'] ?? null,
        ];
        $customer = [
            'overall_rating' => $c['rating'] ?? null,
            'rating_group' => $bucket,
            'overall_sentiment' => $c['sentiment'] ?? 'positive',
            'answers' => $points,
            'extra_comments' => self::meaningful((string) ($c['comments'] ?? '')) ? mb_substr((string) $c['comments'], 0, 600) : null,
        ];
        $tone = [
            'good' => 'Positive and genuine, appreciative without exaggeration.',
            'average' => 'Balanced: what was fine, then politely what could be better.',
            'poor' => 'Honest, calm and constructive: clearly say what went wrong, politely, without insults, threats or exaggeration.',
        ][$bucket] ?? 'Match the customer\'s sentiment.';
        $styles = self::OPENING_STYLES;
        shuffle($styles);
        $voices = self::VOICES;
        shuffle($voices);
        $instructions = [
            'review_language' => config('apollo.supported_languages')[$c['language'] ?? 'en'] ?? 'English',
            'review_length' => $lengths[$length] ?? $lengths['medium'],
            'tone' => $tone,
            'option_1_style' => ['voice' => $voices[0], 'opening' => $styles[0]],
            'option_2_style' => ['voice' => $voices[1], 'opening' => $styles[1]],
            'number_of_options' => 2,
        ];
        $previous = array_map(fn ($t) => mb_substr((string) $t, 0, 400), array_slice($c['previous'] ?? [], 0, 4));
        $owner = $business['owner_or_main_person'];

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
            ."\nWrite TWO different Google reviews this customer could post. They must read like a real person wrote them, not like a form."
            ."\nORDER: do NOT follow the order of <answers> and never go question by question. Organise it like a natural Google review:"
            .' overall impression → what stood out (group related answers together) → anything that could be better (if any) → a short closing line.'
            ."\nCOVER: reflect every customer_answer (and extra_comments) in your own words, as complete, grammatical sentences."
            .' Turn short options into natural phrases (e.g. "Helpful" → "the staff were really helpful", "Pricing" → "the charges were fair",'
            .' "Speed" → "everything was done quickly"). Never copy the question text and never list options with commas.'
            ."\nBUSINESS: mention business_name once, naturally. Use wording that fits business_category / industry (e.g. a dental clinic:"
            .' \"the doctor\", \"treatment\"; a restaurant: \"food\", \"service\"). If service_or_product_used is given, mention it naturally once.'
            .($owner
                ? "\nOWNER: mention {$owner} once, naturally — e.g. thanking them or the team (positive), or asking them to look into it (low ratings)."
                  .' Use the name exactly as given; do not invent titles or other staff names.'
                : "\nOWNER: no owner name is given — refer to \"the team\" or \"the staff\" instead; never invent a name.")
            ."\nUNIQUE: follow option_1_style and option_2_style. The two options must have different openings, different sentence structure"
            .' and different wording, but the same facts and sentiment. Avoid stock phrases such as "I recently visited", "overall experience",'
            .' "highly recommended", "top-notch", "a must-visit". Do not sign the review with any name.'
            ."\noption_1: a short Google review in one paragraph, in the lower part of review_length."
            ."\noption_2: a fuller Google review in the upper part of review_length; it may use two short paragraphs separated by a blank line."
            .($previous ? "\nThese drafts were already shown — write NEW ones with different openings and wording:\n<previous_drafts>\n".json_encode($previous, JSON_UNESCAPED_UNICODE)."\n</previous_drafts>" : '')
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

    /** Owner / main person of the business: the profile's owner name, otherwise the account owner's name. */
    public static function ownerName(?BusinessProfile $profile): ?string
    {
        $name = trim((string) ($profile?->owner_name ?: $profile?->businessAccount?->owner?->name));

        return $name !== '' ? mb_substr(strip_tags($name), 0, 120) : null;
    }

    /** False for empty or meaningless text answers such as "nothing", "no", "na", "-", "ok". */
    public static function meaningful(?string $text): bool
    {
        $t = mb_strtolower(trim(preg_replace('/[^\p{L}\p{N}\s]/u', ' ', (string) $text) ?? ''));
        $t = trim(preg_replace('/\s+/u', ' ', $t) ?? '');

        return $t !== '' && mb_strlen($t) >= 3 && ! in_array($t, [
            'nothing', 'no', 'none', 'na', 'n a', 'nil', 'not', 'ok', 'okay', 'nope', 'no comment', 'no comments', 'nothing much',
            'nothing else', 'all good', 'good', 'fine', 'nothing to say', 'no issues', 'no issue', 'not applicable', 'yes', 'test',
        ], true);
    }

    /**
     * Turn the owner's preview answers (QR page format, keyed by question id) into selections like selections().
     *
     * @param  iterable<\App\Models\Question>  $questions
     * @return list<array{question_id:int,question:string,type:string,answer:string,selected:list<string>,other:?string}>
     */
    public function selectionsFromAnswers(iterable $questions, array $answers): array
    {
        $out = [];
        foreach ($questions as $q) {
            $raw = $answers[$q->id] ?? ($answers[(string) $q->id] ?? null);
            [$value, $other] = \App\Services\PublicReviewService::unpackAnswer($raw, $q->type === 'multi_select');
            $selected = array_map('strval', array_filter(is_array($value) ? $value : [$value], fn ($v) => $v !== null && trim((string) $v) !== ''));
            $other = $other ? mb_substr(strip_tags(trim($other)), 0, 200) : null;
            $selected = array_values(array_map(fn ($v) => in_array($v, ['__other', 'Other'], true) ? (string) $other : $v, $selected));
            $selected = array_values(array_filter($selected, fn ($v) => trim($v) !== ''));
            if (! $selected) {
                continue;
            }
            $out[] = [
                'question_id' => $q->id, 'question' => $q->title, 'type' => $q->type,
                'answer' => in_array($q->type, ['star_rating', 'emoji_rating'], true) ? $this->humanAnswer($q->type, $selected[0], (int) ($q->scale ?: 5)) : implode(', ', array_map(fn ($v) => mb_substr($v, 0, 300), $selected)),
                'selected' => $selected, 'other' => $other,
            ];
        }

        return $out;
    }

    /** Final tidy-up so what the customer sees is clean, professional text. */
    public static function clean(string $text): string
    {
        $text = trim(strip_tags($text));
        $text = preg_replace('/^(option\s*\d+\s*[:\-–]\s*)/iu', '', $text) ?? $text;              // "Option 1:" prefixes
        $text = preg_replace('/[\x{1F000}-\x{1FAFF}\x{2600}-\x{27BF}\x{FE0F}\x{200D}]/u', '', $text) ?? $text; // emojis
        $text = preg_replace('/#\w+/u', '', $text) ?? $text;                                         // hashtags
        $text = preg_replace('/!{2,}/u', '!', $text) ?? $text;                                       // "!!!"
        // Keep paragraph breaks and the sign-off line; tidy all other whitespace.
        $text = str_replace(["\r\n", "\r"], "\n", $text);
        $text = preg_replace('/[^\S\n]+/u', ' ', $text) ?? $text;
        $text = preg_replace('/ *\n */u', "\n", $text) ?? $text;
        $text = preg_replace('/\n{3,}/u', "\n\n", $text) ?? $text;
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
