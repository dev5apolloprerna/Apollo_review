<?php

namespace App\Notifications;

use App\Models\FeedbackSession;
use App\Support\Brand;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/** Tells the business owner that a customer just left feedback: star rating, review text, comments and answers. */
class NewReviewReceived extends Notification
{
    /** @param list<array{question:string,answer:string,type:string}> $answers */
    public function __construct(public FeedbackSession $session, public array $answers = []) {}

    public function via($notifiable): array
    {
        return ['mail'];
    }

    public function toMail($notifiable): MailMessage
    {
        $s = $this->session;
        $profile = $s->campaign?->profile;
        $max = (int) ($s->overall_rating_max ?: 5);
        $rating = $s->overall_rating ? (int) $s->overall_rating : null;
        // Show the rating out of 5 stars even for 10-point scales.
        $stars = $rating ? (int) round($rating * 5 / max(1, $max)) : 0;
        $subjectRating = $rating ? "{$rating}/{$max}★ " : '';

        return (new MailMessage)
            ->from(config('mail.from.address'), Brand::NAME)
            ->subject("New {$subjectRating}review for ".($profile?->name ?? 'your business').' — '.Brand::NAME)
            ->view(['emails.new-review', 'emails.new-review-text'], [
                'ownerName' => $notifiable->name,
                'business' => $profile?->name ?? 'your business',
                'campaign' => $s->campaign?->name,
                'item' => $s->productService?->name,
                'rating' => $rating,
                'ratingMax' => $max,
                'stars' => $stars,
                'bucket' => $s->rating_bucket,
                'reviewText' => $s->review_text,
                'comments' => $s->additional_comments,
                'toGoogle' => (bool) $s->google_redirected_at,
                'answers' => array_values(array_filter($this->answers, fn ($a) => ! in_array($a['type'], ['star_rating', 'emoji_rating'], true))),
                'receivedAt' => ($s->review_submitted_at ?? $s->completed_at ?? now())->timezone(config('app.timezone')),
                'url' => route('feedback.show', $s),
            ]);
    }
}
