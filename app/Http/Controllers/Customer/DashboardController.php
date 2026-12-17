<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\FeedbackSession;
use App\Models\ReviewEvent;
use App\Models\Subscription;
use App\Services\Subscription\CustomerPlanVisibility;
use App\Services\Subscription\EntitlementService;
use App\Services\Whatsapp\WhatsappCredits;

class DashboardController extends Controller
{
    public function index(EntitlementService $entitlements, CustomerPlanVisibility $plans, WhatsappCredits $credits)
    {
        $account = current_business();
        $campaignIds = $account->campaigns()->pluck('id');
        $subs = Subscription::where('business_account_id', $account->id)->whereNotIn('status', ['pending_payment', 'cancelled'])->with('campaign', 'purchases.order')->get();
        $managed = $subs->filter(fn ($s) => $s->isUsable() && $plans->visible($s) === null)->count();
        $subs = $subs->map(fn ($s) => $plans->visible($s))->filter()->values();
        $usable = $subs->filter->isUsable();
        $events = ReviewEvent::whereIn('review_campaign_id', $campaignIds)->selectRaw('type, COUNT(*) c')->groupBy('type')->pluck('c', 'type');
        $ratings = FeedbackSession::whereIn('review_campaign_id', $campaignIds)->whereNotNull('sentiment_score')->avg('sentiment_score');

        return view('customer.dashboard', [
            'account' => $account,
            'trial' => $entitlements->trialSubscription($account),
            'metrics' => [
                'profiles' => $account->profiles()->count(),
                'campaigns' => $campaignIds->count(),
                'active_campaigns' => $account->campaigns()->where('status', 'active')->count(),
                'expired' => $subs->groupBy('review_campaign_id')->filter(fn ($g) => ! $g->contains(fn ($s) => $s->isUsable()))->count(),
                'scans' => (int) ($events['visit'] ?? 0),
                'completions' => (int) ($events['completed'] ?? 0),
                'drafts' => (int) ($events['ai_success'] ?? 0),
                'google_clicks' => (int) ($events['google_click'] ?? 0) + (int) ($events['direct_google_click'] ?? 0),
                'avg_rating' => $ratings ? round(1 + $ratings * 4, 1) : null,
                'ai_remaining' => $usable->sum(fn ($s) => $s->aiRemaining()),
                'stand_orders' => $account->orders()->where('purchaser_type', 'customer')->whereHas('items', fn ($q) => $q->where('item_type', 'acrylic_stand'))->count(),
            ],
            'managed' => $managed,
            'whatsapp' => $credits->customerSummary($account->id),
            'subscriptions' => $subs->sortBy('expires_at'),
            'upcoming' => $usable->filter(fn ($s) => $s->expires_at->diffInDays(now()) <= 15)->sortBy('expires_at'),
            'invoices' => $account->invoices()->latest('issued_at')->take(5)->get(),
            'reseller' => $account->currentReseller(),
        ]);
    }
}
