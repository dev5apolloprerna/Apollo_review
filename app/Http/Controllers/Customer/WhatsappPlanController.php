<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\WhatsappCreditTransaction;
use App\Models\WhatsappPackage;
use App\Models\WhatsappPackagePurchase;
use App\Services\Whatsapp\WhatsappCredits;

/** WhatsApp message plans and usage of the business. Only its own purchases are listed, never those of its reseller. */
class WhatsappPlanController extends Controller
{
    private function purchases()
    {
        return WhatsappPackagePurchase::where('business_account_id', current_business()->id)->boughtByCustomer()->with('order.invoice', 'payment', 'package')->latest('id');
    }

    public function plans(WhatsappCredits $credits)
    {
        return view('customer.whatsapp-plans', [
            'packages' => WhatsappPackage::onSale()->get(),
            'summary' => $credits->customerSummary(current_business()->id),
            'purchases' => $this->purchases()->paginate(15),
        ]);
    }

    public function usage(WhatsappCredits $credits)
    {
        return view('customer.whatsapp-usage', [
            'summary' => $credits->customerSummary(current_business()->id),
            'purchases' => $this->purchases()->take(10)->get(),
            'transactions' => WhatsappCreditTransaction::where('business_account_id', current_business()->id)
                ->whereHas('purchase', fn ($q) => $q->boughtByCustomer())->with('purchase', 'message.client')->latest('id')->paginate(25),
        ]);
    }
}
