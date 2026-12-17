<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Resources\FeedbackResource;
use App\Models\BusinessAccount;
use App\Models\FeedbackSession;
use App\Models\ReviewDraft;
use App\Models\ReviewEvent;
use App\Services\Subscription\CustomerPlanVisibility;
use App\Support\RatingFlow;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Business API (read-only, API key). Everything is scoped to the key's own business account.
 *
 *   GET /api/v1/business/me
 *   GET /api/v1/business/profiles
 *   GET /api/v1/business/campaigns
 *   GET /api/v1/business/feedback          ?campaign=&rating=poor|average|good&sentiment=&from=&to=&per_page=
 *   GET /api/v1/business/feedback/{id}
 *   GET /api/v1/business/summary           ?campaign=&from=&to=
 */
class BusinessController extends Controller
{
    public function __construct(private CustomerPlanVisibility $plans) {}

    private function account(Request $request): BusinessAccount
    {
        return $request->attributes->get('business_account');
    }

    private function campaignIds(Request $request)
    {
        $q = $this->account($request)->campaigns();
        if ($pid = $request->query('campaign')) {
            $q->where('public_id', $pid);
        }

        return $q->pluck('id');
    }

    private function subscription($campaign): ?array
    {
        $this->plans->apply($campaign);
        $s = $campaign->subscription;
        if (! $s && $campaign->plan_managed) {
            // Bought by the reseller: the business only learns whether its QR works.
            return ['plan' => null, 'is_trial' => false, 'status' => null, 'usable' => $campaign->plan_running, 'expires_at' => null, 'ai_allowance' => null, 'ai_used' => null, 'managed_by_partner' => true];
        }

        return $s ? [
            'plan' => $s->is_trial ? 'Free trial' : $s->snapshot('name'), 'is_trial' => (bool) $s->is_trial, 'status' => $s->status,
            'usable' => $s->isUsable(), 'expires_at' => $s->expires_at?->toIso8601String(),
            'ai_allowance' => $s->ai_allowance, 'ai_used' => $s->ai_used,
        ] : null;
    }

    private function campaignArray($c): array
    {
        return [
            'public_id' => $c->public_id, 'name' => $c->name, 'status' => $c->status, 'business_profile' => $c->profile?->name,
            'qr_url' => $c->publicUrl(), 'review_api_url' => url('/api/v1/review/'.$c->public_id),
            'subscription' => $this->subscription($c),
        ];
    }

    public function me(Request $request): JsonResponse
    {
        $a = $this->account($request);

        return response()->json(['ok' => true, 'data' => [
            'id' => $a->id, 'name' => $a->name, 'status' => $a->status, 'created_at' => $a->created_at?->toIso8601String(),
            'profiles' => $a->profiles()->count(), 'campaigns' => $a->campaigns()->count(),
            'api_key' => ['name' => $request->attributes->get('api_key')->name, 'prefix' => $request->attributes->get('api_key')->prefix],
        ]]);
    }

    public function profiles(Request $request): JsonResponse
    {
        $profiles = $this->account($request)->profiles()->with('campaigns.profile', 'industry')->oldest()->get();

        return response()->json(['ok' => true, 'data' => $profiles->map(fn ($p) => [
            'id' => $p->id, 'name' => $p->name, 'industry' => $p->industry?->name ?? $p->custom_industry,
            'city' => $p->city, 'state' => $p->state, 'language' => $p->preferred_language, 'active' => (bool) $p->is_active,
            'google_review_url' => $p->google_review_url,
            'campaigns' => $p->campaigns->map(fn ($c) => $this->campaignArray($c))->values(),
        ])->values()]);
    }

    public function campaigns(Request $request): JsonResponse
    {
        $campaigns = $this->account($request)->campaigns()->with('profile')->oldest()->get();

        return response()->json(['ok' => true, 'data' => $campaigns->map(fn ($c) => $this->campaignArray($c))->values()]);
    }

    public function feedback(Request $request): JsonResponse
    {
        $data = $request->validate([
            'campaign' => 'nullable|string|max:40', 'rating' => 'nullable|in:poor,average,good',
            'sentiment' => 'nullable|in:positive,neutral,negative,mixed', 'from' => 'nullable|date', 'to' => 'nullable|date',
            'per_page' => 'nullable|integer|min:1|max:100',
        ]);
        $q = FeedbackSession::whereIn('review_campaign_id', $this->campaignIds($request))->whereNotNull('completed_at')
            ->with('campaign.profile', 'productService', 'answers.question', 'drafts', 'events')->latest('completed_at');
        if (! empty($data['rating'])) {
            $q->where('rating_bucket', $data['rating']);
        }
        if (! empty($data['sentiment'])) {
            $q->where('sentiment', $data['sentiment']);
        }
        if ($from = $request->date('from')) {
            $q->where('completed_at', '>=', $from->startOfDay());
        }
        if ($to = $request->date('to')) {
            $q->where('completed_at', '<=', $to->endOfDay());
        }
        $page = $q->paginate($data['per_page'] ?? 25)->withQueryString();

        return response()->json(['ok' => true, 'data' => FeedbackResource::collection($page->getCollection())->resolve($request), 'meta' => [
            'page' => $page->currentPage(), 'per_page' => $page->perPage(), 'total' => $page->total(), 'last_page' => $page->lastPage(),
            'next_page_url' => $page->nextPageUrl(),
        ]]);
    }

    public function feedbackShow(Request $request, string $id): JsonResponse
    {
        $s = FeedbackSession::where('uuid', $id)->whereIn('review_campaign_id', $this->account($request)->campaigns()->pluck('id'))
            ->whereNotNull('completed_at')->with('campaign.profile', 'productService', 'answers.question', 'drafts', 'events')->first();
        if (! $s) {
            return response()->json(['ok' => false, 'error' => 'Feedback not found.', 'code' => 'not_found'], 404);
        }

        return response()->json(['ok' => true, 'data' => (new FeedbackResource($s))->resolve($request)]);
    }

    public function summary(Request $request): JsonResponse
    {
        $request->validate(['campaign' => 'nullable|string|max:40', 'from' => 'nullable|date', 'to' => 'nullable|date']);
        $ids = $this->campaignIds($request);
        $from = ($request->date('from') ?? now()->subDays(30))->startOfDay();
        $to = ($request->date('to') ?? now())->endOfDay();

        $feedback = FeedbackSession::whereIn('review_campaign_id', $ids)->whereNotNull('completed_at')->whereBetween('completed_at', [$from, $to]);
        $events = ReviewEvent::whereIn('review_campaign_id', $ids)->whereBetween('event_date', [$from->toDateString(), $to->toDateString()])
            ->selectRaw('type, COUNT(*) c')->groupBy('type')->pluck('c', 'type');
        $buckets = (clone $feedback)->selectRaw('rating_bucket, COUNT(*) c')->groupBy('rating_bucket')->pluck('c', 'rating_bucket');
        $avg = (clone $feedback)->whereNotNull('overall_rating')->selectRaw('AVG(overall_rating * 5.0 / overall_rating_max) a')->value('a');

        return response()->json(['ok' => true, 'data' => [
            'from' => $from->toDateString(), 'to' => $to->toDateString(),
            'qr_visits' => (int) ($events['visit'] ?? 0),
            'feedback_received' => (clone $feedback)->count(),
            'average_rating_out_of_5' => $avg ? round((float) $avg, 2) : null,
            'ratings' => collect(RatingFlow::BUCKETS)->map(fn ($l, $k) => (int) ($buckets[$k] ?? 0)),
            'ai_review_drafts' => ReviewDraft::whereHas('session', fn ($q) => $q->whereIn('review_campaign_id', $ids))->whereBetween('created_at', [$from, $to])->count(),
            'reviews_copied' => (int) ($events['copied'] ?? 0),
            'google_clicks' => (int) ($events['google_click'] ?? 0) + (int) ($events['direct_google_click'] ?? 0),
        ]]);
    }
}
