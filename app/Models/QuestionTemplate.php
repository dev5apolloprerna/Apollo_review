<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class QuestionTemplate extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['questions' => 'array', 'services' => 'array', 'is_active' => 'boolean', 'is_default' => 'boolean'];

    public function industry()
    {
        return $this->belongsTo(Industry::class, 'industry_id');
    }

    /** Human-readable scope, e.g. "Dental Clinic · Category: Multi-speciality · Services: Root Canal, Cleaning". */
    public function targetLabel(): string
    {
        $parts = array_filter([
            $this->industry?->name,
            $this->category ? 'Category: '.$this->category : null,
            $this->services ? 'Services: '.implode(', ', array_slice($this->services, 0, 4)).(count($this->services) > 4 ? '…' : '') : null,
        ]);

        return $parts ? implode(' · ', $parts) : 'All businesses';
    }
}
