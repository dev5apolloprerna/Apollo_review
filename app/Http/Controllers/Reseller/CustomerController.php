<?php

namespace App\Http\Controllers\Reseller;

use App\Http\Controllers\Controller;
use App\Models\BusinessAccount;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Notifier;
use App\Services\Reseller\ResellerService;
use App\Services\Subscription\EntitlementService;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** Resellers see only their currently assigned customers; never passwords, never unrelated accounts. */
class CustomerController extends Controller
{
    private function account(int $id): BusinessAccount
    {
        abort_unless(current_reseller()->ownsCustomer($id), 404);

        return BusinessAccount::findOrFail($id);
    }

    public function index(Request $request)
    {
        $q = current_reseller()->customers()->with('owner');
        if ($s = $request->query('q')) {
            $q->where('business_accounts.name', 'like', '%'.$s.'%');
        }

        return view('reseller.customers.index', ['customers' => $q->paginate(25)->withQueryString()]);
    }

    public function create()
    {
        return view('reseller.customers.create');
    }

    public function store(Request $request, ResellerService $service)
    {
        $data = $request->validate([
            'business_name' => 'required|string|max:160', 'owner_name' => 'required|string|max:120',
            'email' => (app()->isProduction() ? 'required|email:rfc,dns' : 'required|email:rfc').'|max:190', 'mobile' => ['required', 'regex:/^[6-9]\d{9}$/', 'unique:users,mobile'],
        ]);
        $service->inviteCustomer(current_reseller(), $data);

        return redirect()->route('reseller.customers.invitations')->with('status', 'Invitation sent. The customer will set their own password.');
    }

    public function invitations()
    {
        $ids = current_reseller()->assignments()->pluck('business_account_id');

        return view('reseller.customers.invitations', ['users' => User::whereIn('business_account_id', $ids)->whereNotNull('activation_token')->with('businessAccount')->get()]);
    }

    public function resend(int $user, Notifier $notifier)
    {
        $u = User::whereNotNull('activation_token')->findOrFail($user);
        abort_unless(current_reseller()->ownsCustomer($u->business_account_id), 404);
        $u->forceFill(['activation_token' => hash('sha256', $token = Str::random(48)), 'activation_expires_at' => now()->addDays(7)])->save();
        $notifier->send('customer_invitation', $u, ['name' => $u->name, 'reseller' => current_reseller()->company_name, 'action_url' => route('activation.show', $token)], 'invite:'.$u->id.':'.now()->timestamp);

        return back()->with('status', 'Invitation re-sent.');
    }

    public function show(int $account, EntitlementService $e)
    {
        $acc = $this->account($account);
        $canManage = $acc->reseller_access_allowed;

        return view('reseller.customers.show', [
            'account' => $acc->load('owner'), 'canManage' => $canManage,
            'profiles' => $canManage ? $acc->profiles : collect(),
            'campaigns' => $acc->campaigns->each(fn ($c) => $c->setAttribute('subscription', $e->latestFor($c))),
            // Invoice details only for documents where the reseller is the transaction party.
            'orders' => $acc->orders()->where('reseller_id', current_reseller()->id)->with('items')->latest()->take(20)->get(),
        ]);
    }

    public function remind(int $account, Subscription $subscription, Notifier $notifier)
    {
        $acc = $this->account($account);
        abort_unless($subscription->business_account_id === $acc->id, 404);
        $notifier->send('subscription_renewal_reminder', $acc->owner, [
            'name' => $acc->owner?->name, 'campaign' => $subscription->campaign?->name, 'days' => max(0, (int) now()->diffInDays($subscription->expires_at, false)),
            'expires_on' => $subscription->expires_at?->format('d M Y'),
            'action_url' => route('checkout', ['plan' => $subscription->snapshot('plan_id'), 'campaign' => $subscription->review_campaign_id]),
        ], 'rs_manual_remind:'.$subscription->id.':'.now()->toDateString());

        return back()->with('status', 'Renewal reminder with a secure payment link sent to the customer.');
    }
}
