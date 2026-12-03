<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\FeedbackSession;
use App\Models\ReviewDraft;
use Illuminate\Http\Request;

/** Private feedback, kept distinct from AI drafts, scans, Google clicks and (never-claimed) published reviews. */
class FeedbackController extends Controller
{
    public function index(Request $request)
    {
        $ids = current_business()->campaigns()->pluck('id');
        $q = FeedbackSession::whereIn('review_campaign_id', $ids)->whereNotNull('completed_at')->with('campaign.profile', 'productService')->latest('completed_at');
        if ($c = $request->integer('campaign')) {
            $q->where('review_campaign_id', $c);
        }
        if ($s = $request->query('sentiment')) {
            $q->where('sentiment', $s);
        }
        if (array_key_exists($b = (string) $request->query('rating'), \App\Support\RatingFlow::BUCKETS)) {
            $q->where('rating_bucket', $b);
        }
        if ($from = $request->date('from')) {
            $q->where('completed_at', '>=', $from->startOfDay());
        }
        if ($to = $request->date('to')) {
            $q->where('completed_at', '<=', $to->endOfDay());
        }

        $base = FeedbackSession::whereIn('review_campaign_id', $ids)->whereNotNull('completed_at');

        return view('customer.feedback.index', [
            'sessions' => $q->withCount('drafts')->paginate(25)->withQueryString(),
            'campaigns' => current_business()->campaigns,
            'counts' => (clone $base)->selectRaw('rating_bucket, COUNT(*) c')->groupBy('rating_bucket')->pluck('c', 'rating_bucket'),
            'total' => (clone $base)->count(),
            'average' => (clone $base)->whereNotNull('overall_rating')->selectRaw('AVG(overall_rating * 5.0 / overall_rating_max) a')->value('a'),
        ]);
    }

    public function show(FeedbackSession $session)
    {
        // Integer comparison: some MySQL drivers return foreign keys as strings, which made === fail (404).
        abort_unless((int) $session->campaign?->business_account_id === (int) current_business()->id, 404);

        return view('customer.feedback.show', ['session' => $session->load('answers.question', 'drafts', 'campaign.profile', 'productService', 'events')]);
    }

    public function drafts()
    {
        $ids = current_business()->campaigns()->pluck('id');

        return view('customer.feedback.drafts', [
            'drafts' => ReviewDraft::whereHas('session', fn ($q) => $q->whereIn('review_campaign_id', $ids))->with('session.campaign')->latest()->paginate(25),
        ]);
    }
}
