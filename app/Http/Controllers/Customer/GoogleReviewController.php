<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\GoogleAccount;
use App\Models\GoogleLocation;
use App\Models\GoogleReview;
use App\Services\Ai\AiException;
use App\Services\Ai\ReviewReplyGenerator;
use App\Services\AuditLogger;
use App\Services\Google\GoogleApiException;
use App\Services\Google\GoogleBusinessClient;
use App\Services\Google\GoogleReviewSync;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

/**
 * Google reviews of every connected Business Profile: list → "Reply with AI" (SEO-friendly draft, editable) → post to Google.
 * Every query is scoped to the signed-in customer's business account; route-bound records are checked with Gate 'own'.
 */
class GoogleReviewController extends Controller
{
    public function index(Request $request, ReviewReplyGenerator $generator)
    {
        $account = current_business();
        $locations = $account->googleLocations()->where('is_enabled', true)->orderBy('title')->get();

        $reviews = GoogleReview::query()
            ->where('business_account_id', $account->id)
            ->whereIn('google_location_id', $locations->pluck('id'))
            ->with('location')
            ->when($request->integer('location'), fn ($q, $id) => $q->where('google_location_id', $id))
            ->when($request->query('status') === 'unreplied', fn ($q) => $q->where('has_reply', false))
            ->when($request->query('status') === 'replied', fn ($q) => $q->where('has_reply', true))
            ->when(in_array($request->query('rating'), ['1', '2', '3', '4', '5'], true), fn ($q) => $q->where('star_rating', (int) $request->query('rating')))
            ->when(trim((string) $request->query('q')) !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('comment', 'like', '%'.trim((string) $request->query('q')).'%')
                ->orWhere('reviewer_name', 'like', '%'.trim((string) $request->query('q')).'%')))
            ->orderByDesc('review_created_at')
            ->paginate(20)->withQueryString();

        $base = GoogleReview::where('business_account_id', $account->id)->whereIn('google_location_id', $locations->pluck('id'));

        return view('customer.google.reviews', [
            'reviews' => $reviews,
            'locations' => $locations,
            'hasGoogle' => $account->googleAccounts()->exists(),
            'needsReconnect' => $account->googleAccounts()->where('status', '!=', 'active')->get(),
            'stats' => [
                'total' => (clone $base)->count(),
                'unreplied' => (clone $base)->where('has_reply', false)->count(),
                'average' => (clone $base)->whereNotNull('star_rating')->avg('star_rating'),
            ],
            'freeReplies' => $generator->freeRepliesLeft($account->id),
        ]);
    }

    /** "Reply with AI": generate an SEO-friendly draft and show it in the reply box (nothing is posted yet). */
    public function generateReply(GoogleReview $review, ReviewReplyGenerator $generator)
    {
        $this->authorize('own', $review);
        try {
            $draft = $generator->generate($review);
        } catch (AiException $e) {
            return $this->back($review)->withErrors(['ai' => $e->getMessage()]);
        }
        $review->forceFill(['ai_reply_draft' => $draft, 'ai_draft_generated_at' => now(), 'ai_draft_count' => $review->ai_draft_count + 1])->save();

        if (request()->expectsJson()) {
            return response()->json(['reply' => $draft]);
        }

        return $this->back($review)->with('status', 'AI reply ready. Check it, edit if needed, then post it to Google.');
    }

    /** Post (or update) the owner reply on Google. */
    public function postReply(Request $request, GoogleReview $review, GoogleBusinessClient $client, AuditLogger $audit)
    {
        $this->authorize('own', $review);
        $data = $request->validate(['reply' => 'required|string|min:2|max:4000']);
        $text = trim(strip_tags($data['reply']));
        if (strlen($text) > GoogleBusinessClient::MAX_REPLY_BYTES) {
            throw ValidationException::withMessages(['reply' => 'The reply is too long for Google. Please shorten it.']);
        }

        try {
            $res = $client->updateReply($review, $text);
        } catch (GoogleApiException $e) {
            return $this->back($review)->withInput()->withErrors(['reply' => $e->getMessage()]);
        }
        $review->forceFill([
            'has_reply' => true,
            'reply_comment' => $res['comment'] ?? $text,
            'reply_updated_at' => isset($res['updateTime']) ? \Carbon\Carbon::parse($res['updateTime']) : now(),
            'replied_via' => 'app',
            'replied_by_user_id' => $request->user('web')->id,
            'ai_reply_draft' => null,
        ])->save();
        $audit->log('customer.google_review_replied', $review, null, ['review_id' => $review->review_id]);

        return $this->back($review)->with('status', 'Your reply is posted on Google.');
    }

    public function deleteReply(GoogleReview $review, GoogleBusinessClient $client, AuditLogger $audit)
    {
        $this->authorize('own', $review);
        try {
            $client->deleteReply($review);
        } catch (GoogleApiException $e) {
            return $this->back($review)->withErrors(['reply' => $e->getMessage()]);
        }
        $review->forceFill(['has_reply' => false, 'reply_comment' => null, 'reply_updated_at' => null, 'replied_via' => null, 'replied_by_user_id' => null])->save();
        $audit->log('customer.google_reply_deleted', $review, null, ['review_id' => $review->review_id]);

        return $this->back($review)->with('status', 'Reply removed from Google.');
    }

    /** Connected Google accounts and their Business Profiles. */
    public function locations()
    {
        $accounts = current_business()->googleAccounts()->with(['locations' => fn ($q) => $q->orderBy('title')])->orderBy('created_at')->get();

        return view('customer.google.locations', ['accounts' => $accounts]);
    }

    public function toggleLocation(GoogleLocation $location)
    {
        $this->authorize('own', $location);
        $location->update(['is_enabled' => ! $location->is_enabled]);

        return back()->with('status', $location->title.($location->is_enabled ? ' is shown in your reviews.' : ' is hidden from your reviews.'));
    }

    public function syncLocation(GoogleLocation $location, GoogleReviewSync $sync)
    {
        $this->authorize('own', $location);
        try {
            $n = $sync->syncReviews($location);
        } catch (GoogleApiException $e) {
            return back()->withErrors(['google' => $e->getMessage()]);
        }

        return back()->with('status', $location->title.': '.$n.' review(s) updated from Google.');
    }

    /** Re-read the Business Profiles of a Google account (e.g. after a new location was added on Google). */
    public function syncAccount(GoogleAccount $googleAccount, GoogleReviewSync $sync)
    {
        $this->authorize('own', $googleAccount);
        try {
            $n = $sync->syncLocations($googleAccount);
            foreach ($googleAccount->locations()->where('is_enabled', true)->whereNull('last_synced_at')->limit(5)->get() as $location) {
                $sync->syncReviews($location, 1);
            }
        } catch (GoogleApiException $e) {
            return back()->withErrors(['google' => $e->getMessage()]);
        }

        return back()->with('status', $n.' Business Profile(s) found in '.$googleAccount->email.'.');
    }

    private function back(GoogleReview $review)
    {
        return redirect()->to(\Illuminate\Support\Str::before(url()->previous(route('google.reviews.index')), '#').'#review-'.$review->id)
            ->with('focus_review', $review->id);
    }
}
