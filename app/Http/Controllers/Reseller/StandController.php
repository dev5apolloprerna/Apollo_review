<?php

namespace App\Http\Controllers\Reseller;

use App\Http\Controllers\Controller;
use App\Models\BusinessAccount;
use App\Models\PhysicalProduct;
use App\Models\ReviewCampaign;
use App\Services\Billing\CheckoutService;
use App\Services\Billing\PricingService;
use App\Services\PhysicalOrderService;
use App\Services\Qr\QrCodeService;
use App\Support\Gstin;
use Illuminate\Http\Request;

/**
 * Acrylic QR stand that a reseller orders and pays online for one of its customers (21 Dec 2026).
 * Same flow as the business's own order: the artwork is approved (PhysicalOrderService::approveDesign), checkout
 * adds the delivery charge and GST, the reseller's product discount for the stand is taken off up front, and Apollo's
 * invoice is issued to the reseller. Admin prints and ships it (Admin → Acrylic Stand Orders).
 */
class StandController extends Controller
{
    private const HEADLINES = ['Share Your Experience', 'Tell Us How We Did', 'Your Feedback Matters'];

    private const SUBLINES = ['Scan to tell us how we did', 'Scan to share your feedback', 'Scan to leave a review'];

    private function account(int $id): BusinessAccount
    {
        abort_unless(current_reseller()->ownsCustomer($id), 404);

        return BusinessAccount::findOrFail($id);
    }

    private function product(): ?PhysicalProduct
    {
        return PhysicalProduct::where('is_available', true)->where('reseller_eligible', true)->first();
    }

    /** Price per stand for this reseller: customer price − the reseller's stand discount. */
    private function prices(PhysicalProduct $product, PricingService $pricing): array
    {
        $price = $pricing->productPrice($product);

        return ['customer' => $price, 'net' => $price - $pricing->resellerDiscount(current_reseller(), 'acrylic_stand', $product->id, $price)];
    }

    private function campaigns(BusinessAccount $acc)
    {
        return $acc->campaigns()->whereIn('status', ['active', 'paused', 'draft'])->whereHas('profile')->with('profile')->get();
    }

    /** The stand as a product the reseller can buy, and its customers to order it for. */
    public function index(Request $request, PricingService $pricing)
    {
        $product = $this->product();
        $customers = current_reseller()->customers()
            ->when(trim((string) $request->query('q')), fn ($q, $s) => $q->where('business_accounts.name', 'like', "%{$s}%"))
            ->withCount(['campaigns' => fn ($q) => $q->whereIn('status', ['active', 'paused', 'draft'])])
            ->orderBy('business_accounts.name')->paginate(25)->withQueryString();

        return view('reseller.stand.index', ['product' => $product, 'prices' => $product ? $this->prices($product, $pricing) : null, 'customers' => $customers]);
    }

    public function form(Request $request, int $account, PricingService $pricing, QrCodeService $qr)
    {
        $acc = $this->account($account);
        $product = $this->product();
        abort_unless($product, 404);
        $campaigns = $this->campaigns($acc);
        $campaign = $campaigns->firstWhere('id', $request->integer('campaign')) ?? $campaigns->first();
        $profile = $campaign?->profile;

        return view('reseller.stand.form', [
            'account' => $acc, 'product' => $product, 'prices' => $this->prices($product, $pricing), 'campaigns' => $campaigns, 'campaign' => $campaign,
            'qr' => $campaign ? $qr->dataUri($campaign, 400) : null, 'headlines' => self::HEADLINES, 'sublines' => self::SUBLINES, 'states' => Gstin::STATES,
            'ship' => ['name' => $acc->owner?->name, 'mobile' => $acc->owner?->mobile, 'address' => $profile?->address, 'city' => $profile?->city ?: $acc->city,
                'state_code' => array_search($profile?->state ?: $acc->state, Gstin::STATES, true) ?: '24'],
            'billTo' => CustomerPaymentController::billingSnapshot(current_reseller()),
        ]);
    }

    public function store(Request $request, int $account, PhysicalOrderService $stands, CheckoutService $checkout)
    {
        $acc = $this->account($account);
        $product = $this->product();
        abort_unless($product, 404);
        $data = $request->validate([
            'campaign_id' => 'required|integer', 'headline' => 'required|in:'.implode(',', self::HEADLINES), 'subline' => 'required|in:'.implode(',', self::SUBLINES),
            'quantity' => "required|integer|min:{$product->min_quantity}|max:{$product->max_quantity}",
            'ship_name' => 'required|string|max:120', 'ship_mobile' => 'required|string|max:20', 'ship_address' => 'required|string|max:255', 'ship_city' => 'required|string|max:100',
            'ship_state_code' => 'required|in:'.implode(',', array_keys(Gstin::STATES)), 'ship_pin' => ['required', 'regex:/^\d{6}$/'],
            'approve' => 'accepted', 'confirm' => 'accepted',
        ], ['approve.accepted' => 'Please approve the stand artwork.', 'confirm.accepted' => 'Please confirm the purchase.', 'ship_pin.regex' => 'Enter a 6-digit PIN code.']);
        $campaign = $this->campaigns($acc)->firstWhere('id', (int) $data['campaign_id']);
        abort_unless($campaign instanceof ReviewCampaign, 404);
        $billing = CustomerPaymentController::billingSnapshot(current_reseller());
        if (empty($billing['legal_name']) || empty($billing['state_code'])) {
            return redirect()->route('reseller.profile')->withErrors(['billing' => 'Add your company name and address in Profile first (GST details are optional).']);
        }

        $design = $stands->approveDesign($campaign, ['headline' => $data['headline'], 'subline' => $data['subline'], 'quantity' => (int) $data['quantity']]);
        $shipping = ['name' => $data['ship_name'], 'address' => $data['ship_address'], 'city' => $data['ship_city'], 'state' => Gstin::STATES[$data['ship_state_code']],
            'state_code' => $data['ship_state_code'], 'pin_code' => $data['ship_pin'], 'mobile' => $data['ship_mobile']];
        $order = $checkout->build(
            [['type' => 'acrylic_stand', 'product_id' => $product->id, 'campaign_id' => $campaign->id, 'quantity' => (int) $data['quantity'], 'design_id' => $design->id]],
            $billing, $shipping,
            ['business_account_id' => $acc->id, 'reseller' => current_reseller(), 'purchaser' => 'reseller', 'channel' => 'reseller_referral', 'payment_method' => 'gateway', 'reseller_pays' => true],
        );

        return redirect()->route('reseller.customer-payments.pay', $order);
    }
}
