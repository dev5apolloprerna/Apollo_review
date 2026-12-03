<?php

namespace App\Models;

use App\Support\BusinessFiles;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class BusinessProfile extends Model
{
    // Deleting a profile hides it everywhere but keeps its feedback, invoices and printed-QR history intact.
    use SoftDeletes;

    protected $guarded = ['id'];

    protected $casts = ['is_active' => 'boolean'];

    protected static function booted(): void
    {
        // The slug is part of the printed QR link, so it is created once and only changes if the owner edits it.
        static::creating(fn (BusinessProfile $p) => $p->slug = $p->slug ? static::uniqueSlug($p->slug) : static::uniqueSlug($p->name));
        // The business folder in the web root (<slug>/logo/...) follows a slug change.
        static::updated(function (BusinessProfile $p) {
            if ($p->wasChanged('slug') && $p->getOriginal('slug')) {
                BusinessFiles::renameSlugFolder($p, (string) $p->getOriginal('slug'), (string) $p->slug);
            }
        });
    }

    /** URL-safe, unique slug that never clashes with an app page such as /login or /feedback. */
    public static function uniqueSlug(?string $text, ?int $ignoreId = null): string
    {
        $base = \Illuminate\Support\Str::limit(\Illuminate\Support\Str::slug((string) $text), 100, '') ?: 'business';
        if (static::isReserved($base)) {
            $base .= '-reviews';
        }
        $slug = $base;
        // withTrashed: the slug column is unique in the database, deleted profiles included.
        for ($i = 2; static::withTrashed()->where('slug', $slug)->when($ignoreId, fn ($q) => $q->whereKeyNot($ignoreId))->exists(); $i++) {
            $slug = $base.'-'.$i;
        }

        return $slug;
    }

    /** First URL segments used by the app itself (login, admin, feedback, …) can never be a business slug. */
    public static function isReserved(string $slug): bool
    {
        static $reserved = null;
        $reserved ??= collect(app('router')->getRoutes()->getRoutes())
            ->map(fn ($r) => explode('/', trim($r->uri(), '/'))[0] ?? '')
            ->filter(fn ($seg) => $seg !== '' && ! str_starts_with($seg, '{'))
            ->merge(['r', 'api', 'admin', 'reseller', 'webhooks', 'storage', 'build', 'js', 'css', 'images', 'up', 'vendor', 'fonts', 'img', 'assets', 'uploads', 'favicon'])
            ->unique()->flip()->all();

        return isset($reserved[$slug]);
    }

    /** Lazily create a slug for profiles created before slugs existed. */
    public function ensureSlug(): string
    {
        if (! $this->slug) {
            $this->forceFill(['slug' => static::uniqueSlug($this->name, $this->id)])->saveQuietly();
        }

        return $this->slug;
    }

    /** Public logo URL (https://<domain>/<slug>/logo/<file>), or null when there is no logo file. */
    public function logoUrl(): ?string
    {
        return BusinessFiles::logoUrl($this->logo_path);
    }

    /** Logo as a data URI for PDFs (poster, print artwork). */
    public function logoDataUri(): ?string
    {
        return BusinessFiles::logoDataUri($this->logo_path);
    }

    public function businessAccount()
    {
        return $this->belongsTo(BusinessAccount::class, 'business_account_id');
    }

    public function industry()
    {
        return $this->belongsTo(Industry::class, 'industry_id');
    }

    public function productsServices()
    {
        return $this->hasMany(ProductService::class, 'business_profile_id');
    }

    public function campaigns()
    {
        return $this->hasMany(ReviewCampaign::class, 'business_profile_id');
    }
}
