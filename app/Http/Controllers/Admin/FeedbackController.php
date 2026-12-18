<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BusinessAccount;
use App\Models\FeedbackSession;
use App\Support\RatingFlow;
use Illuminate\Http\Request;

/** All end-customer feedback and AI review drafts across every business, read-only. */
class FeedbackController extends Controller
{
    public function index(Request $request)
    {
        $q = FeedbackSession::whereNotNull('completed_at')
            ->with('campaign.businessAccount', 'campaign.profile', 'productService', 'whatsappMessage.client')->withCount('drafts')->latest('completed_at');

        if ($account = $request->integer('account')) {
            $q->whereHas('campaign', fn ($c) => $c->where('business_account_id', $account));
        }
        if ($s = trim((string) $request->query('q'))) {
            $q->where(fn ($w) => $w->where('additional_comments', 'like', "%{$s}%")
                ->orWhereHas('campaign', fn ($c) => $c->where('name', 'like', "%{$s}%")->orWhere('public_id', $s)
                    ->orWhereHas('businessAccount', fn ($b) => $b->where('name', 'like', "%{$s}%"))));
        }
        if (array_key_exists($b = (string) $request->query('rating'), RatingFlow::BUCKETS)) {
            $q->where('rating_bucket', $b);
        }
        if ($sent = $request->query('sentiment')) {
            $q->where('sentiment', $sent);
        }
        if ($request->query('ai') === 'yes') {
            $q->has('drafts');
        } elseif ($request->query('ai') === 'no') {
            $q->doesntHave('drafts');
        }
        if ($from = $request->date('from')) {
            $q->where('completed_at', '>=', $from->startOfDay());
        }
        if ($to = $request->date('to')) {
            $q->where('completed_at', '<=', $to->endOfDay());
        }

        return view('admin.feedback.index', [
            'sessions' => $q->paginate(40)->withQueryString(),
            'account' => $account ? BusinessAccount::find($account) : null,
            'counts' => FeedbackSession::whereNotNull('completed_at')->selectRaw('rating_bucket, COUNT(*) c')->groupBy('rating_bucket')->pluck('c', 'rating_bucket'),
        ]);
    }

    public function show(FeedbackSession $session)
    {
        $session->load('answers.question', 'drafts', 'campaign.businessAccount', 'campaign.profile', 'productService', 'events', 'whatsappMessage.client');
        // "View full review" popup on the list: only the detail part, same content as the page.
        if (request()->ajax()) {
            return response()->view('shared.feedback-modal', ['session' => $session, 'account' => $session->campaign->businessAccount])->header('Cache-Control', 'no-store');
        }

        return view('admin.feedback.show', ['session' => $session]);
    }
}
