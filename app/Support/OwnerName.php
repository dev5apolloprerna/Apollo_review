<?php

namespace App\Support;

use App\Models\BusinessProfile;
use Illuminate\Support\Facades\Schema;

/**
 * Saves the "Owner / main person name" of a business profile.
 *
 * Written with forceFill() so it works whatever the model's $fillable / $guarded list is, and skipped silently when
 * the owner_name column does not exist yet (migration not run), so saving a profile never fails because of it.
 */
class OwnerName
{
    private static ?bool $hasColumn = null;

    /** Remove owner_name from validated data (so create() / update() never mass-assign it) and return its value. */
    public static function pull(array &$data): ?string
    {
        $value = array_key_exists('owner_name', $data) ? trim((string) $data['owner_name']) : null;
        unset($data['owner_name']);

        return $value === '' ? null : $value;
    }

    public static function save(BusinessProfile $profile, ?string $value): void
    {
        self::$hasColumn ??= Schema::hasColumn('business_profiles', 'owner_name');
        if (! self::$hasColumn || $profile->getAttribute('owner_name') === $value) {
            return;
        }
        $profile->forceFill(['owner_name' => $value ? mb_substr(strip_tags($value), 0, 120) : null])->saveQuietly();
    }
}
