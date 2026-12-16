<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** A Google review of a connected location, with the owner reply and the latest AI reply draft. */
class GoogleReview extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'is_anonymous' => 'boolean',
        'has_reply' => 'boolean',
        'review_created_at' => 'datetime',
        'review_updated_at' => 'datetime',
        'reply_updated_at' => 'datetime',
        'ai_draft_generated_at' => 'datetime',
    ];

    public const STARS = ['ONE' => 1, 'TWO' => 2, 'THREE' => 3, 'FOUR' => 4, 'FIVE' => 5];

    public function businessAccount()
    {
        return $this->belongsTo(BusinessAccount::class);
    }

    public function location()
    {
        return $this->belongsTo(GoogleLocation::class, 'google_location_id');
    }

    public function repliedBy()
    {
        return $this->belongsTo(User::class, 'replied_by_user_id');
    }

    public function sentiment(): string
    {
        return match (true) {
            $this->star_rating === null => 'neutral',
            $this->star_rating >= 4 => 'positive',
            $this->star_rating === 3 => 'neutral',
            default => 'negative',
        };
    }

    public function displayName(): string
    {
        return $this->is_anonymous || ! $this->reviewer_name ? 'A Google user' : $this->reviewer_name;
    }

    /** Google's machine translation wrapper: keep only the original text when present. */
    public function originalComment(): ?string
    {
        $c = $this->comment;
        if ($c && preg_match('/\(Original\)\s*(.+)$/su', $c, $m)) {
            return trim($m[1]);
        }

        return $c ? trim(preg_replace('/^\(Translated by Google\)\s*/u', '', $c)) : null;
    }
}
