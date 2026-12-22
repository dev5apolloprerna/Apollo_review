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
            'country_code' => Mobile::codeRule(),
            'mobile' => ['required', 'string', 'max:20', fn ($a, $v, $fail) => Mobile::isValid(Mobile::normalize($v, $request->input('country_code')), $request->input('country_code')) ? null : $fail(Mobile::invalidMessage($request->input('country_code')))],
            'review_type' => 'required|in:'.implode(',', array_keys(WhatsappMessage::TYPES)),
            'consent' => 'accepted',
        ], ['consent.accepted' => 'Please confirm that the client agreed to get this message.']);

        $cc = Mobile::code($data['country_code'] ?? null);
        $message = $service->send($profile, $request->user('web'), trim($data['client_name']), Mobile::normalize($data['mobile'], $cc), $data['review_type'], $cc);

        return $this->result($message, $data['client_name']);
    }

    /**
     * "Resend WhatsApp" on the client list: sends the same business's review link again, as the same link type, to a
     * client who already agreed to get it. Same checks and credits as a new message (1 credit, not twice within 24 hours).
     */
    public function resend(Request $request, WhatsappClient $client, ReviewRequestService $service)
    {
        $this->own($client);
        $fail = fn (string $msg) => back()->withErrors(['whatsapp' => $msg], 'whatsapp');
        if ($client->opted_out_at) {
            return $fail('This client replied STOP and does not want WhatsApp messages.');
        }
        $last = $client->messages()->latest('id')->with('profile')->first();
        $profile = $last?->profile;
        if (! $profile || (int) $profile->business_account_id !== (int) $client->business_account_id) {
            return $fail('The business of the last message no longer exists. Use “Share review link” and choose a business.');
        }

        return $this->result($service->send($profile, $request->user('web'), $client->name, $client->mobile, $last->review_type, $client->country_code), $client->name);
    }

    private function result(WhatsappMessage $message, string $name)
    {
        if ($message->status === 'failed') {
            return back()->withInput()->withErrors(['whatsapp' => 'The client is saved, but the message was not sent. '.$message->failureReason()], 'whatsapp');
        }

        if ($message->status === 'queued') {
            return back()->with('warning', 'WhatsApp did not confirm the message in time. It may still arrive, so please do not send it again today. If it was not sent, the message credit comes back by itself.');
        }

        return back()->with('status', "WhatsApp accepted the message for {$name}. See WhatsApp Clients to check if it was delivered.");
    }

    public function clients(Request $request, WhatsappCredits $credits, ReviewRequestService $requests)
    {
        $account = current_business();
        $search = trim((string) $request->query('q'));
        // "Share review link" popup on this page: the same options as on Business Profiles, for every business.
        $profiles = $account->profiles()->with('campaigns')->oldest()->get();
        $share = $profiles->mapWithKeys(fn ($p) => [$p->id => ['campaign' => $c = $requests->campaignFor($p), 'google' => ReviewRequestService::googleUrl($p, $c) !== null]]);

        return view('customer.whatsapp-clients', [
            'clients' => WhatsappClient::where('business_account_id', $account->id)
                ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', "%{$search}%")->orWhere('mobile', 'like', "%{$search}%")))
                ->with('latestMessage.profile')->withCount('messages')
                ->withCount(['messages as reviews_submitted_count' => fn ($q) => $q->where('review_status', 'completed')])
                ->latest('updated_at')->latest('id')->paginate(40)->withQueryString(),
            'summary' => $credits->customerSummary($account->id),
            'profiles' => $profiles, 'share' => $share,
        ]);
    }

    // Clients can no longer be deleted from the list (18 Dec 2026). They are removed only together with their business
    // profile or account (BusinessDeletionService), which also returns credits that are still held.
}
