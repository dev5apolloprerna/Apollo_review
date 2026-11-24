<?php

namespace App\Http\Controllers\Customer;

use App\Http\Controllers\Controller;
use App\Models\SupportTicket;
use Illuminate\Http\Request;

class SupportController extends Controller
{
    public const TYPE = 'customer';

    protected function requesterId(): int
    {
        return auth('web')->id();
    }

    protected function viewPrefix(): string
    {
        return 'customer.support';
    }

    protected function routePrefix(): string
    {
        return 'support';
    }

    private function find(int $id): SupportTicket
    {
        return SupportTicket::where('requester_type', static::TYPE)->where('requester_id', $this->requesterId())->findOrFail($id);
    }

    public function index()
    {
        return view('shared.support.index', ['tickets' => SupportTicket::where('requester_type', static::TYPE)->where('requester_id', $this->requesterId())->latest()->paginate(20), 'layout' => static::TYPE, 'route' => $this->routePrefix()]);
    }

    public function store(Request $request)
    {
        $data = $request->validate(['subject' => 'required|string|max:160', 'body' => 'required|string|max:5000']);
        $t = SupportTicket::create(['requester_type' => static::TYPE, 'requester_id' => $this->requesterId(), 'subject' => $data['subject']]);
        $t->messages()->create(['author_type' => static::TYPE, 'author_id' => $this->requesterId(), 'body' => $data['body']]);

        return redirect()->route($this->routePrefix().'.show', $t)->with('status', 'Ticket created. We will respond soon.');
    }

    public function show(int $ticket)
    {
        return view('shared.support.show', ['ticket' => $this->find($ticket)->load('messages'), 'layout' => static::TYPE, 'route' => $this->routePrefix()]);
    }

    public function reply(Request $request, int $ticket)
    {
        $t = $this->find($ticket);
        $t->messages()->create(['author_type' => static::TYPE, 'author_id' => $this->requesterId(), 'body' => $request->validate(['body' => 'required|string|max:5000'])['body']]);
        $t->update(['status' => 'open']);

        return back();
    }
}
