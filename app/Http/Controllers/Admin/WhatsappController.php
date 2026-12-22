<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\WhatsappMessage;
use App\Models\WhatsappPackagePurchase;
use App\Services\Whatsapp\WhatsappCloud;
use App\Services\Whatsapp\WhatsappException;
use Illuminate\Http\Request;

/** Connection check and every client message of every business. */
class WhatsappController extends Controller
{
    /** Every sold message package: who bought it, for which business, and how much is left. */
    public function purchases(Request $request)
    {
        $search = trim((string) $request->query('q'));

        return view('admin.simple-table', [
            'title' => 'WhatsApp package purchases',
            'rows' => WhatsappPackagePurchase::with('businessAccount', 'reseller', 'order', 'payment')
                ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w->where('package_name', 'like', "%{$search}%")
                    ->orWhereHas('businessAccount', fn ($b) => $b->where('name', 'like', "%{$search}%"))
                    ->orWhereHas('order', fn ($o) => $o->where('number', 'like', "%{$search}%"))
                    ->orWhereHas('payment', fn ($p) => $p->where('gateway_payment_id', $search))))
                ->latest('id')->paginate(40)->withQueryString(),
            'columns' => [
                'Date' => fn ($p) => $p->created_at->format('d M Y'), 'Business' => fn ($p) => $p->businessAccount?->name, 'Package' => fn ($p) => $p->package_name,
                'Purchased by' => fn ($p) => $p->purchaser_type === 'reseller' ? 'Reseller: '.$p->reseller?->company_name : 'Customer',
                'Messages' => fn ($p) => number_format($p->messages_total), 'Used' => fn ($p) => number_format($p->messages_used), 'Available' => fn ($p) => $p->displayStatus() === 'active' ? number_format($p->remaining()) : '0',
                'Amount' => fn ($p) => inr($p->amount_paid), 'Transaction ID' => fn ($p) => $p->payment?->gateway_payment_id ?? ($p->order?->payment_method === 'wallet' ? 'Wallet' : '—'), 'Expires' => fn ($p) => $p->expiryLabel(), 'Status' => fn ($p) => badge($p->displayStatus()),
            ],
            'link' => fn ($p) => route('admin.customers.show', $p->business_account_id),
        ]);
    }

    public function index(Request $request, WhatsappCloud $whatsapp)
    {
        // The page shows only the client list. The Meta connection check (template, number health) is no longer
        // at the top and runs only when asked for (?check=1), so the list opens without calling Meta.
        $check = $request->boolean('check');
        $template = $problem = null;
        if ($check) {
            try {
                $template = $whatsapp->template();
                WhatsappCloud::components($template, ['customer_name' => 'Test', 'business_name' => 'Test', 'review_link' => url('/w/test')]);
            } catch (WhatsappException $e) {
                $problem = $e->getMessage();
            }
        }
        $health = $healthProblem = null;
        if ($check && $whatsapp->isConfigured()) {
            try {
                $health = $whatsapp->health();
            } catch (WhatsappException $e) {
                $healthProblem = $e->getMessage();
            }
        }
        // Only Meta's delivery reports (webhook) can move a message past "sent".
        $reports = WhatsappMessage::whereNotNull('wa_message_id')->whereIn('status', ['delivered', 'read', 'failed'])->exists();
        $search = trim((string) $request->query('q'));

        return view('admin.whatsapp', [
            'check' => $check, 'template' => $template, 'problem' => $problem, 'health' => $health, 'healthProblem' => $healthProblem, 'reports' => $reports,
            'messages' => WhatsappMessage::with('client.businessAccount', 'profile')
                ->when($search !== '', fn ($q) => $q->whereHas('client', fn ($c) => $c->where('name', 'like', "%{$search}%")->orWhere('mobile', 'like', "%{$search}%")))
                ->latest('id')->paginate(40)->withQueryString(),
        ]);
    }
}
