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
        $q = FeedbackSession::whereIn('review_campaign_id', $ids)->whereNotNull('completed_at')->with('campaign', 'productService')->latest('completed_at');
        if ($c = $request->integer('campaign')) {
            $q->where('review_campaign_id', $c);
        }
        if ($s = $request->query('sentiment')) {
            $q->where('sentiment', $s);
        }

        return view('customer.feedback.index', ['sessions' => $q->paginate(25)->withQueryString(), 'campaigns' => current_business()->campaigns]);
    }

    public function show(FeedbackSession $session)
    {
        abort_unless($session->campaign->business_account_id === current_business()->id, 404);

        return view('customer.feedback.show', ['session' => $session->load('answers.question', 'drafts', 'campaign', 'productService')]);
    }

    public function drafts()
    {
        $ids = current_business()->campaigns()->pluck('id');

        return view('customer.feedback.drafts', [
            'drafts' => ReviewDraft::whereHas('session', fn ($q) => $q->whereIn('review_campaign_id', $ids))->with('session.campaign')->latest()->paginate(25),
        ]);
    }
}
