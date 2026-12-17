<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\BusinessProfile;
use App\Models\WhatsappClient;
use App\Models\WhatsappMessage;
use App\Services\Whatsapp\ReviewRequestService;
use App\Services\Whatsapp\WhatsappCredits;
use App\Support\Mobile;
use Illuminate\Http\Request;

/** "Share review link" popup on each business profile, and the list of registered clients. */
class WhatsappController extends Controller
{
    public function send(Request $request, BusinessProfile $profile, ReviewRequestService $service)
    {
        $this->own($profile);
        $data = $request->validateWithBag('whatsapp', [
            'client_name' => 'required|string|max:60',
            'mobile' => ['required', 'string', 'max:20', fn ($a, $v, $fail) => preg_match('/^[6-9]\d{9}$/', (string) Mobile::normalize($v)) ? null : $fail('Enter a valid 10-digit Indian mobile number.')],
            'review_type' => 'required|in:'.implode(',', array_keys(WhatsappMessage::TYPES)),
            'consent' => 'accepted',
        ], ['consent.accepted' => 'Please confirm that the client agreed to get this message.']);

        $message = $service->send($profile, $request->user('web'), trim($data['client_name']), Mobile::normalize($data['mobile']), $data['review_type']);
        if ($message->status === 'failed') {
            return back()->withInput()->withErrors(['whatsapp' => 'The client is saved, but the message was not sent. '.$message->failureReason()], 'whatsapp');
        }

        if ($message->status === 'queued') {
            return back()->with('warning', 'WhatsApp did not confirm the message in time. It may still arrive, so please do not send it again today. If it was not sent, the message credit comes back by itself.');
        }

        return back()->with('status', "WhatsApp accepted the message for {$data['client_name']}. See WhatsApp Clients to check if it was delivered.");
    }

    public function clients(Request $request, WhatsappCredits $credits)
    {
        $account = current_business();
        $search = trim((string) $request->query('q'));

        return view('customer.whatsapp-clients', [
            'clients' => WhatsappClient::where('business_account_id', $account->id)
                ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', "%{$search}%")->orWhere('mobile', 'like', "%{$search}%")))
                ->with('latestMessage.profile')->withCount('messages')->latest('updated_at')->latest('id')->paginate(40)->withQueryString(),
            'summary' => $credits->customerSummary($account->id),
        ]);
    }

    public function destroy(WhatsappClient $client)
    {
        $this->own($client);
        // Keep the row of someone who said STOP, without the name, so they are never messaged again by mistake.
        $client->opted_out_at ? $client->update(['name' => 'Removed']) : $client->delete();

        return back()->with('status', 'Client deleted.');
    }
}
