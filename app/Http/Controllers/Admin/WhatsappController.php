<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\WhatsappMessage;
use App\Services\Whatsapp\WhatsappCloud;
use App\Services\Whatsapp\WhatsappException;
use Illuminate\Http\Request;

/** Connection check and every client message of every business. */
class WhatsappController extends Controller
{
    public function index(Request $request, WhatsappCloud $whatsapp)
    {
        $template = $problem = null;
        try {
            $template = $whatsapp->template();
            WhatsappCloud::components($template, ['customer_name' => 'Test', 'business_name' => 'Test', 'review_link' => url('/w/test')]);
        } catch (WhatsappException $e) {
            $problem = $e->getMessage();
        }
        $health = $healthProblem = null;
        if ($whatsapp->isConfigured()) {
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
            'template' => $template, 'problem' => $problem, 'health' => $health, 'healthProblem' => $healthProblem, 'reports' => $reports,
            'messages' => WhatsappMessage::with('client.businessAccount', 'profile')
                ->when($search !== '', fn ($q) => $q->whereHas('client', fn ($c) => $c->where('name', 'like', "%{$search}%")->orWhere('mobile', 'like', "%{$search}%")))
                ->latest('id')->paginate(40)->withQueryString(),
        ]);
    }
}
