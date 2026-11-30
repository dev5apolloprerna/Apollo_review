<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BusinessAccount;
use App\Models\BusinessProfile;
use App\Models\Reseller;
use App\Models\ReviewCampaign;
use App\Services\AuditLogger;
use App\Services\Reseller\ResellerService;
use App\Services\Subscription\EntitlementService;
use App\Services\Subscription\ExtensionService;
use Illuminate\Http\Request;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $q = BusinessAccount::with('owner', 'resellerAssignment.reseller')->withCount('campaigns')->latest();
        if ($s = $request->query('q')) {
            $q->where(fn ($w) => $w->where('name', 'like', "%{$s}%")->orWhereHas('users', fn ($u) => $u->where('email', 'like', "%{$s}%")->orWhere('mobile', 'like', "%{$s}%")));
        }
        if ($st = $request->query('status')) {
            $q->where('status', $st);
        }
        if ($r = $request->integer('reseller')) {
            $q->whereHas('resellerAssignment', fn ($a) => $a->where('reseller_id', $r));
        }

        return view('admin.customers.index', ['accounts' => $q->paginate(30)->withQueryString(), 'resellers' => Reseller::orderBy('company_name')->get(['id', 'company_name'])]);
    }

    public function show(BusinessAccount $account, EntitlementService $e)
    {
        $campaignIds = $account->campaigns()->pluck('id');
        $feedback = \App\Models\FeedbackSession::whereIn('review_campaign_id', $campaignIds)->whereNotNull('completed_at');
        $events = \App\Models\ReviewEvent::whereIn('review_campaign_id', $campaignIds)->selectRaw('type, COUNT(*) c')->groupBy('type')->pluck('c', 'type');

        return view('admin.customers.show', [
            'stats' => [
                'QR scans' => (int) ($events['visit'] ?? 0),
                'Feedback received' => (clone $feedback)->count(),
                'Average rating' => ($avg = (clone $feedback)->whereNotNull('overall_rating')->selectRaw('AVG(overall_rating * 5.0 / overall_rating_max) a')->value('a')) ? number_format($avg, 1).' ★' : '—',
                'Poor ratings' => (clone $feedback)->where('rating_bucket', 'poor')->count(),
                'AI review drafts' => \App\Models\ReviewDraft::whereHas('session', fn ($q) => $q->whereIn('review_campaign_id', $campaignIds))->count(),
                'Google clicks' => (int) ($events['google_click'] ?? 0) + (int) ($events['direct_google_click'] ?? 0),
            ],
            'recentFeedback' => (clone $feedback)->with('campaign', 'productService')->withCount('drafts')->latest('completed_at')->take(15)->get(),
            'account' => $account->load('users', 'profiles.industry', 'resellerAssignment.reseller', 'billingProfiles'),
            'campaigns' => $account->campaigns()->with('profile')->get()->each(fn ($c) => $c->setAttribute('subscription', $e->latestFor($c))),
            'subscriptions' => $account->subscriptions()->with('campaign', 'extensions.admin')->latest()->get(),
            'orders' => $account->orders()->with('invoice')->latest()->take(25)->get(),
            'aiUsage' => \App\Models\AiUsageLog::where('business_account_id', $account->id)->selectRaw('request_type, status, COUNT(*) c')->groupBy('request_type', 'status')->get(),
            'complimentary' => \App\Models\ComplimentaryEntitlement::where('business_account_id', $account->id)->with('admin')->latest()->get(),
            'resellers' => Reseller::whereIn('status', ['approved', 'active'])->orderBy('company_name')->get(['id', 'company_name', 'code']),
            'transfers' => \App\Models\ResellerCustomerTransferLog::where('business_account_id', $account->id)->with('admin')->latest()->get(),
        ]);
    }

    public function status(Request $request, BusinessAccount $account, AuditLogger $audit)
    {
        $data = $request->validate(['status' => 'required|in:active,suspended,deleted', 'reason' => 'required|string|max:500']);
        $before = $account->status;
        $account->update(['status' => $data['status']]);
        $audit->log('customer.status', $account, ['status' => $before], ['status' => $data['status']], $data['reason']);

        return back()->with('status', 'Account status updated.');
    }

    public function notes(Request $request, BusinessAccount $account)
    {
        $account->update($request->validate(['admin_notes' => 'nullable|string|max:5000']));

        return back()->with('status', 'Notes saved.');
    }

    public function transfer(Request $request, BusinessAccount $account, ResellerService $service)
    {
        $data = $request->validate(['reseller_id' => 'nullable|exists:resellers,id', 'reason' => 'required|string|max:500']);
        $service->transfer($account, $data['reseller_id'] ? Reseller::find($data['reseller_id']) : null, $request->user('admin'), $data['reason']);

        return back()->with('status', 'Reseller attribution updated (earned commissions unchanged).');
    }

    public function grantQr(Request $request, BusinessAccount $account, ExtensionService $service)
    {
        $data = $request->validate(['days' => 'required|integer|min:1|max:1095', 'ai' => 'required|integer|min:0|max:100000', 'reason' => 'required|string|max:500']);
        $service->grantComplimentaryQr($account, $request->user('admin'), $data['days'], $data['ai'], $data['reason']);

        return back()->with('status', 'Complimentary QR entitlement granted (no invoice or revenue recorded).');
    }

    public function grantSubscription(Request $request, ReviewCampaign $campaign, ExtensionService $service)
    {
        $data = $request->validate(['days' => 'required|integer|min:1|max:1095', 'ai' => 'required|integer|min:0|max:100000', 'reason' => 'required|string|max:500']);
        $service->grantComplimentarySubscription($campaign, $request->user('admin'), $data['days'], $data['ai'], $data['reason']);

        return back()->with('status', 'Complimentary subscription granted.');
    }

    public function campaigns(Request $request)
    {
        $q = ReviewCampaign::with('businessAccount', 'profile')->latest();
        if ($s = $request->query('q')) {
            $q->where(fn ($w) => $w->where('name', 'like', "%{$s}%")->orWhere('public_id', $s));
        }

        return view('admin.simple-table', ['title' => 'QR campaigns', 'rows' => $q->paginate(40)->withQueryString(), 'columns' => [
            'Campaign' => fn ($c) => $c->name, 'Public ID' => fn ($c) => $c->public_id, 'Customer' => fn ($c) => $c->businessAccount->name,
            'Profile' => fn ($c) => $c->profile?->name, 'Status' => fn ($c) => label($c->status), 'Created' => fn ($c) => $c->created_at->format('d M Y'),
        ], 'link' => fn ($c) => route('admin.customers.show', $c->business_account_id)]);
    }

    public function profiles(Request $request)
    {
        return view('admin.simple-table', ['title' => 'Business profiles', 'rows' => BusinessProfile::with('businessAccount', 'industry')->latest()->paginate(40), 'columns' => [
            'Profile' => fn ($p) => $p->name, 'Customer' => fn ($p) => $p->businessAccount->name, 'Industry' => fn ($p) => $p->industry?->name ?? $p->custom_industry,
            'City' => fn ($p) => $p->city, 'Language' => fn ($p) => $p->preferred_language, 'Active' => fn ($p) => $p->is_active ? 'Yes' : 'No',
        ], 'link' => fn ($p) => route('admin.customers.show', $p->business_account_id)]);
    }
}
