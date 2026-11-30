<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** One end-customer feedback session: rating, answers, comments, AI review drafts and actions. */
class FeedbackResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $s = $this->resource;

        return [
            'id' => $s->uuid,
            'submitted_at' => $s->completed_at?->toIso8601String(),
            'campaign' => ['public_id' => $s->campaign?->public_id, 'name' => $s->campaign?->name],
            'business_profile' => $s->campaign?->profile?->name,
            'product_service' => $s->productService?->name,
            'language' => $s->language,
            'rating' => $s->overall_rating ? ['value' => $s->overall_rating, 'max' => $s->overall_rating_max, 'group' => $s->rating_bucket] : null,
            'sentiment' => $s->sentiment,
            'comments' => $s->additional_comments,
            'answers' => $this->whenLoaded('answers', fn () => $s->answers->sortBy(fn ($a) => $a->question?->sort_order)->values()->map(fn ($a) => [
                'question_id' => $a->question_id,
                'question' => $a->question?->title,
                'type' => $a->question?->type,
                'asked_for' => $a->question?->show_for ?: 'everyone',
                'value' => $a->value,
                'other' => $a->other_text,
            ])),
            'review_drafts' => $this->whenLoaded('drafts', fn () => $s->drafts->map(fn ($d) => [
                'attempt' => $d->attempt, 'text' => $d->content, 'language' => $d->language, 'created_at' => $d->created_at?->toIso8601String(),
            ])),
            'actions' => $this->whenLoaded('events', fn () => $s->events->sortBy('id')->values()->map(fn ($e) => [
                'type' => $e->type, 'at' => $e->created_at?->toIso8601String(),
            ])),
        ];
    }
}
