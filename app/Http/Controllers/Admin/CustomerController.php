<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BusinessAccount;
use App\Models\BusinessProfile;
use App\Models\Reseller;
use App\Models\ReviewCampaign;
use App\Services\AuditLogger;
use App\Services\BusinessDeletionService;
use App\Services\Reseller\ResellerService;
use App\Services\Subscription\EntitlementService;
use App\Services\Subscription\ExtensionService;
use App\View\Cells;
use Illuminate\Http\Request;
use Illuminate\Support\HtmlString;

class CustomerController extends Controller
{
    public function index(Request $request)
    {
        $q = BusinessAccount::with(['owner', 'resellerAssignment.reseller', 'profiles' => fn ($p) => $p->select('id', 'business_account_id', 'name')->oldest()])->withCount('campaigns')->latest();
        if ($s = $request->query('q')) {
            $q->where(fn ($w) => $w->where('name', 'like', "%{$s}%")->orWhereHas('users', fn ($u) => $u->where('email', 'like', "%{$s}%")->orWhere('mobile', 'like', "%{$s}%")));
        }
        if ($st = $request->query('status')) {
            $q->where('status', $st);
        } else {
            $q->where('status', '!=', 'deleted'); // deleted customers: choose "Deleted" in the status filter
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
            'subscriptions' => $account->subscriptions()->with('campaign', 'extensions.admin', 'purchases.order.reseller')->latest()->get(),
            'orders' => $account->orders()->with('invoice', 'reseller')->latest()->take(25)->get(),
            'whatsappPurchases' => \App\Models\WhatsappPackagePurchase::where('business_account_id', $account->id)->with('reseller', 'order', 'payment')->latest('id')->get(),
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

    /**
     * Delete a customer (business account) with all its business profiles. Confirmed by typing the business name.
     * Login is disabled, QR codes stop collecting feedback; invoices, payments and commissions are retained.
     */
    public function destroy(Request $request, BusinessAccount $account, BusinessDeletionService $service)
    {
        $data = $request->validate([
            'reason' => 'required|string|max:500',
            'confirm_name' => ['required', 'string', function ($a, $v, $fail) use ($account) {
                if (mb_strtolower(trim($v)) !== mb_strtolower(trim($account->name))) {
                    $fail('Type the customer’s business name exactly to confirm.');
                }
            }],
        ]);
        $name = $account->name;
        $service->deleteAccount($account, $data['reason']);

        return redirect()->route('admin.customers.index')->with('status', "Customer “{$name}” was deleted.");
    }

    /** Delete one business profile of a customer. */
    public function destroyProfile(Request $request, BusinessProfile $profile, BusinessDeletionService $service)
    {
        $data = $request->validate(['reason' => 'required|string|max:500']);
        $accountId = $profile->business_account_id;
        $name = $profile->name;
        $service->deleteProfile($profile, $data['reason']);

        return redirect()->route('admin.customers.show', $accountId)->with('status', "Business profile “{$name}” was deleted.");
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

    /** QR campaigns of all customers. ?account= / ?profile= narrow the list to one customer / one business profile. */
    public function campaigns(Request $request)
    {
        $q = ReviewCampaign::with('businessAccount', 'profile')->whereHas('businessAccount')->latest();
        if ($s = $request->query('q')) {
            $q->where(fn ($w) => $w->where('name', 'like', "%{$s}%")->orWhere('public_id', $s)
                ->orWhereHas('businessAccount', fn ($a) => $a->where('name', 'like', "%{$s}%"))->orWhereHas('profile', fn ($p) => $p->where('name', 'like', "%{$s}%")));
        }
        [$filter, $q] = $this->narrow($request, $q);

        return view('admin.simple-table', ['title' => 'QR campaigns', 'filter' => $filter, 'rows' => $q->paginate(40)->withQueryString(), 'columns' => [
            'Campaign' => fn ($c) => $c->name, 'Public ID' => fn ($c) => $c->public_id, 'Customer' => fn ($c) => $this->customerLink($c->businessAccount),
            'Business profile' => fn ($c) => $c->profile ? Cells::business($c->profile, null, 28, $c->profile->trashed() ? '(deleted)' : null) : null, 'Status' => fn ($c) => label($c->status), 'Created' => fn ($c) => $c->created_at->format('d M Y'),
        ], 'link' => fn ($c) => route('admin.customers.show', $c->business_account_id).'#campaigns']);
    }

    /** Business profiles of all customers, with a link to each profile's QR campaigns. ?account= narrows to one customer. */
    public function profiles(Request $request)
    {
        $q = BusinessProfile::with('businessAccount', 'industry')->withCount('campaigns')->whereHas('businessAccount')->latest();
        if ($s = $request->query('q')) {
            $q->where(fn ($w) => $w->where('name', 'like', "%{$s}%")->orWhere('slug', 'like', "%{$s}%")->orWhere('city', 'like', "%{$s}%")
                ->orWhereHas('businessAccount', fn ($a) => $a->where('name', 'like', "%{$s}%")));
        }
        [$filter, $q] = $this->narrow($request, $q, false);

        return view('admin.simple-table', ['title' => 'Business profiles', 'filter' => $filter, 'rows' => $q->paginate(40)->withQueryString(), 'columns' => [
            'Profile' => fn ($p) => Cells::business($p, null, 30, $p->slug ? '/'.$p->slug : null), 'Customer' => fn ($p) => $this->customerLink($p->businessAccount), 'Industry' => fn ($p) => $p->industry?->name ?? $p->custom_industry,
            'QR codes' => fn ($p) => $p->campaigns_count,
            'City' => fn ($p) => $p->city, 'Language' => fn ($p) => $p->preferred_language, 'Active' => fn ($p) => $p->is_active ? 'Yes' : 'No',
        ], 'link' => fn ($p) => route('admin.customers.show', $p->business_account_id).'#profiles']);
    }

    /** Applies ?account= (and ?profile= for campaigns) and returns a "Showing …" note for the page. */
    private function narrow(Request $request, $q, bool $byProfile = true): array
    {
        $filter = null;
        if ($byProfile && ($id = $request->integer('profile')) && ($profile = BusinessProfile::withTrashed()->find($id))) {
            $q->where('business_profile_id', $profile->id);
            $filter = 'business profile “'.$profile->name.'”';
        } elseif (($id = $request->integer('account')) && ($account = BusinessAccount::find($id))) {
            $q->where('business_account_id', $account->id);
            $filter = 'customer “'.$account->name.'”';
        }

        return [$filter, $q];
    }

    private function customerLink(?BusinessAccount $account): ?HtmlString
    {
        return $account ? new HtmlString('<a href="'.e(route('admin.customers.show', $account)).'" class="text-brand-700 hover:underline">'.e($account->name).'</a>') : null;
    }
}
