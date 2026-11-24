<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\PhysicalProduct;
use App\Models\ReviewCampaign;
use App\Services\PhysicalOrderService;
use App\Services\Qr\QrCodeService;
use Illuminate\Http\Request;

class StandController extends Controller
{
    public function index()
    {
        return view('customer.stand.index', [
            'product' => PhysicalProduct::where('is_available', true)->first(),
            'campaigns' => current_business()->campaigns()->whereIn('status', ['active', 'paused', 'draft'])->with('profile')->get(),
        ]);
    }

    public function preview(Request $request, ReviewCampaign $campaign, QrCodeService $qr)
    {
        $this->own($campaign);

        return view('customer.stand.preview', [
            'campaign' => $campaign->load('profile'), 'qr' => $qr->dataUri($campaign, 500),
            'product' => PhysicalProduct::where('is_available', true)->firstOrFail(),
            'headline' => $request->query('headline', 'Share Your Experience'), 'subline' => $request->query('subline', 'Scan to tell us how we did'),
            'combo' => $request->query('combo'),
        ]);
    }

    public function approve(Request $request, ReviewCampaign $campaign, PhysicalOrderService $service)
    {
        $this->own($campaign);
        // Wording is restricted to neutral invitations — never "give us 5 stars".
        $data = $request->validate([
            'headline' => 'required|in:Share Your Experience,Tell Us How We Did,Your Feedback Matters',
            'subline' => 'required|in:Scan to tell us how we did,Scan to share your feedback,Scan to leave a review',
            'quantity' => 'required|integer|min:1|max:50', 'combo' => 'nullable|string|max:40', 'approve' => 'accepted',
        ]);
        $design = $service->approveDesign($campaign, $data);
        $product = PhysicalProduct::where('is_available', true)->firstOrFail();
        $cart = $data['combo']
            ? ['type' => 'combo', 'code' => $data['combo'], 'campaign_id' => $campaign->id, 'design_id' => $design->id]
            : ['type' => 'acrylic_stand', 'product_id' => $product->id, 'campaign_id' => $campaign->id, 'quantity' => $data['quantity'], 'design_id' => $design->id];

        return redirect()->route('checkout', ['cart' => base64_encode(json_encode([$cart]))]);
    }
}
