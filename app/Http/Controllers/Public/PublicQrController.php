<?php

namespace App\Http\Controllers\Public;

use App\Support\RatingFlow;
use App\Http\Controllers\Controller;
use App\Models\FeedbackSession;
use App\Models\ReviewCampaign;
use App\Models\WhatsappMessage;
use App\Services\PublicReviewService;
use App\Services\Subscription\EntitlementService;
use App\Support\SafeRedirect;
use Illuminate\Http\Request;

/**
 * The end-customer QR experience. When the business's subscription has expired, scanning the QR shows a
 * "subscription renewal required" notice (no prices or payment forms) instead of the questions; the
 * "Write directly on Google" link stays available. When only the AI allowance is used up, the flow still works
 * and the customer writes their own review.
 */
class PublicQrController extends Controller
{
    public function __construct(private PublicReviewService $service, private EntitlementService $entitlements) {}

    private function campaign(string $publicId): ReviewCampaign
    {
        return ReviewCampaign::where('public_id', $publicId)->with(['profile.industry', 'businessAccount'])->firstOrFail();
    }

    /** Printed QR code of a business profile that was deleted (with all its data): a friendly "no longer active" page. */
    private function removed()
    {
        return response()->view('qr.removed', [], 404)->withHeaders(['Cache-Control' => 'no-store, max-age=0', 'X-LiteSpeed-Cache-Control' => 'no-cache']);
    }

    /** /<profile-slug>/reviews/<GUID> — the link printed on QR codes. A changed slug redirects to the current one. */
    public function pretty(Request $request, string $profileSlug, string $qrUuid)
    {
        $campaign = ReviewCampaign::where('qr_uuid', strtolower($qrUuid))->with(['profile.industry', 'businessAccount'])->first();
        if (! $campaign) {
            return $this->removed();
        }
        // A deleted profile keeps showing its "closed" page on old printed QR codes (no redirect to a renamed slug).
        if ($campaign->profile && ! $campaign->profile->trashed() && $campaign->profile->ensureSlug() !== $profileSlug) {
            // Keep the WhatsApp tracking GUID when the slug changed (temporary redirect: the query is per link).
            return $request->filled('wa')
                ? redirect()->to($campaign->publicUrl().'?'.http_build_query(['wa' => (string) $request->query('wa')]))
                : redirect()->to($campaign->publicUrl(), 301);
        }

        return $this->render($campaign, $request);
    }

    /** Previous link format /<profile-slug>/<GUID> (already printed QR codes) → permanent move to the new link. */
    public function legacyPretty(string $profileSlug, string $qrUuid)
    {
        $campaign = ReviewCampaign::where('qr_uuid', strtolower($qrUuid))->with('profile')->firstOrFail();

        return redirect()->to($campaign->publicUrl(), 301);
    }

    /** Old /r/<public_id> links (already printed QR codes) keep working and move to the new link. */
    public function show(Request $request, string $publicId)
    {
        $campaign = ReviewCampaign::where('public_id', $publicId)->with(['profile.industry', 'businessAccount'])->first();
        if (! $campaign) {
            return $this->removed();
        }
        if ($campaign->profile && ! $campaign->profile->trashed() && ! $request->query()) {
            return redirect()->to($campaign->publicUrl());
        }

        return $this->render($campaign, $request);
    }

    private function render(ReviewCampaign $campaign, ?Request $request = null)
    {
        abort_unless($campaign->profile && $campaign->businessAccount, 404);
        $deleted = $campaign->profile->trashed();
        $publicId = $campaign->public_id;
        // Subscription expired (it existed, but nothing usable now) → show "subscription renewal required" instead of the questions.
        $expired = ! $deleted && $this->isExpired($campaign);
        $collecting = ! $deleted && ! $expired && $campaign->status === 'active' && $campaign->active_questionnaire_version_id && $campaign->businessAccount->isActive();
        $this->service->event($campaign, 'visit');

        // Opened from a WhatsApp review link: check the GUID belongs to this campaign and note that the page was opened.
        $wa = $collecting ? WhatsappMessage::forReviewGuid($request?->query('wa'), $campaign) : null;
        $wa?->markReviewOpened();

        $questions = $collecting
            ? RatingFlow::capAiFollowUps($campaign->activeVersion->questions()->where('is_active', true)->orderBy('sort_order')->get())->map->toPublicArray()->values()
            : collect();

        // Never let a browser, LiteSpeed/cPanel cache or CDN keep an old copy of this page: a stale copy has old
        // questions/options and an old CSRF token, which made every submit fail.
        return response()->view('qr.show', [
            'campaign' => $campaign,
            'profile' => $campaign->profile,
            'collecting' => $collecting,
            'expired' => $expired,
            'aiAvailable' => $collecting && $this->entitlements->canGenerateAi($campaign),
            'googleUrl' => ! $deleted && SafeRedirect::isAllowedGoogleReviewUrl($campaign->googleReviewUrl()) ? route('qr.google', $publicId) : null,
            'items' => $collecting ? $campaign->productsServices()->where('is_active', true)->orderBy('sort_order')->get(['business_products_services.id', 'name', 'type']) : collect(),
            'questions' => $questions,
            'waGuid' => $wa?->review_guid,
            'languages' => array_intersect_key(config('apollo.supported_languages'), array_flip($campaign->languages ?: array_keys(config('apollo.supported_languages')))),
        ])->withHeaders([
            'Cache-Control' => 'no-store, no-cache, must-revalidate, max-age=0, private',
            'Pragma' => 'no-cache',
            'Expires' => '0',
            'X-LiteSpeed-Cache-Control' => 'no-cache',
        ]);
    }

    /** The campaign had a subscription (paid or trial) but none is usable now. */
    private function isExpired(ReviewCampaign $campaign): bool
    {
        return ! $this->entitlements->currentFor($campaign) && $campaign->subscriptions()->exists();
    }

    public function start(Request $request, string $publicId)
    {
        $campaign = $this->campaign($publicId);
        abort_unless($campaign->status === 'active' && $campaign->active_questionnaire_version_id, 404);
        if ($this->isExpired($campaign)) {
            return response()->json(['ok' => false, 'error' => 'This review page needs a subscription renewal. Please try again later.'], 403);
        }
        if ($this->service->tooManySessions($campaign, $request->ip())) {
            return response()->json(['ok' => false, 'error' => 'Too many attempts. Please try again later.'], 429);
        }
        $data = $request->validate(['language' => 'nullable|string|max:5', 'item_id' => 'nullable|integer', 'wa' => 'nullable|string|max:36']);
        $session = $this->service->start($campaign, $data['language'] ?? 'en', $data['item_id'] ?? null, $request->ip(),
            WhatsappMessage::forReviewGuid($data['wa'] ?? null, $campaign));

        return response()->json(['ok' => true, 'session' => $session->uuid]);
    }

    public function submit(Request $request, string $publicId, FeedbackSession $session)
    {
        $campaign = $this->campaign($publicId);
        abort_unless($session->review_campaign_id === $campaign->id, 404);
        $data = $request->validate(['answers' => 'nullable|array', 'comments' => 'nullable|string|max:2000', 'item_id' => 'nullable|integer', 'customer_name' => 'nullable|string|max:80']);
        // item_id = the service / product chosen on step 2 (the customer may have gone back and changed it).
        $this->service->submit($session, $data['answers'] ?? [], $data['comments'] ?? null, $data['item_id'] ?? null, $data['customer_name'] ?? null);

        return response()->json(['ok' => true, 'ai_available' => $this->entitlements->canGenerateAi($campaign), 'rating' => $session->fresh()->rating_bucket]);
    }

    /**
     * Saves the review text the customer wrote or edited. action=google also records that they continued to Google
     * (the actual redirect goes through the validated /google route).
     */
    public function saveReview(Request $request, string $publicId, FeedbackSession $session)
    {
        $campaign = $this->campaign($publicId);
        abort_unless($session->review_campaign_id === $campaign->id, 404);
        $data = $request->validate(['review' => 'nullable|string|max:5000', 'action' => 'required|in:submit,google']);
        $this->service->saveReview($session, $data['review'] ?? null, $data['action'] === 'google');

        return response()->json(['ok' => true]);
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
        $session = ($data['session'] ?? null) ? FeedbackSession::where('uuid', $data['session'])->where('review_campaign_id', $campaign->id)->first() : null;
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
