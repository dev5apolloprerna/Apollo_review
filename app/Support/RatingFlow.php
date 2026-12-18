<?php

namespace App\Support;

use App\Models\Question;

/**
 * Rating-based questionnaire flow.
 *
 * The first active star / emoji rating question is the "overall rating". Its answer puts the customer in a
 * rating group — poor, average or good — and questions with a `show_for` list are only asked to those groups.
 * This changes which follow-up questions are asked; it never hides the Google review option (no review gating).
 */
class RatingFlow
{
    public const BUCKETS = ['poor' => 'Poor', 'average' => 'Average', 'good' => 'Good'];

    public static function isRatingType(?string $type): bool
    {
        return in_array($type, ['star_rating', 'emoji_rating'], true);
    }

    public static function max(Question $q): int
    {
        return $q->type === 'emoji_rating' ? 5 : max(3, (int) ($q->scale ?: 5));
    }

    /** Same formula as the public page's JavaScript (resources/views/qr/show.blade.php). */
    public static function bucket(int $value, int $max): string
    {
        $r = ($value - 1) / max(1, $max - 1);

        return $r < 0.4 ? 'poor' : ($r <= 0.6 ? 'average' : 'good');
    }

    /** The rating values that fall in a group, e.g. "1–2★" for poor on a 5-star scale. */
    public static function rangeLabel(string $bucket, int $max = 5): string
    {
        $values = array_values(array_filter(range(1, $max), fn ($v) => self::bucket($v, $max) === $bucket));
        if (! $values) {
            return '—';
        }

        return (count($values) === 1 ? $values[0] : $values[0].'–'.end($values)).'★';
    }

    public static function describe(string $bucket, int $max = 5): string
    {
        return (self::BUCKETS[$bucket] ?? ucfirst($bucket)).' ('.self::rangeLabel($bucket, $max).')';
    }

    /** First active rating question, in display order. */
    public static function driver(iterable $questions): ?Question
    {
        $list = collect($questions)->filter(fn ($q) => $q->is_active ?? true)->sortBy('sort_order');

        return $list->first(fn ($q) => self::isRatingType($q->type));
    }

    /** Is the question asked to a customer in this rating group? Questions without show_for are asked to everyone. */
    public static function visible(Question $q, ?string $bucket, ?Question $driver = null): bool
    {
        if ($driver && $q->id === $driver->id) {
            return true;
        }
        $for = array_values(array_filter((array) $q->show_for));

        return ! $for || ($bucket !== null && in_array($bucket, $for, true));
    }

    /** @param mixed $value  @return array{0:?int,1:?string} [rating, bucket] */
    public static function evaluate(?Question $driver, mixed $value): array
    {
        if (! $driver) {
            return [null, null];
        }
        [$v] = \App\Services\PublicReviewService::unpackAnswer($value, false);
        $n = filter_var($v, FILTER_VALIDATE_INT);
        $max = self::max($driver);
        if ($n === false || $n === null || $n < 1 || $n > $max) {
            return [null, null];
        }

        return [$n, self::bucket($n, $max)];
    }

    /** Keep only valid groups; "all three" or "none" both mean "ask everyone" (null). */
    /**
     * Display rule for AI-generated follow-up questions: never more than 5 per rating group. Extra AI questions
     * (e.g. from an older questionnaire) are left out in display order; other questions are not touched.
     */
    public static function capAiFollowUps(\Illuminate\Support\Collection $questions, int $max = \App\Services\Ai\QuestionGenerator::MAX_PER_RATING): \Illuminate\Support\Collection
    {
        $shown = array_fill_keys(array_keys(self::BUCKETS), 0);

        return $questions->filter(function ($q) use (&$shown, $max) {
            $for = array_values(array_filter((array) $q->show_for));
            if (($q->source ?? null) !== 'ai' || ! $for || self::isRatingType($q->type)) {
                return true;
            }
            $room = array_filter($for, fn ($g) => isset($shown[$g]) && $shown[$g] < $max);
            if (! $room) {
                return false;
            }
            foreach ($room as $g) {
                $shown[$g]++;
            }

            return true;
        })->values();
    }

    public static function normaliseShowFor(mixed $value): ?array
    {
        $for = array_values(array_intersect(array_keys(self::BUCKETS), (array) $value));

        return ($for && count($for) < count(self::BUCKETS)) ? $for : null;
    }
}
