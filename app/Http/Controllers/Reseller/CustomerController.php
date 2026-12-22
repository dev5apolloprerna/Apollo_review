<?php

namespace App\Http\Controllers\Reseller;

use App\Http\Controllers\Controller;
use App\Models\BusinessAccount;
use App\Models\Subscription;
use App\Models\User;
use App\Services\Notifier;
use App\Services\Reseller\ResellerService;
use App\Services\Subscription\EntitlementService;
use App\Support\Gstin;
use App\Support\Mobile;
use Illuminate\Http\Request;

/**
 * Resellers see ONLY their currently assigned customers (reseller_customer_assignments.is_current);
 * never another reseller's customers. Every lookup goes through current_reseller().
 *
 * Customers added by a reseller get an AUTO-GENERATED password: it is emailed to the customer and shown to the
 * reseller ONCE (copy / WhatsApp share). It is never stored in plain text, and the customer must set their own
 * password on first login.
 */
class CustomerController extends Controller
{
    private function account(int $id): BusinessAccount
    {
        abort_unless(current_reseller()->ownsCustomer($id), 404);

        return BusinessAccount::findOrFail($id);
    }

    /** Shown once on the next page (session flash), never stored. */
    private function flashLogin(array $result): array
    {
        $u = $result['user'];

        return [
            'business' => $u->businessAccount?->name, 'name' => $u->name, 'email' => $u->email, 'mobile' => $u->mobile,
            'password' => $result['password'], 'login_url' => route('login'), 'emailed' => $result['emailed'],
        ];
    }

    public function index(Request $request)
    {
        $q = current_reseller()->customers()->with('owner');
        if ($s = trim((string) $request->query('q'))) {
            $mobile = Mobile::normalize($s);
            $q->where(fn ($w) => $w->where('business_accounts.name', 'like', '%'.$s.'%')
                ->orWhereHas('owner', fn ($o) => $o->where('email', 'like', '%'.$s.'%')->when($mobile, fn ($m) => $m->orWhere('mobile', $mobile))));
        }

        return view('reseller.customers.index', ['customers' => $q->paginate(25)->withQueryString()]);
    }

    public function create()
    {
        return view('reseller.customers.create', ['states' => Gstin::STATES]);
    }

    public function store(Request $request, ResellerService $service)
    {
        // Country code from the dropdown (India +91 by default); the number is saved without it.
        $cc = Mobile::code($request->input('country_code'));
        $request->merge(['mobile' => Mobile::normalize($request->input('mobile'), $cc), 'email' => strtolower((string) $request->input('email')),
            'gstin' => strtoupper(preg_replace('/\s+/', '', (string) $request->input('gstin'))) ?: null]);
        // Same fields and rules as the customer signup page (21 Dec 2026): 10-digit mobile, optional GST / City / State / Country.
        $data = $request->validate([
            'business_name' => 'required|string|max:160', 'owner_name' => 'required|string|max:120',
            'email' => (app()->isProduction() ? 'required|email:rfc,dns' : 'required|email:rfc').'|max:190',
            'country_code' => Mobile::codeRule(),
            'mobile' => ['required', fn ($a, $v, $fail) => preg_match('/^\d{10}$/', (string) $v) && ($cc !== Mobile::DEFAULT_COUNTRY || Mobile::isValid($v, $cc)) ? null
                : $fail($cc === Mobile::DEFAULT_COUNTRY ? Mobile::invalidMessage($cc) : 'Enter a 10-digit mobile number (without +'.$cc.').'), 'unique:users,mobile'],
            // City, State, Country, GST: India = state list + GST check; other country = typed state / city, no GST.
        ] + \App\Support\Location::rules($request) + [
        ], [
            'gstin.size' => 'A GST number has 15 characters.',
            // Deliberately does not say which reseller owns the number.
            'mobile.unique' => 'This mobile number is already registered with Apollo Review. Each customer can be added only once — contact support if this customer should be yours.',
        ]);
        $result = $service->createCustomer(current_reseller(), ['country_code' => $cc] + $data);

        return redirect()->route('reseller.customers.show', $result['user']->business_account_id)
            ->with('new_login', $this->flashLogin($result))
            ->with('status', 'Customer created with an auto-generated password. Share the login below, then set up their profile, questions and QR.');
    }

    /** Customers who have not yet set their own password (auto-generated password or old-style invitation). */
    public function invitations()
    {
        $ids = current_reseller()->assignments()->pluck('business_account_id');

        return view('reseller.customers.invitations', ['users' => User::whereIn('business_account_id', $ids)
            ->where(fn ($q) => $q->where('must_change_password', true)->orWhereNotNull('activation_token'))
            ->with('businessAccount')->latest()->get()]);
    }

    /** "Reset & resend login": new auto-generated password, emailed + shown once. */
    public function resend(int $user, ResellerService $service)
    {
        $u = User::findOrFail($user);
        abort_unless(current_reseller()->ownsCustomer((int) $u->business_account_id), 404);
        $result = $service->resetCustomerPassword(current_reseller(), $u);

        return back()->with('new_login', $this->flashLogin($result))
            ->with('status', 'A new password was generated'.($result['emailed'] ? ' and emailed to the customer.' : '. The email could not be sent — share it below.'));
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
