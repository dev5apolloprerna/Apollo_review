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
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * End-customer flow. No review gating: every customer — whatever they answered — can generate a draft,
 * write their own, or go straight to Google. Sentiment is preserved, never steered.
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

    public function start(ReviewCampaign $campaign, string $language, ?int $productServiceId, string $ip): FeedbackSession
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
        ]);
        $this->event($campaign, 'started', $session);

        return $session;
    }

    /** @param array<int|string,mixed> $answers keyed by question id */
    public function submit(FeedbackSession $session, array $answers, ?string $comments): void
    {
        if ($session->completed_at) {
            throw ValidationException::withMessages(['answers' => 'This feedback was already submitted.']);
        }
        $questions = Question::where('questionnaire_version_id', $session->questionnaire_version_id)->where('is_active', true)->get();
        $errors = [];
        $clean = [];
        foreach ($questions as $q) {
            $raw = $answers[$q->id] ?? null;
            $other = is_array($raw) ? ($raw['other'] ?? null) : null;
            $value = is_array($raw) && array_key_exists('value', $raw) ? $raw['value'] : $raw;
            [$ok, $normalised, $msg] = $this->validateAnswer($q, $value, $other);
            if (! $ok) {
                $errors["answers.{$q->id}"] = $msg;

                continue;
            }
            if ($normalised !== null) {
                $clean[] = ['question_id' => $q->id, 'value' => $normalised, 'other_text' => $other ? mb_substr(strip_tags($other), 0, 300) : null];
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
            'additional_comments' => $comments ? mb_substr(strip_tags($comments), 0, Setting::int('ai.max_comment_chars', 600)) : null,
            'sentiment_score' => $score, 'sentiment' => $label, 'completed_at' => now(),
        ]);
        $this->event($session->campaign, 'completed', $session);
    }

    /** @return array{0:bool,1:mixed,2:?string} */
    private function validateAnswer(Question $q, mixed $value, ?string $other): array
    {
        $empty = $value === null || $value === '' || $value === [];
        if ($empty) {
            return $q->is_required ? [false, null, 'This question is required.'] : [true, null, null];
        }
        $opts = $q->displayOptions();
        switch ($q->type) {
            case 'single_select':
            case 'dropdown':
            case 'like_dislike':
            case 'yes_no':
                $ok = in_array($value, $opts, true) || ($q->allow_other && $value === '__other' && trim((string) $other) !== '');

                return $ok ? [true, $value === '__other' ? 'Other' : $value, null] : [false, null, 'Choose a valid option.'];
            case 'multi_select':
                $vals = array_values(array_unique((array) $value));
                foreach ($vals as $v) {
                    if (! in_array($v, $opts, true) && ! ($q->allow_other && $v === '__other' && trim((string) $other) !== '')) {
                        return [false, null, 'Choose valid options.'];
                    }
                }
                if (($q->min_select && count($vals) < $q->min_select) || ($q->max_select && count($vals) > $q->max_select)) {
                    return [false, null, 'Select between '.($q->min_select ?: 1).' and '.($q->max_select ?: count($opts)).' options.'];
                }

                return [true, array_map(fn ($v) => $v === '__other' ? 'Other' : $v, $vals), null];
            case 'star_rating':
            case 'emoji_rating':
                $max = $q->type === 'emoji_rating' ? 5 : ($q->scale ?: 5);
                $n = filter_var($value, FILTER_VALIDATE_INT);

                return ($n !== false && $n >= 1 && $n <= $max) ? [true, $n, null] : [false, null, 'Choose a rating.'];
            case 'short_text':
            case 'long_text':
                $text = trim(strip_tags((string) $value));
                $limit = $q->max_chars ?: 500;

                return mb_strlen($text) <= $limit ? [true, $text, null] : [false, null, "Keep it under {$limit} characters."];
        }

        return [false, null, 'Unsupported question.'];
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
     * @return array{ok:bool,review?:string,error?:string,code?:string,remaining_regenerations?:int}
     */
    public function generate(FeedbackSession $session, string $requestId): array
    {
        $campaign = $session->campaign;
        if (! $session->completed_at) {
            return ['ok' => false, 'code' => 'incomplete', 'error' => 'Please answer the questions first.'];
        }
        if (! $this->entitlements->canGenerateAi($campaign)) {
            return ['ok' => false, 'code' => 'unavailable', 'error' => 'AI drafting is not available right now. You can still write your own review.'];
        }
        $sub = $this->entitlements->currentFor($campaign);
        $attempts = $session->drafts()->count();
        $maxRegens = (int) $sub->snapshot('regeneration_allowance', Setting::int('ai.regenerations_per_session', 2));
        if ($attempts > $maxRegens) {
            return ['ok' => false, 'code' => 'regen_limit', 'error' => 'You have reached the regeneration limit. You can edit the draft yourself.'];
        }

        $this->event($campaign, $attempts ? 'regenerated' : 'ai_requested', $session);
        try {
            $reservation = $this->allowance->reserve($sub, hash('sha256', $session->uuid.'|'.$requestId), $session->id);
        } catch (AllowanceExhaustedException) {
            return ['ok' => false, 'code' => 'unavailable', 'error' => 'AI drafting is not available right now. You can still write your own review.'];
        } catch (\App\Services\Ai\DuplicateRequestException $e) {
            return ['ok' => false, 'code' => 'duplicate', 'error' => $e->getMessage()];
        }

        try {
            $text = $this->generator->generate($session, $attempts > 0);
        } catch (AiException $e) {
            $this->allowance->release($reservation);
            $this->event($campaign, 'ai_failed', $session);

            return ['ok' => false, 'code' => 'ai_failed', 'error' => 'We could not create a draft right now. Please try again or write your own review.'];
        } catch (\Throwable $e) {
            $this->allowance->release($reservation);
            report($e);
            $this->event($campaign, 'ai_failed', $session);

            return ['ok' => false, 'code' => 'ai_failed', 'error' => 'We could not create a draft right now. Please try again or write your own review.'];
        }

        $this->allowance->consume($reservation);
        ReviewDraft::create(['feedback_session_id' => $session->id, 'content' => $text, 'language' => $session->language, 'attempt' => $attempts + 1]);
        $this->event($campaign, 'ai_success', $session);
        $this->trials->afterGeneration($sub);

        return ['ok' => true, 'review' => $text, 'remaining_regenerations' => max(0, $maxRegens - $attempts)];
    }

    /** Simple per-IP throttle on the public endpoints in addition to route rate-limiters. */
    public function tooManySessions(ReviewCampaign $campaign, string $ip): bool
    {
        $limit = Setting::int('abuse.max_sessions_per_ip_per_hour', 20);

        return FeedbackSession::where('review_campaign_id', $campaign->id)
            ->where('ip_hash', hash('sha256', $ip.config('app.key')))
            ->where('created_at', '>=', now()->subHour())->count() >= $limit;
    }
}
