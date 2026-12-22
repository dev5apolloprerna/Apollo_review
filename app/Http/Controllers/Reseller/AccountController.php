<?php

namespace App\Http\Controllers\Reseller;

use App\Http\Controllers\Controller;
use App\Models\SupportTicket;
use App\Support\Gstin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;

class AccountController extends Controller
{
    public function notifications(Request $request)
    {
        $request->user('reseller')->unreadNotifications->markAsRead();

        return view('reseller.notifications', ['notifications' => $request->user('reseller')->notifications()->paginate(25)]);
    }

    public function edit()
    {
        $r = current_reseller();

        return view('reseller.profile', ['reseller' => $r, 'billing' => $r->billingProfiles()->where('is_default', true)->first() ?? $r->billingProfiles()->first(), 'states' => Gstin::STATES]);
    }

    public function update(Request $request)
    {
        // Commercial terms, status and code are Admin-controlled; resellers can update contact details only.
        current_reseller()->update($request->validate([
            'contact_name' => 'required|string|max:120', 'mobile' => ['required', 'regex:/^[6-9]\d{9}$/'], 'website' => 'nullable|url|max:190',
            'address' => 'required|string|max:255', 'city' => 'required|string|max:100', 'pin_code' => ['required', 'regex:/^\d{6}$/'],
        ]));

        return back()->with('status', 'Profile updated.');
    }

    public function password(Request $request)
    {
        $request->validate(['current_password' => 'required|current_password:reseller', 'password' => ['required', 'confirmed', Password::min(10)->letters()->numbers()]]);
        $request->user('reseller')->update(['password' => Hash::make($request->password)]);

        return back()->with('status', 'Password changed.');
    }

    public function billing(Request $request)
    {
        $data = \App\Http\Controllers\Customer\BillingProfileController::location($request->validate(\App\Http\Controllers\Customer\BillingProfileController::rules($request)));
        $data['gstin'] = $data['gstin'] ? strtoupper($data['gstin']) : null;
        current_reseller()->billingProfiles()->updateOrCreate(['is_default' => true], $data + ['is_default' => true]);

        return back()->with('status', 'Billing details saved.');
    }

    private function ticket(int $id): SupportTicket
    {
        return SupportTicket::where('requester_type', 'reseller')->where('requester_id', current_reseller()->id)->findOrFail($id);
    }

    public function support()
    {
        return view('shared.support.index', ['tickets' => SupportTicket::where('requester_type', 'reseller')->where('requester_id', current_reseller()->id)->latest()->paginate(20), 'layout' => 'reseller', 'route' => 'reseller.support']);
    }

    public function createTicket(Request $request)
    {
        $data = $request->validate(['subject' => 'required|string|max:160', 'body' => 'required|string|max:5000']);
        $t = SupportTicket::create(['requester_type' => 'reseller', 'requester_id' => current_reseller()->id, 'subject' => $data['subject']]);
        $t->messages()->create(['author_type' => 'reseller', 'author_id' => auth('reseller')->id(), 'body' => $data['body']]);

        return redirect()->route('reseller.support.show', $t);
    }

    public function ticketShow(int $ticket)
    {
        return view('shared.support.show', ['ticket' => $this->ticket($ticket)->load('messages'), 'layout' => 'reseller', 'route' => 'reseller.support']);
    }

    public function replyTicket(Request $request, int $ticket)
    {
        $t = $this->ticket($ticket);
        $t->messages()->create(['author_type' => 'reseller', 'author_id' => auth('reseller')->id(), 'body' => $request->validate(['body' => 'required|string|max:5000'])['body']]);
        $t->update(['status' => 'open']);

        return back();
    }
}
