<?php

namespace App\Services\Google;

use App\Models\GoogleAccount;
use App\Models\GoogleLocation;
use App\Models\GoogleReview;
use App\Models\Setting;
use Carbon\Carbon;
use Illuminate\Support\Facades\Log;

/** Pulls locations and reviews from Google into google_locations / google_reviews. Safe to run repeatedly. */
class GoogleReviewSync
{
    public function __construct(private GoogleBusinessClient $client) {}

    /** Refresh the list of Business Profiles of a connected Google account. Returns the number of locations. */
    public function syncLocations(GoogleAccount $account): int
    {
        $seen = [];
        foreach ($this->client->accounts($account) as $gAccount) {
            $accountName = $gAccount['name'] ?? null;
            if (! $accountName) {
                continue;
            }
            foreach ($this->client->locations($account, $accountName) as $loc) {
                if (empty($loc['name'])) {
                    continue;
                }
                $addr = $loc['storefrontAddress'] ?? [];
                $line = trim(implode(', ', array_filter([
                    implode(' ', $addr['addressLines'] ?? []), $addr['locality'] ?? null, $addr['administrativeArea'] ?? null, $addr['postalCode'] ?? null,
                ])));
                $location = GoogleLocation::firstOrNew(['google_account_id' => $account->id, 'location_name' => $loc['name']]);
                $location->fill([
                    'business_account_id' => $account->business_account_id,
                    'account_name' => $accountName,
                    'title' => mb_substr($loc['title'] ?? 'Business Profile', 0, 255),
                    'address' => $line !== '' ? mb_substr($line, 0, 500) : null,
                    'city' => $addr['locality'] ?? null,
                    'category' => data_get($loc, 'categories.primaryCategory.displayName'),
                    'place_id' => data_get($loc, 'metadata.placeId'),
                    'review_url' => data_get($loc, 'metadata.newReviewUri'),
                    'maps_url' => data_get($loc, 'metadata.mapsUri'),
                ])->save();
                $seen[] = $location->id;
            }
        }
        // Profiles the user no longer manages: hide them (keep the history).
        $account->locations()->whereNotIn('id', $seen ?: [0])->update(['is_enabled' => false, 'sync_error' => 'No longer available in this Google account.']);
        $account->forceFill(['locations_synced_at' => now()])->save();

        return count($seen);
    }

    /**
     * Sync the reviews of one location (newest first). Stops early once it reaches reviews not changed since the last
     * sync, so regular syncs only read one page. Returns the number of reviews created or updated.
     */
    public function syncReviews(GoogleLocation $location, ?int $maxPages = null): int
    {
        $maxPages ??= $location->last_synced_at ? Setting::int('google.sync_pages', 2) : Setting::int('google.first_sync_pages', 10);
        $since = $location->last_synced_at?->copy()->subHour();
        $count = 0;
        $token = null;
        $page = 0;
        try {
            do {
                $json = $this->client->reviews($location, $token);
                $reachedOld = false;
                foreach ($json['reviews'] ?? [] as $r) {
                    $updated = isset($r['updateTime']) ? Carbon::parse($r['updateTime']) : null;
                    if ($since && $updated && $updated->lt($since)) {
                        $reachedOld = true;
                        break;
                    }
                    $this->upsert($location, $r);
                    $count++;
                }
                if ($page === 0) {
                    $location->forceFill([
                        'average_rating' => isset($json['averageRating']) ? round((float) $json['averageRating'], 1) : $location->average_rating,
                        'total_review_count' => (int) ($json['totalReviewCount'] ?? $location->total_review_count),
                    ]);
                }
                $token = $json['nextPageToken'] ?? null;
                $page++;
            } while ($token && ! $reachedOld && $page < $maxPages);
            $location->forceFill(['last_synced_at' => now(), 'sync_error' => null])->save();
        } catch (GoogleApiException $e) {
            $location->forceFill(['sync_error' => mb_substr($e->getMessage(), 0, 500)])->save();
            Log::warning('Google review sync failed', ['location' => $location->id, 'code' => $e->codeName, 'detail' => $e->detail]);
            throw $e;
        }

        return $count;
    }

    private function upsert(GoogleLocation $location, array $r): void
    {
        $id = $r['reviewId'] ?? basename((string) ($r['name'] ?? ''));
        if (! $id) {
            return;
        }
        $review = GoogleReview::firstOrNew(['google_location_id' => $location->id, 'review_id' => $id]);
        $reply = $r['reviewReply'] ?? null;
        $review->fill([
            'business_account_id' => $location->business_account_id,
            'review_name' => $r['name'] ?? $location->v4Name().'/reviews/'.$id,
            'reviewer_name' => data_get($r, 'reviewer.displayName'),
            'reviewer_photo_url' => data_get($r, 'reviewer.profilePhotoUrl'),
            'is_anonymous' => (bool) data_get($r, 'reviewer.isAnonymous', false),
            'star_rating' => GoogleReview::STARS[$r['starRating'] ?? ''] ?? null,
            'comment' => $r['comment'] ?? null,
            'review_created_at' => isset($r['createTime']) ? Carbon::parse($r['createTime']) : null,
            'review_updated_at' => isset($r['updateTime']) ? Carbon::parse($r['updateTime']) : null,
            'has_reply' => (bool) $reply,
            'reply_comment' => $reply['comment'] ?? null,
            'reply_updated_at' => isset($reply['updateTime']) ? Carbon::parse($reply['updateTime']) : null,
        ]);
        if ($reply && ! $review->replied_via) {
            $review->replied_via = 'google'; // answered directly on Google
        }
        if (! $reply) {
            $review->replied_via = null;     // reply was removed on Google
            $review->replied_by_user_id = null;
        }
        $review->save();
    }
}
