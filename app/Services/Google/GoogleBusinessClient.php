<?php

namespace App\Services\Google;

use App\Models\GoogleAccount;
use App\Models\GoogleLocation;
use App\Models\GoogleReview;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Google Business Profile APIs used by the app. All endpoints live here, so moving reviews to the newer
 * Business Profile Reviews API (businessprofilereviews.googleapis.com) later only touches this class.
 *
 *   Accounts:  mybusinessaccountmanagement v1  GET accounts
 *   Locations: mybusinessbusinessinformation v1 GET {account}/locations
 *   Reviews:   mybusiness v4.9                 GET {account}/{location}/reviews, PUT/DELETE {review}/reply
 *
 * The Cloud project must have Business Profile API access approved (otherwise every call returns quota 0 / 403).
 */
class GoogleBusinessClient
{
    public const ACCOUNTS_URL = 'https://mybusinessaccountmanagement.googleapis.com/v1/accounts';

    public const INFO_URL = 'https://mybusinessbusinessinformation.googleapis.com/v1/';

    public const V4_URL = 'https://mybusiness.googleapis.com/v4/';

    /** Google's limit for a reply is 4096 bytes. */
    public const MAX_REPLY_BYTES = 4096;

    public function __construct(private GoogleOAuth $oauth) {}

    /** @return list<array{name:string,accountName?:string,type?:string}> */
    public function accounts(GoogleAccount $account): array
    {
        $out = [];
        $token = null;
        do {
            $json = $this->call($account, 'get', self::ACCOUNTS_URL, array_filter(['pageSize' => 20, 'pageToken' => $token]));
            array_push($out, ...($json['accounts'] ?? []));
            $token = $json['nextPageToken'] ?? null;
        } while ($token && count($out) < 500);

        return $out;
    }

    /** @return list<array<string,mixed>> */
    public function locations(GoogleAccount $account, string $accountName): array
    {
        $out = [];
        $token = null;
        do {
            $json = $this->call($account, 'get', self::INFO_URL.$accountName.'/locations', array_filter([
                'readMask' => 'name,title,storefrontAddress,metadata,categories',
                'pageSize' => 100,
                'pageToken' => $token,
            ]));
            array_push($out, ...($json['locations'] ?? []));
            $token = $json['nextPageToken'] ?? null;
        } while ($token && count($out) < 1000);

        return $out;
    }

    /** One page of reviews, newest first. @return array{reviews?:list<array>,averageRating?:float,totalReviewCount?:int,nextPageToken?:string} */
    public function reviews(GoogleLocation $location, ?string $pageToken = null, int $pageSize = 50): array
    {
        return $this->call($location->googleAccount, 'get', self::V4_URL.$location->v4Name().'/reviews', array_filter([
            'pageSize' => $pageSize,
            'pageToken' => $pageToken,
            'orderBy' => 'updateTime desc',
        ]));
    }

    /** Creates or updates the owner reply. @return array{comment:string,updateTime:string} */
    public function updateReply(GoogleReview $review, string $comment): array
    {
        return $this->call($review->location->googleAccount, 'put', self::V4_URL.$review->review_name.'/reply', ['comment' => $comment]);
    }

    public function deleteReply(GoogleReview $review): void
    {
        $this->call($review->location->googleAccount, 'delete', self::V4_URL.$review->review_name.'/reply');
    }

    private function call(GoogleAccount $account, string $method, string $url, array $data = [], bool $retried = false): array
    {
        $token = $this->oauth->accessToken($account, $retried);
        try {
            $req = Http::withToken($token)->acceptJson()->timeout(25)
                ->retry(2, 500, fn ($e) => $e instanceof ConnectionException || in_array($e->response?->status(), [500, 502, 503, 504], true), throw: false);
            /** @var Response $res */
            $res = match ($method) {
                'get' => $req->get($url, $data),
                'put' => $req->put($url, $data),
                'delete' => $req->delete($url),
            };
        } catch (ConnectionException) {
            throw new GoogleApiException('timeout', 'Google did not respond in time. Please try again.');
        }

        if ($res->status() === 401 && ! $retried) {
            return $this->call($account, $method, $url, $data, true); // token revoked early → refresh once
        }
        if ($res->successful()) {
            return $res->json() ?? [];
        }

        $message = (string) $res->json('error.message', '');
        $status = (string) $res->json('error.status', '');
        $account->forceFill(['last_error' => mb_substr($res->status().' '.$status.' '.$message, 0, 500)])->save();

        throw match (true) {
            $res->status() === 401 => new GoogleApiException('reconnect', 'Google access has expired. Please reconnect your Google account.', $message),
            $res->status() === 429 => new GoogleApiException('rate_limited', 'Google is limiting requests right now (API quota). Please try again in a minute.', $message),
            $res->status() === 403 && in_array($status, ['SERVICE_DISABLED'], true) || str_contains($message, 'has not been used in project') =>
                new GoogleApiException('not_approved', 'Google Business Profile API is not enabled for this app yet. Please contact support.', $message),
            $res->status() === 403 => new GoogleApiException('forbidden', 'Google did not allow this action. Make sure you are an owner or manager of this Business Profile.', $message),
            $res->status() === 404 => new GoogleApiException('not_found', 'Google could not find this item. The profile may not be verified, or the review was removed.', $message),
            default => new GoogleApiException('http_'.$res->status(), 'Google returned an error. Please try again.', $message),
        };
    }
}
