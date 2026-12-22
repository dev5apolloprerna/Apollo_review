<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Page;
use App\Models\PolicyPage;
use App\Services\AuditLogger;
use App\Services\PolicyService;
use App\Support\PolicyDrafts;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class PolicyController extends Controller
{
    public const PAGES = ['site' => 'Site identity & footer', 'home' => 'Homepage', 'features' => 'Features', 'how_it_works' => 'How It Works', 'about' => 'About Us', 'contact' => 'Contact', 'reseller_program' => 'Reseller program'];

    public function index()
    {
        return view('admin.policies.index', ['policies' => PolicyPage::with('currentVersion')->orderBy('sort_order')->get(), 'pages' => self::PAGES]);
    }

    public function edit(Request $request, PolicyPage $policy)
    {
        $hasDraft = PolicyDrafts::exists($policy->slug);
        // Dynamic draft: {{placeholders}} are filled in on the website from the current settings (App\Support\PolicyContent).
        $draft = $hasDraft && $request->boolean('draft') ? PolicyDrafts::template($policy->slug) : null;

        return view('admin.policies.edit', ['policy' => $policy->load('versions', 'currentVersion'), 'hasDraft' => $hasDraft, 'draft' => $draft]);
    }

    public function update(Request $request, PolicyPage $policy)
    {
        $policy->update($request->validate([
            'title' => 'required|string|max:190', 'is_published' => 'boolean', 'show_in_footer' => 'boolean', 'require_customer_signup' => 'boolean',
            'require_reseller_signup' => 'boolean', 'require_checkout' => 'boolean', 'seo_title' => 'nullable|string|max:190', 'meta_description' => 'nullable|string|max:300', 'sort_order' => 'integer',
        ]));

        return back()->with('status', 'Policy settings saved.');
    }

    /** Content changes always create a new immutable version — prior versions and acceptances are preserved. */
    public function publish(Request $request, PolicyPage $policy, PolicyService $service)
    {
        $data = $request->validate(['content' => 'required|string|max:200000', 'effective_date' => 'required|date', 'requires_reacceptance' => 'boolean']);
        if (str_contains($data['content'], PolicyDrafts::MARKER)) {
            throw ValidationException::withMessages(['content' => 'Fill in every [ADD …] detail before publishing. You can save them once in Website pages → Site identity & footer.']);
        }
        $v = $service->publishVersion($policy, $data['content'], $data['effective_date'], $request->boolean('requires_reacceptance'));

        return back()->with('status', "Version {$v->version} published.");
    }

    public function page(string $key)
    {
        abort_unless(isset(self::PAGES[$key]), 404);

        return view('admin.policies.page', ['key' => $key, 'label' => self::PAGES[$key], 'page' => Page::firstOrNew(['key' => $key], ['content' => []])]);
    }

    /** Structured CMS content edited as JSON; any HTML fields are purified on save. */
    public function savePage(Request $request, string $key, AuditLogger $audit)
    {
        abort_unless(isset(self::PAGES[$key]), 404);
        $data = $request->validate(['title' => 'nullable|string|max:190', 'seo_title' => 'nullable|string|max:190', 'meta_description' => 'nullable|string|max:300', 'content' => 'required|string|max:200000']);
        $content = json_decode($data['content'], true);
        if (! is_array($content)) {
            throw ValidationException::withMessages(['content' => 'Content must be valid JSON.']);
        }
        array_walk_recursive($content, function (&$v, $k) {
            if (is_string($v)) {
                $v = str_ends_with((string) $k, '_html') ? clean($v) : strip_tags($v);
            }
        });
        $page = Page::updateOrCreate(['key' => $key], ['title' => $data['title'], 'seo_title' => $data['seo_title'], 'meta_description' => $data['meta_description'], 'content' => $content]);
        $audit->log('cms.page_saved', $page);

        return back()->with('status', 'Page saved.');
    }
}
