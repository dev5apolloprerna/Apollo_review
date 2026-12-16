<?php

namespace App\Services\Ai;

use App\Models\AiUsageLog;
use App\Models\GoogleReview;
use App\Models\Setting;
use App\Models\Subscription;
use Illuminate\Support\Str;

/**
 * Writes an SEO-friendly owner reply to a Google review with the OpenAI client already used by the app
 * (same API key, model, budget and usage log as review drafts; request type "review_reply").
 *
 * Credits: each business account gets google.free_ai_replies_per_month free replies. After that, if
 * google.reply_uses_plan_credits is on, one AI credit of an active plan is reserved → consumed on success /
 * released on failure (AiAllowanceService). Failed generations never use anything.
 */
class ReviewReplyGenerator
{
    public function __construct(private OpenAiClient $client, private AiAllowanceService $allowance) {}

    /** @throws AiException */
    public function generate(GoogleReview $review): string
    {
        if (! $this->client->isConfigured()) {
            throw new AiException('not_configured', 'AI replies are not available right now. Please try again later.');
        }
        $account = $review->businessAccount;
        $subscription = null;
        if ($this->freeRepliesLeft($account->id) <= 0) {
            $subscription = Setting::bool('google.reply_uses_plan_credits', true) ? $this->subscriptionWithCredits($account->id) : null;
            if (! $subscription) {
                throw new AiException('no_credits', 'You have used this month\'s free AI replies. Buy AI credits to keep generating replies.');
            }
        }

        $reservation = null;
        if ($subscription) {
            try {
                $reservation = $this->allowance->reserve($subscription, 'reply:'.$review->id.':'.Str::random(20));
            } catch (AllowanceExhaustedException) {
                throw new AiException('no_credits', 'Your AI credits are used up. Buy AI credits to keep generating replies.');
            }
        }

        try {
            $reply = $this->callAi($review);
        } catch (\Throwable $e) {
            if ($reservation) {
                $this->allowance->release($reservation);
            }
            throw $e instanceof AiException ? $e : new AiException('failed', 'The AI reply could not be generated. Please try again.');
        }
        if ($reservation) {
            $this->allowance->consume($reservation);
        }

        return $reply;
    }

    public function freeRepliesLeft(int $businessAccountId): int
    {
        $used = AiUsageLog::where('business_account_id', $businessAccountId)->where('request_type', 'review_reply')
            ->where('status', 'success')->where('created_at', '>=', now()->startOfMonth())->count();

        return max(0, Setting::int('google.free_ai_replies_per_month', 30) - $used);
    }

    private function subscriptionWithCredits(int $businessAccountId): ?Subscription
    {
        return Subscription::where('business_account_id', $businessAccountId)
            ->whereIn('status', ['trial', 'active', 'grace_period', 'payment_failed'])
            ->orderBy('expires_at')->get()
            ->first(fn (Subscription $s) => $s->isUsable() && $s->aiRemaining() > 0);
    }

    private function callAi(GoogleReview $review): string
    {
        $location = $review->location;
        $profile = $location->businessProfile;
        $languages = config('apollo.supported_languages', []);
        $default = Setting::get('google.reply_default_language', $profile?->preferred_language ?: 'en');

        $business = [
            'business_name' => $location->title,
            'category' => $location->category ?: ($profile?->industry?->name ?? $profile?->custom_industry),
            'city_or_area' => $location->city ?: $profile?->city,
            'services_or_products' => $profile ? $profile->productsServices()->where('is_active', true)->limit(15)->pluck('name')->all() : [],
            'team_signature' => '— Team '.$location->title,
        ];
        $firstName = $review->is_anonymous ? null : Str::of((string) $review->reviewer_name)->trim()->before(' ')->limit(40, '')->value();
        $text = $review->originalComment();
        $reviewData = [
            'reviewer_first_name' => $firstName ?: null,
            'star_rating' => $review->star_rating ? "{$review->star_rating} out of 5" : null,
            'sentiment' => $review->sentiment(),
            'review_text' => $text ? Str::limit($text, 3000, '') : null,
        ];
        $instructions = [
            'language' => $text ? 'same language as review_text' : ($languages[$default] ?? 'English'),
            'length' => $review->sentiment() === 'negative' ? '50-110 words' : '35-90 words',
        ];

        $out = $this->client->structured(
            'review_reply',
            Prompts::get('review_reply'),
            'Instructions: '.json_encode($instructions, JSON_UNESCAPED_UNICODE)
            ."\n<business_data>\n".json_encode($business, JSON_UNESCAPED_UNICODE)."\n</business_data>"
            ."\n<review>\n".json_encode($reviewData, JSON_UNESCAPED_UNICODE)."\n</review>",
            'google_review_reply',
            ['type' => 'object', 'additionalProperties' => false, 'required' => ['reply'], 'properties' => ['reply' => ['type' => 'string']]],
            ['business_account_id' => $review->business_account_id, 'business_profile_id' => $profile?->id],
        );

        $reply = ReviewGenerator::clean((string) ($out['reply'] ?? ''));
        if (mb_strlen($reply) < 10) {
            throw new AiException('invalid_output', 'The AI returned an unusable reply. Please try again.');
        }
        // Google accepts up to 4096 bytes.
        while (strlen($reply) > 4000) {
            $reply = mb_substr($reply, 0, mb_strlen($reply) - 50);
        }

        return $reply;
    }
}
