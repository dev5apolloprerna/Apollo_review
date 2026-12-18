<?php

namespace App\Services;

use App\Models\FeedbackSession;
use App\Models\Question;
use App\Models\ReviewCampaign;
use App\Models\ReviewDraft;
use App\Models\ReviewEvent;
use App\Models\Setting;
use App\Services\Ai\AiAllowanceService;
use App\Services\Ai\AiException;
use App\Services\Ai\AllowanceExhaustedException;
use App\Services\Ai\ReviewGenerator;
use App\Services\Subscription\EntitlementService;
use App\Services\Subscription\TrialService;
use App\Support\RatingFlow;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * End-customer flow: star rating → service / product → the questions the business set up for that rating
 * (business account → Questions & Rating Flow). For EVERY rating the customer gets three choices:
 * Option 1 (AI, concise), Option 2 (AI, detailed) and Option 3 (write their own). Only 4–5★ see the Google button.
 */
class PublicReviewService
{
    public function __construct(
        private EntitlementService $entitlements,
        private AiAllowanceService $allowance,
        private ReviewGenerator $generator,
        private TrialService $trials,
    ) {}

    public function event(ReviewCampaign $campaign, string $type, ?FeedbackSession $session = null): void
    {
        ReviewEvent::create(['review_campaign_id' => $campaign->id, 'feedback_session_id' => $session?->id, 'type' => $type, 'event_date' => now()->toDateString()]);
    }

    public function start(ReviewCampaign $campaign, string $language, ?int $productServiceId, string $ip, ?\App\Models\WhatsappMessage $whatsapp = null): FeedbackSession
    {
        if ($productServiceId && ! $campaign->productsServices()->whereKey($productServiceId)->exists()) {
            $productServiceId = null;
        }
        $session = FeedbackSession::create([
            'uuid' => (string) Str::uuid(),
            'review_campaign_id' => $campaign->id,
            'questionnaire_version_id' => $campaign->active_questionnaire_version_id,
            'business_products_service_id' => $productServiceId,
            'language' => array_key_exists($language, config('apollo.supported_languages')) ? $language : 'en',
            'ip_hash' => hash('sha256', $ip.config('app.key')),
            'started_at' => now(),
            // Started from a WhatsApp review link (GUID already checked against this campaign).
            'whatsapp_message_id' => $whatsapp && (int) $whatsapp->review_campaign_id === (int) $campaign->id ? $whatsapp->id : null,
        ]);
        $this->event($campaign, 'started', $session);

        return $session;
    }

    /** @param array<int|string,mixed> $answers keyed by question id */
    public function submit(FeedbackSession $session, array $answers, ?string $comments, ?int $productServiceId = null, ?string $customerName = null): void
    {
        if ($session->completed_at) {
            // Double tap / retry after a slow network: the answers are already saved, so this is not an error.
            return;
        }
        // Step 2 choice: keep the service / product the customer finally selected (only one of this campaign's items).
        if ($productServiceId !== null && $productServiceId !== $session->business_products_service_id
            && $session->campaign->productsServices()->whereKey($productServiceId)->exists()) {
            $session->update(['business_products_service_id' => $productServiceId]);
            $session->unsetRelation('productService');
        }
        $questions = RatingFlow::capAiFollowUps(Question::where('questionnaire_version_id', $session->questionnaire_version_id)->where('is_active', true)->orderBy('sort_order')->get());
        // Rating-based flow: the overall rating decides which follow-up questions were asked.
        $driver = RatingFlow::driver($questions);
        [$overall, $bucket] = RatingFlow::evaluate($driver, $driver ? ($answers[$driver->id] ?? null) : null);
        $errors = [];
        $clean = [];
        foreach ($questions as $q) {
            if (! RatingFlow::visible($q, $bucket, $driver)) {
                continue; // not asked to this customer: not required, and any stray answer is ignored
            }
            [$value, $other] = self::unpackAnswer($answers[$q->id] ?? ($answers[(string) $q->id] ?? null), $q->type === 'multi_select');
            [$ok, $normalised, $msg, $otherText] = $this->validateAnswer($q, $value, $other);
            if (! $ok) {
                $errors["answers.{$q->id}"] = $msg;

                continue;
            }
            if ($normalised !== null) {
                $clean[] = ['question_id' => $q->id, 'value' => $normalised, 'other_text' => $otherText ? mb_substr(strip_tags($otherText), 0, 300) : null];
            }
        }
        if ($errors) {
            throw ValidationException::withMessages($errors);
        }
        foreach ($clean as $row) {
            $session->answers()->create($row);
        }
        [$score, $label] = $this->sentiment($questions, $clean);
        $session->update([
            'customer_name' => self::cleanName($customerName),
            'additional_comments' => $comments ? mb_substr(strip_tags($comments), 0, Setting::int('ai.max_comment_chars', 600)) : null,
            'sentiment_score' => $score, 'sentiment' => $label, 'completed_at' => now(),
            'overall_rating' => $overall, 'overall_rating_max' => $overall ? RatingFlow::max($driver) : null, 'rating_bucket' => $bucket,
        ]);
        $this->event($session->campaign, 'completed', $session);
        // WhatsApp review tracking: only a submitted review completes the link, and only once.
        if ($session->whatsapp_message_id) {
            \App\Models\WhatsappMessage::find($session->whatsapp_message_id)?->markReviewSubmitted($session);
        }
    }

    /** The end customer's name as typed on the QR page (optional): plain text, at most 80 characters. */
    public static function cleanName(?string $name): ?string
    {
        $name = trim(preg_replace('/\s+/u', ' ', strip_tags((string) $name)) ?? '');

        return $name === '' ? null : mb_substr($name, 0, 80);
    }

    /**
     * Accepts every shape a browser may send — {value, other}, a bare value, nested lists — and returns
     * [value, other]: a flat list of strings for multi-select, otherwise one scalar. Never lets an array reach string code.
     *
     * @return array{0:mixed,1:?string}
     */
    public static function unpackAnswer(mixed $raw, bool $multi): array
    {
        $other = null;
        $value = $raw;
        if (is_array($raw) && (array_key_exists('value', $raw) || array_key_exists('other', $raw))) {
            $value = $raw['value'] ?? null;
            $o = $raw['other'] ?? null;
            $other = is_scalar($o) ? (string) $o : null;
        }
        $scalars = [];
        if (is_array($value)) {
            array_walk_recursive($value, function ($v) use (&$scalars) {
                if (is_scalar($v) && ! is_bool($v) && (string) $v !== '') {
                    $scalars[] = $v;
                }
            });
        } elseif (is_scalar($value) && ! is_bool($value) && (string) $value !== '') {
            $scalars = [$value];
        }
        if ($multi) {
            return [array_values(array_unique(array_map('strval', $scalars))), $other];
        }

        return [$scalars[0] ?? null, $other];
    }

    /**
     * Comparison key for an option: case-insensitive, trimmed, whitespace collapsed, invisible characters removed.
     * Options typed by owners / generated by AI often carry stray spaces, NBSPs or zero-width characters that the
     * request middleware (TrimStrings) strips from the customer's answer, which made exact matching fail.
     */
    public static function optionKey(mixed $v): string
    {
        $s = (string) $v;
        if (class_exists(\Normalizer::class)) {
            $s = \Normalizer::normalize($s, \Normalizer::FORM_C) ?: $s;
        }
        $s = preg_replace('/[\x{200B}-\x{200D}\x{2060}\x{FEFF}]/u', '', $s) ?? $s;
        $s = preg_replace('/[\s\x{00A0}\x{202F}]+/u', ' ', $s) ?? $s;

        return mb_strtolower(trim($s));
    }

    /** Finds the stored option the customer picked; returns the canonical option or null. */
    private static function matchOption(mixed $value, array $opts): mixed
    {
        $key = self::optionKey($value);
        foreach ($opts as $o) {
            if (self::optionKey($o) === $key) {
                return $o;
            }
        }

        return null;
    }

    /**
     * Customers must never get stuck on the public page. A recognised option is stored as the owner's exact option;
     * "Other" is accepted even with empty text; anything unrecognised (stale/cached page, edited options, odd
     * characters) is kept as the customer's own words instead of blocking the submission, and is logged.
     *
     * @return array{0:bool,1:mixed,2:?string,3:?string} [ok, value, error message, other text]
     */
    private function validateAnswer(Question $q, mixed $value, ?string $other): array
    {
        $other = $other !== null && trim($other) !== '' ? trim($other) : null;
        $empty = $value === null || $value === '' || $value === [];
        if ($empty) {
            return $q->is_required ? [false, null, 'Please answer: '.$q->title, null] : [true, null, null, null];
        }
        $opts = $q->displayOptions();
        switch ($q->type) {
            case 'single_select':
            case 'dropdown':
            case 'like_dislike':
            case 'yes_no':
                if ($value === '__other') {
                    return [true, 'Other', null, $other];
                }
                if (($match = self::matchOption($value, $opts)) !== null) {
                    return [true, $match, null, $other];
                }
                $this->logUnmatched($q, $value, $opts);

                return [true, 'Other', null, mb_substr(strip_tags((string) $value), 0, 200)];
            case 'multi_select':
                $vals = [];
                $extra = [];
                foreach (array_values(array_unique((array) $value)) as $v) {
                    if ($v === '__other') {
                        $vals[] = 'Other';
                    } elseif (($match = self::matchOption($v, $opts)) !== null) {
                        $vals[] = $match;
                    } else {
                        $this->logUnmatched($q, $v, $opts);
                        $vals[] = 'Other';
                        $extra[] = mb_substr(strip_tags((string) $v), 0, 120);
                    }
                }
                $vals = array_values(array_unique($vals));
                if ($q->min_select && count($vals) < $q->min_select) {
                    return [false, null, 'Please select at least '.$q->min_select.' options for: '.$q->title, null];
                }
                if ($q->max_select && count($vals) > $q->max_select) {
                    $vals = array_slice($vals, 0, (int) $q->max_select);
                }
                $otherText = implode(', ', array_filter(array_merge([$other], $extra)));

                return [true, $vals, null, $otherText !== '' ? $otherText : null];
            case 'star_rating':
            case 'emoji_rating':
                $max = $q->type === 'emoji_rating' ? 5 : ($q->scale ?: 5);
                $n = filter_var($value, FILTER_VALIDATE_INT);
                if ($n !== false && $n >= 1 && $n <= $max) {
                    return [true, $n, null, null];
                }

                return $q->is_required ? [false, null, 'Please choose a rating for: '.$q->title, null] : [true, null, null, null];
            case 'short_text':
            case 'long_text':
                $text = trim(strip_tags((string) $value));

                return [true, mb_substr($text, 0, $q->max_chars ?: 500), null, null];
        }

        return [true, null, null, null]; // unknown type: ignore rather than block the customer
    }

    private function logUnmatched(Question $q, mixed $value, array $opts): void
    {
        Log::warning('QR review: answer did not match any option; saved as Other.', [
            'question_id' => $q->id, 'type' => $q->type, 'value' => mb_substr((string) $value, 0, 200), 'options' => $opts,
        ]);
    }

    /** Store the customer's own final review text (written, or an AI option they picked / edited). */
    public function saveReview(FeedbackSession $session, ?string $text, bool $toGoogle): void
    {
        if (! $session->completed_at) {
            throw ValidationException::withMessages(['review' => 'Please answer the questions first.']);
        }
        $clean = trim(strip_tags((string) $text));
        $session->update(array_filter([
            'review_text' => $clean !== '' ? mb_substr($clean, 0, 5000) : null,
            'review_submitted_at' => $session->review_submitted_at ?? now(),
            'google_redirected_at' => $toGoogle ? now() : null,
        ], fn ($v) => $v !== null));
        $this->event($session->campaign, $toGoogle ? 'review_to_google' : 'review_submitted', $session);
    }

    /** Sentiment derived from rating-style answers only; used to keep the AI faithful, never to gate. */
    private function sentiment($questions, array $clean): array
    {
        $scores = [];
        $byId = $questions->keyBy('id');
        foreach ($clean as $row) {
            $q = $byId[$row['question_id']];
            $v = $row['value'];
            $scores[] = match ($q->type) {
                'star_rating' => ($v - 1) / max(1, ($q->scale ?: 5) - 1),
                'emoji_rating' => ($v - 1) / 4,
                'like_dislike' => ['Like' => 1, 'Neutral' => 0.5, 'Dislike' => 0][$v] ?? null,
                'yes_no' => null,
                default => null,
            };
        }
        $scores = array_values(array_filter($scores, fn ($s) => $s !== null));
        if (! $scores) {
            return [null, null];
        }
        $avg = array_sum($scores) / count($scores);
        $spread = max($scores) - min($scores);
        $label = $spread >= 0.5 ? 'mixed' : ($avg >= 0.66 ? 'positive' : ($avg <= 0.4 ? 'negative' : 'neutral'));

        return [round($avg, 2), $label];
    }

    /**
     * Selected questions + answers for this session, plus the text to copy for Google (the AI review when given).
     * `reviews` holds every AI option (two when AI worked); `review` / `copy_text` is the first one.
     * `fallback_reviews` always holds two professional suggestions built from the answers, used when AI is off / fails.
     *
     * @param  list<string>  $reviews
     * @return array{business:string,product_or_service:?string,rating:?int,rating_max:?int,selections:list<array>,review:?string,reviews:list<string>,fallback_reviews:list<string>,copy_text:string}
     */
    public function responsePayload(FeedbackSession $session, array $reviews = []): array
    {
        $selections = $this->generator->selections($session);
        $profile = $session->campaign->profile;
        $review = $reviews[0] ?? null;
        // Suggestions follow the question order, include the chosen service / product and match the rating.
        $fallback = self::fallbackOptions($profile->name, $session->productService?->name, $selections, $session->rating_bucket ?: 'good',
            self::businessExtras($profile));

        return [
            'business' => $profile->name,
            'customer_name' => $session->customer_name,
            'product_or_service' => $session->productService?->name,
            'rating' => $session->overall_rating,
            'rating_max' => $session->overall_rating_max,
            'selections' => $selections,
            'review' => $review,
            'reviews' => array_values($reviews),
            'fallback_reviews' => $fallback,
            'copy_text' => $review ?: $fallback[0],
        ];
    }

    /** Back-compat: the first (short) suggestion built from the answers. */
    public static function fallbackReview(string $business, ?string $item, array $selections, string $bucket = 'good', array $extra = []): string
    {
        return self::fallbackOptions($business, $item, $selections, $bucket, $extra)[0];
    }

    /** Owner name, category and city of a business, used to make suggestions personal. */
    public static function businessExtras(?\App\Models\BusinessProfile $profile): array
    {
        return [
            'owner' => ReviewGenerator::ownerName($profile),
            'category' => $profile?->category ?: ($profile?->industry?->name ?? $profile?->custom_industry),
            'city' => $profile?->city,
        ];
    }

    /**
     * Two review suggestions built only from the customer's answers, for when AI is off or fails.
     * Written like a person would write a Google review (not in question order, complete sentences), naming the
     * business, its category and the owner / main person, with a few random variants so customers do not all post
     * the same text. Meaningless answers ("nothing", "no", "na") are left out. Nothing is invented.
     *
     * @param  array{owner?:?string,category?:?string,city?:?string}  $extra
     * @return array{0:string,1:string} [short, detailed]
     */
    public static function fallbackOptions(string $business, ?string $item, array $selections, string $bucket = 'good', array $extra = []): array
    {
        $picks = [];
        $notes = [];
        foreach ($selections as $s) {
            if (in_array($s['type'], ['star_rating', 'emoji_rating', 'yes_no', 'like_dislike'], true)) {
                continue;
            }
            if (in_array($s['type'], ['short_text', 'long_text'], true)) {
                $n = trim($s['answer']);
                if (ReviewGenerator::meaningful($n)) {
                    $n = mb_strtoupper(mb_substr($n, 0, 1)).mb_substr($n, 1);
                    $notes[] = preg_match('/[.!?]$/u', $n) ? $n : $n.'.';
                }

                continue;
            }
            foreach ($s['selected'] as $v) {
                $v = trim((string) $v);
                if ($v !== '' && $v !== $item && ! in_array($v, $picks, true)) {
                    $picks[] = $v;
                }
            }
        }
        $list = self::naturalList(array_map(fn ($p) => self::optionPhrase($p), $picks));
        $notesText = $notes ? ' '.implode(' ', $notes) : '';
        $it = $item ? self::phrase($item) : null;
        $for = $it ? " for {$it}" : '';
        $owner = trim((string) ($extra['owner'] ?? '')) ?: null;
        $category = trim((string) ($extra['category'] ?? '')) !== '' ? self::phrase(trim((string) $extra['category'])) : null;
        $city = trim((string) ($extra['city'] ?? '')) ?: null;
        $pick = fn (array $choices) => $choices[array_rand($choices)];
        $team = $owner ? "{$owner} and the team" : 'the team';

        if ($bucket === 'poor') {
            $short = $pick([
                "Went to {$business}{$for} and sadly it didn't go well.",
                "Not a good experience at {$business}{$for} this time.",
                "I expected more from {$business}{$for}.",
            ]).($list ? ' '.$pick(["The main problems were {$list}.", "I was unhappy with {$list}.", "My concerns were {$list}."]) : '').$notesText;
            $long = $pick([
                "I was disappointed with my visit to {$business}{$for}.",
                "My visit to {$business}{$for} did not meet my expectations.",
            ]).($list ? ' '.$pick(["The issues I ran into were {$list}.", "In particular, there were problems with {$list}."]) : '').$notesText
                ."\n\n".$pick(["I hope {$team} look into this so the next visit is better.", "Sharing this so {$team} can fix it for future customers."]);
        } elseif ($bucket === 'average') {
            $short = $pick([
                "{$business}{$for} was okay, but there is room to improve.",
                "Decent experience at {$business}{$for}, though not perfect.",
                "My visit to {$business}{$for} was fine overall.",
            ]).($list ? ' '.$pick(["It would have been better with {$list}.", "I would like to see {$list}."]) : '').$notesText;
            $long = $pick([
                "I had an average experience at {$business}{$for}.",
                "Mixed feelings about my visit to {$business}{$for}.",
            ]).' '.$pick(['Some things were fine, but a few could be better.', 'It was alright, though a few things could be improved.'])
                .($list ? " Mainly, I would like to see {$list}." : '').$notesText
                ."\n\n".$pick(["I hope {$team} take this on board — I would be happy to come back and see the improvements.", "With these changes, {$business} could easily be much better."]);
        } else {
            $short = $pick([
                "Had a really good experience at {$business}{$for}.",
                "Really happy with my visit to {$business}{$for}.",
                "{$business} did a great job{$for}.",
            ]).($list ? ' '.$pick(["I especially liked {$list}.", "What stood out for me was {$list}.", "I really appreciated {$list}."]) : '').$notesText
                .($owner ? ' '.$pick(["Thank you, {$owner}!", "Thanks to {$owner} and the team."]) : '');
            $long = $pick([
                "I went to {$business}{$for} and came away really happy.",
                "Glad I chose {$business}{$for}.",
                "My visit to {$business}{$for} went really well.",
            ]).($list ? ' '.$pick(["I especially appreciated {$list}.", "What made the difference was {$list}."]) : '').$notesText
                ."\n\n".$pick([
                    "Thanks to {$team} for taking such good care of me.",
                    "Many thanks to {$team} — I would happily go back.",
                ]).($category ? ' '.$pick([
                    "If you are looking for a good {$category}".($city ? " in {$city}" : '').', I can recommend it.',
                    "A {$category} I would happily visit again.",
                ]) : '');
        }

        return [$short, $long];
    }

    /** One selected option as a natural phrase: "Root canal treatment" → "the root canal treatment", "Helpful" → "the helpful staff". */
    public static function optionPhrase(string $v): string
    {
        $p = self::phrase(trim($v));
        $lower = mb_strtolower($p);
        if (! str_contains($lower, ' ')) {
            $people = ['helpful', 'friendly', 'polite', 'rude', 'caring', 'kind', 'knowledgeable', 'professional', 'supportive', 'courteous', 'attentive', 'experienced', 'skilled', 'unhelpful', 'patient'];
            if (in_array($lower, $people, true)) {
                return "the {$lower} staff";
            }
            if (preg_match('/(ful|ive|ous|able|ible|ent|ant|ic|y)$/u', $lower) && ! preg_match('/(ity|ty|ency|ancy|ery|ory|ary)$/u', $lower)) {
                return "the {$lower} service";
            }
        }

        return preg_match('/^(the|a|an|my|our|their|no|not|very|more|less|better|faster|shorter|cleaner|quicker)\b/iu', $p) ? $p : 'the '.$p;
    }

    /** "Friendly staff" / "General Service" → "friendly staff" / "general service"; acronyms and names ("AC room") stay as typed. */
    private static function phrase(string $v): string
    {
        $words = preg_split('/\s+/u', trim($v));
        foreach ($words as $w) {
            if (! preg_match('/^[\p{Lu}]?[\p{Ll}\p{M}\/&\-]*$/u', $w)) {
                return $v; // contains an acronym, number or odd capitalisation: keep exactly
            }
        }

        return mb_strtolower($v);
    }

    /** ['a','b','c'] → "a, b and c" */
    private static function naturalList(array $items): string
    {
        $items = array_values($items);
        if (count($items) <= 1) {
            return $items[0] ?? '';
        }
        $last = array_pop($items);

        return implode(', ', $items).' and '.$last;
    }

    /**
     * Two AI review options from one AI call (one allowance unit). Each call is one "attempt"; both options of an
     * attempt are stored as ReviewDraft rows with the same attempt number, so regeneration limits are unchanged.
     *
     * @return array{ok:bool,review?:string,reviews?:list<string>,error?:string,code?:string,remaining_regenerations?:int,selections?:array,copy_text?:string}
     */
    public function generate(FeedbackSession $session, string $requestId): array
    {
        $campaign = $session->campaign;
        if (! $session->completed_at) {
            return ['ok' => false, 'code' => 'incomplete', 'error' => 'Please answer the questions first.'];
        }
        // Failures still return the selected answers + ready-to-copy suggestions built from them.
        $fail = fn (string $code, string $error) => ['ok' => false, 'code' => $code, 'error' => $error] + $this->responsePayload($session);

        if (! $this->entitlements->canGenerateAi($campaign)) {
            return $fail('unavailable', 'AI drafting is not available right now. You can use a suggestion below or write your own review.');
        }
        $sub = $this->entitlements->currentFor($campaign);
        $attempts = (int) $session->drafts()->max('attempt');
        $maxRegens = (int) $sub->snapshot('regeneration_allowance', Setting::int('ai.regenerations_per_session', 2));
        if ($attempts > $maxRegens) {
            return $fail('regen_limit', 'You have reached the regeneration limit. You can edit the draft yourself.');
        }

        $this->event($campaign, $attempts ? 'regenerated' : 'ai_requested', $session);
        try {
            $reservation = $this->allowance->reserve($sub, hash('sha256', $session->uuid.'|'.$requestId), $session->id);
        } catch (AllowanceExhaustedException) {
            return $fail('unavailable', 'AI drafting is not available right now. You can use a suggestion below or write your own review.');
        } catch (\App\Services\Ai\DuplicateRequestException $e) {
            return ['ok' => false, 'code' => 'duplicate', 'error' => $e->getMessage()];
        }

        try {
            $reviews = $this->generator->generateOptions($session, $attempts > 0);
        } catch (AiException $e) {
            $this->allowance->release($reservation);
            $this->event($campaign, 'ai_failed', $session);

            return $fail('ai_failed', 'We could not create an AI draft right now. You can use a suggestion below or write your own review.');
        } catch (\Throwable $e) {
            $this->allowance->release($reservation);
            report($e);
            $this->event($campaign, 'ai_failed', $session);

            return $fail('ai_failed', 'We could not create an AI draft right now. You can use a suggestion below or write your own review.');
        }

        $this->allowance->consume($reservation);
        foreach ($reviews as $text) {
            ReviewDraft::create(['feedback_session_id' => $session->id, 'content' => $text, 'language' => $session->language, 'attempt' => $attempts + 1]);
        }
        $this->event($campaign, 'ai_success', $session);
        $this->trials->afterGeneration($sub);

        return ['ok' => true] + $this->responsePayload($session, $reviews) + ['remaining_regenerations' => max(0, $maxRegens - $attempts)];
    }

    /** Simple per-IP throttle on the public endpoints in addition to route rate-limiters. */
    public function tooManySessions(ReviewCampaign $campaign, string $ip): bool
    {
        $limit = Setting::int('abuse.max_sessions_per_ip_per_hour', 60);

        return FeedbackSession::where('review_campaign_id', $campaign->id)
            ->where('ip_hash', hash('sha256', $ip.config('app.key')))
            ->where('created_at', '>=', now()->subHour())->count() >= $limit;
    }
}
