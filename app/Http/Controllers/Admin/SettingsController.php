<?php

namespace App\Http\Controllers\Admin;

use App\Admin\SettingsSchema;
use App\Http\Controllers\Controller;
use App\Models\CompanyTaxProfile;
use App\Models\Setting;
use App\Services\AuditLogger;
use App\Support\Gstin;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class SettingsController extends Controller
{
    /** Settings shown on a tab of another Admin section (?group=…). Without ?group the page shows every setting, as before. */
    public const SECTIONS = [
        'subscriptions' => ['title' => 'Free trial & renewal settings', 'groups' => ['Free trial', 'Subscriptions', 'WhatsApp']],
    ];

    public function index(Request $request)
    {
        $groups = SettingsSchema::all();
        $section = self::SECTIONS[(string) $request->query('group')] ?? null;
        if ($section) {
            $groups = array_intersect_key($groups, array_flip($section['groups']));
        }

        return view('admin.settings', ['groups' => $groups, 'section' => $section, 'values' => collect(SettingsSchema::flat())->map(fn ($d, $k) => Setting::get($k, $d['default'])),
            'canRestricted' => $request->user('admin')->hasPermission('tax.settings')]);
    }

    public function update(Request $request, AuditLogger $audit)
    {
        $admin = $request->user('admin');
        $changed = [];
        // A page that shows only some groups sends their names, so unticked checkboxes of the groups that
        // were not on the page are not switched off. No names sent = the full settings page (all groups).
        $onPage = array_filter((array) $request->input('_groups', []), 'is_string');
        foreach (SettingsSchema::flat() as $key => $def) {
            if ($onPage && ! in_array($def['group'], $onPage, true)) {
                continue;
            }
            $field = str_replace('.', '__', $key);
            if (! $request->has($field) && $def['type'] !== 'bool') {
                continue;
            }
            if ($def['restricted'] && ! $admin->hasPermission('tax.settings')) {
                continue;
            }
            $raw = $request->input($field);
            $value = match ($def['type']) {
                'bool' => $request->boolean($field),
                'int' => (int) $raw,
                'money' => Money::fromRupees($raw === null || $raw === '' ? '0' : $raw),
                'decimal' => is_numeric($raw) ? (string) $raw : throw ValidationException::withMessages([$field => 'Must be a number.']),
                'intlist' => array_values(array_filter(array_map('intval', explode(',', (string) $raw)))),
                'json' => is_array($j = json_decode((string) $raw, true)) ? $j : throw ValidationException::withMessages([$field => 'Invalid JSON.']),
                default => (string) $raw,
            };
            if (Setting::get($key, $def['default']) !== $value) {
                $changed[$key] = $value;
                Setting::put($key, $value, $def['group']);
            }
        }
        if ($changed) {
            $audit->log('settings.updated', null, null, $changed);
        }

        return back()->with('status', count($changed).' setting(s) updated.');
    }

    public function taxProfile()
    {
        return view('admin.tax-profile', ['profile' => CompanyTaxProfile::latest('effective_from')->first() ?? new CompanyTaxProfile(['state' => 'Gujarat', 'state_code' => '24', 'invoice_prefix' => 'AR']),
            'history' => CompanyTaxProfile::latest('effective_from')->get(), 'states' => Gstin::STATES]);
    }

    /** Statutory profile changes are effective-dated: a new row is added so issued invoices stay untouched. */
    public function saveTaxProfile(Request $request, AuditLogger $audit)
    {
        $data = $request->validate([
            'legal_name' => 'required|string|max:190', 'trade_name' => 'nullable|string|max:190',
            'gstin' => ['nullable', fn ($a, $v, $f) => $v && ! Gstin::isValid($v, $request->state_code) ? $f('Invalid GSTIN for the selected state.') : null],
            'pan' => ['nullable', 'regex:/^[A-Z]{5}[0-9]{4}[A-Z]$/'], 'address' => 'required|string|max:500', 'state_code' => 'required|in:'.implode(',', array_keys(Gstin::STATES)),
            'billing_email' => 'nullable|email', 'contact_number' => 'nullable|string|max:20', 'authorized_signatory' => 'nullable|string|max:120',
            'invoice_prefix' => ['required', 'regex:/^[A-Z]{1,4}$/'], 'credit_note_prefix' => ['required', 'regex:/^[A-Z]{1,4}$/'], 'receipt_prefix' => ['required', 'regex:/^[A-Z]{1,4}$/'],
            'einvoicing_applicable' => 'boolean', 'invoice_footer' => 'nullable|string|max:1000', 'effective_from' => 'required|date',
            'is_production_ready' => 'boolean', 'logo' => 'nullable|image|max:1024',
        ]);
        // GST optional: a GSTIN is only needed for live invoicing while "Charge GST on sales" is ON.
        if (! empty($data['is_production_ready']) && empty($data['gstin']) && Setting::bool('gst.enabled', true)) {
            throw ValidationException::withMessages(['gstin' => 'A valid GSTIN is required before enabling live invoicing (or switch off "Charge GST on sales" in Settings → Tax & invoicing).']);
        }
        $data['state'] = Gstin::STATES[$data['state_code']];
        $data['gstin'] = isset($data['gstin']) ? strtoupper($data['gstin']) : null;
        if ($request->hasFile('logo')) {
            $data['logo_path'] = $request->file('logo')->store('company', 'public');
        } else {
            $data['logo_path'] = CompanyTaxProfile::latest('effective_from')->value('logo_path');
        }
        unset($data['logo']);
        $p = CompanyTaxProfile::create($data);
        $audit->log('tax_profile.created', $p, null, $data);

        return back()->with('status', 'Company tax profile saved (effective '.$p->effective_from->format('d M Y').').');
    }
}
