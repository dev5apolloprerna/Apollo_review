<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ContactEnquiry;
use App\Models\ResellerUser;
use App\Models\SupportTicket;
use App\Models\User;
use App\Services\Notifier;
use Illuminate\Http\Request;

class SupportController extends Controller
{
    public function index(Request $request)
    {
        $q = SupportTicket::latest();
        if ($s = $request->query('status')) {
            $q->where('status', $s);
        }

        return view('admin.support.index', ['tickets' => $q->paginate(30)->withQueryString()]);
    }

    public function show(SupportTicket $ticket)
    {
        return view('admin.support.show', ['ticket' => $ticket->load('messages')]);
    }

    public function reply(Request $request, SupportTicket $ticket, Notifier $notifier)
    {
        $data = $request->validate(['body' => 'nullable|string|max:5000', 'status' => 'required|in:open,pending,resolved,closed']);
        if (! empty($data['body'])) {
            $ticket->messages()->create(['author_type' => 'admin', 'author_id' => $request->user('admin')->id, 'body' => $data['body']]);
        }
        $ticket->update(['status' => $data['status']]);
        $recipient = $ticket->requester_type === 'customer' ? User::find($ticket->requester_id)
            : ResellerUser::where('reseller_id', $ticket->requester_id)->first();
        $notifier->send('support_ticket_updated', $recipient, ['subject' => $ticket->subject, 'status' => $data['status']], "ticket:{$ticket->id}:".now()->timestamp);

        return back()->with('status', 'Ticket updated.');
    }

    public function enquiries()
    {
        return view('admin.simple-table', ['title' => 'Contact enquiries', 'rows' => ContactEnquiry::latest()->paginate(40), 'columns' => [
            'Received' => fn ($e) => $e->created_at->format('d M Y H:i'), 'Name' => fn ($e) => $e->name, 'Email' => fn ($e) => $e->email,
            'Mobile' => fn ($e) => $e->mobile, 'Subject' => fn ($e) => $e->subject, 'Message' => fn ($e) => \Illuminate\Support\Str::limit($e->message, 160),
        ]]);
    }
}
