<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Question extends Model
{
    protected $guarded = ['id'];

    protected $casts = [
        'options' => 'array', 'is_required' => 'boolean', 'allow_other' => 'boolean',
        'allow_neutral' => 'boolean', 'is_active' => 'boolean', 'show_for' => 'array',
    ];

    public function version()
    {
        return $this->belongsTo(QuestionnaireVersion::class, 'questionnaire_version_id');
    }

    /** Options displayed to the end customer, including the fixed sets for rating-style types. */
    public function displayOptions(): array
    {
        return match ($this->type) {
            'like_dislike' => array_values(array_filter(['Like', $this->allow_neutral ? 'Neutral' : null, 'Dislike'])),
            'yes_no' => array_values(array_filter(['Yes', $this->allow_neutral ? 'Partially' : null, 'No'])),
            'emoji_rating' => ['😞', '🙁', '😐', '🙂', '😄'],
            'star_rating' => range(1, $this->scale ?: 5),
            default => $this->options ?? [],
        };
    }

    public function toPublicArray(): array
    {
        return [
            'id' => $this->id, 'title' => $this->title, 'type' => $this->type, 'options' => $this->displayOptions(),
            'required' => $this->is_required, 'allow_other' => $this->allow_other, 'placeholder' => $this->placeholder,
            'help_text' => $this->help_text, 'min_select' => $this->min_select, 'max_select' => $this->max_select,
            'max_chars' => $this->max_chars, 'scale' => $this->scale,
            'show_for' => array_values(array_filter((array) $this->show_for)),
        ];
    }

    /** "Poor, Average" style label for the questionnaire editor; null when asked to everyone. */
    public function showForLabel(int $max = 5): ?string
    {
        $for = array_values(array_filter((array) $this->show_for));

        return $for ? implode(', ', array_map(fn ($b) => \App\Support\RatingFlow::describe($b, $max), $for)) : null;
    }
}
