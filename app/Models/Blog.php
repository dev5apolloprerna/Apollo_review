<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

class Blog extends Model
{
    protected $guarded = ['id'];

    protected $casts = ['tags' => 'array', 'published_at' => 'datetime'];

    public function category()
    {
        return $this->belongsTo(BlogCategory::class, 'blog_category_id');
    }

    /**
     * Posts visible on the public website:
     *  - status "published" (no date, or date reached), or
     *  - status "scheduled" once its "Publish at" time has passed.
     */
    public function scopeLive(Builder $query): Builder
    {
        return $query->where(function (Builder $q) {
            $q->where(fn (Builder $p) => $p->where('status', 'published')
                ->where(fn (Builder $d) => $d->whereNull('published_at')->orWhere('published_at', '<=', now())))
              ->orWhere(fn (Builder $s) => $s->where('status', 'scheduled')
                ->whereNotNull('published_at')->where('published_at', '<=', now()));
        });
    }
}
