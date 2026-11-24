<?php

namespace App\Services\Ai;

use App\Models\FeedbackSession;
use App\Models\Setting;

class ReviewGenerator
{
    public function __construct(private OpenAiClient $client) {}

    public function generate(FeedbackSession $session, bool $isRegeneration = false): string
    {
        $campaign = $session->campaign;
        $profile = $campaign->profile;
        $lengths = ['short' => '40-60 words', 'medium' => '60-100 words', 'long' => '100-150 words'];
        $length = $campaign->ai_settings['review_length'] ?? Setting::get('ai.review_length', 'medium');

        $responses = $session->answers()->with('question')->get()->map(fn ($a) => [
            'question' => $a->question->title,
            'answer' => $this->humanAnswer($a->question->type, $a->value, $a->question->scale),
            'other' => $a->other_text,
        ])->all();

        $business = [
            'business_name' => $profile->name,
            'industry' => $profile->industry?->name ?? $profile->custom_industry,
            'location' => trim(($profile->city ?? '').', '.($profile->state ?? ''), ', '),
            'product_or_service_experienced' => $session->productService?->name,
        ];
        $customer = [
            'answers' => $responses,
            'additional_comments' => mb_substr((string) $session->additional_comments, 0, (int) Setting::get('ai.max_comment_chars', 600)),
            'overall_sentiment_from_ratings' => $session->sentiment,
        ];
        $instructions = [
            'review_language' => config('apollo.supported_languages')[$session->language] ?? 'English',
            'review_length' => $lengths[$length] ?? $lengths['medium'],
        ];

        $schema = [
            'type' => 'object', 'additionalProperties' => false, 'required' => ['review'],
            'properties' => ['review' => ['type' => 'string']],
        ];

        $out = $this->client->structured(
            'review_generation',
            Prompts::get('review_generation'),
            'Instructions: '.json_encode($instructions, JSON_UNESCAPED_UNICODE)."\n<business_data>\n".json_encode($business, JSON_UNESCAPED_UNICODE)
                ."\n</business_data>\n<customer_responses>\n".json_encode($customer, JSON_UNESCAPED_UNICODE)."\n</customer_responses>",
            'review_draft',
            $schema,
            ['business_account_id' => $campaign->business_account_id, 'business_profile_id' => $profile->id,
                'review_campaign_id' => $campaign->id, 'is_regeneration' => $isRegeneration],
        );

        $review = trim(strip_tags((string) ($out['review'] ?? '')));
        if (mb_strlen($review) < 15 || mb_strlen($review) > 2000) {
            throw new AiException('invalid_output', 'The AI returned an unusable review.');
        }

        return $review;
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
