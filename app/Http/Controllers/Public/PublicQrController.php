<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Models\FeedbackSession;
use App\Models\ReviewCampaign;
use App\Services\PublicReviewService;
use App\Services\Subscription\EntitlementService;
use App\Support\SafeRedirect;
use Illuminate\Http\Request;

/**
 * The end-customer QR experience. Never shows payment demands; never blocks access to Google; never filters by
 * sentiment. When AI is unavailable (trial over / allowance used), the customer still writes their own review.
 */
class PublicQrController extends Controller
{
    public function __construct(private PublicReviewService $service, private EntitlementService $entitlements) {}

    private function campaign(string $publicId): ReviewCampaign
    {
        return ReviewCampaign::where('public_id', $publicId)->with(['profile.industry', 'businessAccount'])->firstOrFail();
    }

    public function show(string $publicId)
    {
        $campaign = $this->campaign($publicId);
        $collecting = $campaign->status === 'active' && $campaign->active_questionnaire_version_id && $campaign->businessAccount?->isActive();
        $this->service->event($campaign, 'visit');

        $questions = $collecting
            ? $campaign->activeVersion->questions()->where('is_active', true)->orderBy('sort_order')->get()->map->toPublicArray()->values()
            : collect();

        return view('qr.show', [
            'campaign' => $campaign,
            'profile' => $campaign->profile,
            'collecting' => $collecting,
            'aiAvailable' => $collecting && $this->entitlements->canGenerateAi($campaign),
            'googleUrl' => SafeRedirect::isAllowedGoogleReviewUrl($campaign->googleReviewUrl()) ? route('qr.google', $publicId) : null,
            'items' => $collecting ? $campaign->productsServices()->where('is_active', true)->orderBy('sort_order')->get(['business_products_services.id', 'name', 'type']) : collect(),
            'questions' => $questions,
            'languages' => array_intersect_key(config('apollo.supported_languages'), array_flip($campaign->languages ?: array_keys(config('apollo.supported_languages')))),
        ]);
    }

    public function start(Request $request, string $publicId)
    {
        $campaign = $this->campaign($publicId);
        abort_unless($campaign->status === 'active' && $campaign->active_questionnaire_version_id, 404);
        if ($this->service->tooManySessions($campaign, $request->ip())) {
            return response()->json(['ok' => false, 'error' => 'Too many attempts. Please try again later.'], 429);
        }
        $data = $request->validate(['language' => 'nullable|string|max:5', 'item_id' => 'nullable|integer']);
        $session = $this->service->start($campaign, $data['language'] ?? 'en', $data['item_id'] ?? null, $request->ip());

        return response()->json(['ok' => true, 'session' => $session->uuid]);
    }

    public function submit(Request $request, string $publicId, FeedbackSession $session)
    {
        $campaign = $this->campaign($publicId);
        abort_unless($session->review_campaign_id === $campaign->id, 404);
        $data = $request->validate(['answers' => 'array', 'comments' => 'nullable|string|max:2000']);
        $this->service->submit($session, $data['answers'] ?? [], $data['comments'] ?? null);

        return response()->json(['ok' => true, 'ai_available' => $this->entitlements->canGenerateAi($campaign)]);
    }

    public function generate(Request $request, string $publicId, FeedbackSession $session)
    {
        $campaign = $this->campaign($publicId);
        abort_unless($session->review_campaign_id === $campaign->id, 404);
        $data = $request->validate(['request_id' => 'required|string|max:64']);
        $result = $this->service->generate($session, $data['request_id']);

        return response()->json($result, $result['ok'] ? 200 : ($result['code'] === 'duplicate' ? 409 : 200));
    }

    public function event(Request $request, string $publicId)
    {
        $campaign = $this->campaign($publicId);
        $data = $request->validate(['type' => 'required|in:copied,write_own', 'session' => 'nullable|uuid']);
        $session = $data['session'] ? FeedbackSession::where('uuid', $data['session'])->where('review_campaign_id', $campaign->id)->first() : null;
        $this->service->event($campaign, $data['type'], $session);

        return response()->json(['ok' => true]);
    }

    /** Validated redirect to the Google review page; always available regardless of rating or subscription. */
    public function google(Request $request, string $publicId)
    {
        $campaign = $this->campaign($publicId);
        $url = $campaign->googleReviewUrl();
        abort_unless(SafeRedirect::isAllowedGoogleReviewUrl($url), 404);
        $session = $request->query('s') ? FeedbackSession::where('uuid', $request->query('s'))->where('review_campaign_id', $campaign->id)->first() : null;
        $this->service->event($campaign, $session ? 'google_click' : 'direct_google_click', $session);

        return redirect()->away($url);
    }
}
