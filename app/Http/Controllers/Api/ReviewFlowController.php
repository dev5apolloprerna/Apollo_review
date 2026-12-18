<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\FeedbackSession;
use App\Models\ReviewCampaign;
use App\Services\PublicReviewService;
use App\Services\Subscription\EntitlementService;
use App\Support\RatingFlow;
use App\Support\SafeRedirect;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Public review-flow API (no login) — the same rules as the QR page:
 * no review gating (Google is always offered), AI drafting is optional, no payment messages.
 *
 *   GET  /api/v1/review/{publicId}                               campaign, questions, rating rules
 *   POST /api/v1/review/{publicId}/sessions                      start → session id
 *   POST /api/v1/review/{publicId}/sessions/{session}/answers    submit answers
 *   POST /api/v1/review/{publicId}/sessions/{session}/generate   AI review draft
 *   POST /api/v1/review/{publicId}/sessions/{session}/events     copied | write_own
 *   POST /api/v1/review/{publicId}/sessions/{session}/google     log click → Google review URL
 */
class ReviewFlowController extends Controller
{
    public function __construct(private PublicReviewService $service, private EntitlementService $entitlements) {}

    private function campaign(string $publicId): ReviewCampaign
    {
        return ReviewCampaign::where('public_id', $publicId)->with(['profile', 'businessAccount', 'activeVersion'])->firstOrFail();
    }

    private function collecting(ReviewCampaign $c): bool
    {
        return $c->status === 'active' && $c->active_questionnaire_version_id && $c->businessAccount?->isActive();
    }

    private function session(ReviewCampaign $campaign, string $uuid): FeedbackSession
    {
        return FeedbackSession::where('uuid', $uuid)->where('review_campaign_id', $campaign->id)->firstOrFail();
    }

    private function googleUrl(ReviewCampaign $c): ?string
    {
        $url = $c->googleReviewUrl();

        return SafeRedirect::isAllowedGoogleReviewUrl($url) ? $url : null;
    }

    public function show(string $publicId): JsonResponse
    {
        $campaign = $this->campaign($publicId);
        $collecting = $this->collecting($campaign);
        $this->service->event($campaign, 'visit');
        $questions = $collecting
            ? RatingFlow::capAiFollowUps($campaign->activeVersion->questions()->where('is_active', true)->orderBy('sort_order')->get())
            : collect();
        $driver = RatingFlow::driver($questions);
        $max = $driver ? RatingFlow::max($driver) : 5;
        $profile = $campaign->profile;
        $langs = config('apollo.supported_languages');

        return response()->json(['ok' => true, 'data' => [
            'campaign' => [
                'public_id' => $campaign->public_id, 'name' => $campaign->name,
                'welcome_message' => $campaign->welcome_message, 'thank_you_message' => $campaign->thank_you_message,
                'brand_color' => $campaign->brand_color, 'qr_url' => $campaign->publicUrl(),
                'languages' => array_intersect_key($langs, array_flip($campaign->languages ?: array_keys($langs))),
                'default_language' => $profile?->preferred_language ?: 'en',
            ],
            'business' => [
                'name' => $profile?->name, 'city' => $profile?->city,
                'logo_url' => $profile?->logoUrl(),
            ],
            'collecting' => (bool) $collecting,
            'ai_available' => $collecting && $this->entitlements->canGenerateAi($campaign),
            'google_review_url' => $this->googleUrl($campaign),
            'items' => $collecting ? $campaign->productsServices()->where('is_active', true)->orderBy('sort_order')
                ->get(['business_products_services.id', 'name', 'type'])->map(fn ($i) => ['id' => $i->id, 'name' => $i->name, 'type' => $i->type])->values() : [],
            'questions' => $questions->map->toPublicArray()->values(),
            'rating_flow' => [
                'rating_question_id' => $driver?->id,
                'groups' => collect(RatingFlow::BUCKETS)->map(fn ($label, $key) => ['label' => $label, 'values' => array_values(array_filter(range(1, $max), fn ($v) => RatingFlow::bucket($v, $max) === $key))]),
                'rule' => 'Ask a question when its show_for is empty, or when the answer to rating_question_id falls in one of its show_for groups. Always ask rating_question_id itself.',
            ],
        ]]);
    }

    public function start(Request $request, string $publicId): JsonResponse
    {
        $campaign = $this->campaign($publicId);
        if (! $this->collecting($campaign)) {
            return response()->json(['ok' => false, 'error' => 'This QR is not collecting feedback right now.', 'code' => 'not_collecting'], 409);
        }
        if ($this->service->tooManySessions($campaign, $request->ip())) {
            return response()->json(['ok' => false, 'error' => 'Too many attempts. Please try again later.', 'code' => 'rate_limited'], 429);
        }
        $data = $request->validate(['language' => 'nullable|string|max:5', 'item_id' => 'nullable|integer']);
        $session = $this->service->start($campaign, $data['language'] ?? 'en', $data['item_id'] ?? null, $request->ip());

        return response()->json(['ok' => true, 'data' => ['session_id' => $session->uuid, 'language' => $session->language]], 201);
    }

    public function answers(Request $request, string $publicId, string $session): JsonResponse
    {
        $campaign = $this->campaign($publicId);
        $s = $this->session($campaign, $session);
        $data = $request->validate(['answers' => 'array', 'comments' => 'nullable|string|max:2000', 'customer_name' => 'nullable|string|max:80']);
        $this->service->submit($s, $data['answers'] ?? [], $data['comments'] ?? null, null, $data['customer_name'] ?? null);
        $s->refresh();

        return response()->json(['ok' => true, 'data' => [
            'session_id' => $s->uuid,
            'rating' => $s->overall_rating ? ['value' => $s->overall_rating, 'max' => $s->overall_rating_max, 'group' => $s->rating_bucket] : null,
            'ai_available' => $this->entitlements->canGenerateAi($campaign),
            'google_review_url' => $this->googleUrl($campaign),
        ]]);
    }

    public function generate(Request $request, string $publicId, string $session): JsonResponse
    {
        $campaign = $this->campaign($publicId);
        $s = $this->session($campaign, $session);
        $data = $request->validate(['request_id' => 'required|string|max:64']);
        $result = $this->service->generate($s, $data['request_id']);
        $status = $result['ok'] ? 200 : match ($result['code'] ?? '') {
            'duplicate' => 409, 'incomplete' => 422, 'regen_limit' => 429, 'unavailable' => 403, default => 503,
        };

        return response()->json($result['ok']
            ? ['ok' => true, 'data' => ['review' => $result['review'], 'remaining_regenerations' => $result['remaining_regenerations'], 'google_review_url' => $this->googleUrl($campaign)]]
            : ['ok' => false, 'error' => $result['error'], 'code' => $result['code']], $status);
    }

    public function event(Request $request, string $publicId, string $session): JsonResponse
    {
        $campaign = $this->campaign($publicId);
        $s = $this->session($campaign, $session);
        $data = $request->validate(['type' => 'required|in:copied,write_own']);
        $this->service->event($campaign, $data['type'], $s);

        return response()->json(['ok' => true]);
    }

    /** Records the Google click and returns the URL to open. Works without a session too (direct click). */
    public function google(Request $request, string $publicId, ?string $session = null): JsonResponse
    {
        $campaign = $this->campaign($publicId);
        $url = $this->googleUrl($campaign);
        if (! $url) {
            return response()->json(['ok' => false, 'error' => 'No Google review link is set for this business.', 'code' => 'no_google_link'], 404);
        }
        $s = $session ? $this->session($campaign, $session) : null;
        $this->service->event($campaign, $s ? 'google_click' : 'direct_google_click', $s);

        return response()->json(['ok' => true, 'data' => ['url' => $url]]);
    }
}
