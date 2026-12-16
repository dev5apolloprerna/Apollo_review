<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\WhatsappTemplate;
use App\Services\Notifier;
use Illuminate\Http\Request;

/** Admin writes, approves and withdraws the WhatsApp messages businesses send with their review link. */
class WhatsappTemplateController extends Controller
{
    public function index()
    {
        return view('admin.whatsapp.index', [
            'templates' => WhatsappTemplate::with('approver')->orderBy('name')->orderBy('id')->get()
                ->each(fn ($t) => $t->setAttribute('sample', Notifier::render($t->body, [
                    'customer_name' => 'Priya', 'business_name' => 'Smile Dental', 'review_link' => url('/smile-dental/reviews/…'),
                ]))),
            'languages' => config('apollo.supported_languages'),
        ]);
    }

    public function store(Request $request)
    {
        WhatsappTemplate::create($this->validated($request));

        return back()->with('status', 'Template saved. Businesses can use it after it is approved.');
    }

    public function update(Request $request, WhatsappTemplate $template)
    {
        $wasApproved = $template->isApproved();
        $template->update($this->validated($request));

        return back()->with('status', $wasApproved && ! $template->isApproved()
            ? 'Template saved. The message changed, so it needs approval again.'
            : 'Template saved.');
    }

    public function approve(Request $request, WhatsappTemplate $template)
    {
        // The admin approves the text on the screen; if someone edited it meanwhile, it must be read again.
        if (! hash_equals(sha1($template->body), (string) $request->input('body_hash'))) {
            return back()->withErrors(['template' => 'This message was changed after you opened the page. Please read it again before approving.']);
        }
        $template->approve($request->user('admin'));

        return back()->with('status', 'Template approved. Businesses can now send it.');
    }

    public function withdraw(WhatsappTemplate $template)
    {
        $template->withdraw();

        return back()->with('status', 'Approval withdrawn. Businesses can no longer select this message.');
    }

    public function destroy(WhatsappTemplate $template)
    {
        $template->delete();

        return back()->with('status', 'Template deleted.');
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:120',
            'language' => 'required|in:'.implode(',', array_keys(config('apollo.supported_languages'))),
            'body' => ['required', 'string', 'max:1000', function ($attribute, $value, $fail) {
                preg_match_all('/\{\{\s*([^{}]*?)\s*\}\}/', $value, $m);
                if (! in_array('review_link', $m[1], true)) {
                    $fail('The message must contain {{review_link}}.');
                }
                if ($unknown = array_diff($m[1], WhatsappTemplate::VARIABLES)) {
                    $fail('Unknown variable: '.implode(', ', $unknown).'. Use only '.implode(', ', WhatsappTemplate::VARIABLES).'.');
                }
            }],
        ]);
        $data['body'] = str_replace("\r\n", "\n", $data['body']);

        return $data;
    }
}
