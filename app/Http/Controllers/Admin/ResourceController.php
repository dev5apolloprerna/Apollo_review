<?php

namespace App\Http\Controllers\Admin;

use App\Admin\Resources;
use App\Http\Controllers\Controller;
use App\Models\QuestionTemplate;
use App\Services\AuditLogger;
use App\Support\Money;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class ResourceController extends Controller
{
    private function resource(Request $request, string $key): array
    {
        $r = Resources::get($key);
        abort_unless($request->user('admin')->hasPermission($r['permission']), 403);

        return $r;
    }

    public function index(Request $request, string $resource)
    {
        $r = $this->resource($request, $resource);
        $q = $r['model']::query();
        if ($s = $request->query('q')) {
            $first = array_key_first($r['fields']);
            $q->where($first, 'like', "%{$s}%");
        }
        isset($r['order']) ? $q->orderBy($r['order']) : $q->latest('id');

        return view('admin.resources.index', ['r' => $r, 'rows' => $q->paginate(40)->withQueryString()]);
    }

    public function create(Request $request, string $resource)
    {
        $r = $this->resource($request, $resource);

        return view('admin.resources.form', ['r' => $r, 'row' => new $r['model']]);
    }

    public function edit(Request $request, string $resource, int $id)
    {
        $r = $this->resource($request, $resource);

        return view('admin.resources.form', ['r' => $r, 'row' => $r['model']::findOrFail($id)]);
    }

    public function store(Request $request, string $resource, AuditLogger $audit)
    {
        $r = $this->resource($request, $resource);
        $row = new $r['model'];
        $row->forceFill($this->values($request, $r, null));
        $this->beforeSave($request, $resource, $row);
        $row->save();
        $this->afterSave($resource, $row);
        $audit->log("{$resource}.created", $row);

        return redirect()->route('admin.resources.index', $resource)->with('status', 'Created.');
    }

    public function update(Request $request, string $resource, int $id, AuditLogger $audit)
    {
        $r = $this->resource($request, $resource);
        $row = $r['model']::findOrFail($id);
        $row->forceFill($this->values($request, $r, $row));
        $this->beforeSave($request, $resource, $row);
        $row->save();
        $this->afterSave($resource, $row);
        $audit->log("{$resource}.updated", $row, null, $row->getChanges());

        return back()->with('status', 'Saved.');
    }

    public function destroy(Request $request, string $resource, int $id, AuditLogger $audit)
    {
        $r = $this->resource($request, $resource);
        abort_unless($r['deletable'] ?? false, 403, 'Records of this type are deactivated, not deleted.');
        $row = $r['model']::findOrFail($id);
        if ($why = isset($r['delete_blocked']) ? $r['delete_blocked']($row) : null) {
            return back()->withErrors(['delete' => $why]);
        }
        $audit->log("{$resource}.deleted", $row, $row->toArray());
        $row->delete();

        return redirect()->route('admin.resources.index', $resource)->with('status', 'Deleted.');
    }

    private function values(Request $request, array $r, $row): array
    {
        $rules = [];
        foreach ($r['fields'] as $name => $f) {
            if ($row && ($f[4] ?? null) === 'create_only') {
                continue;
            }
            $rule = str_replace('{id}', $row?->id ?? 'NULL', $f[2]);
            if ($f[0] === 'money') {
                $rule = [str_contains($f[2], 'required') ? 'required' : 'nullable', 'regex:/^\d+(\.\d{1,2})?$/'];
            }
            if ($f[0] === 'bool') {
                $rule = 'boolean';
            }
            $rules[$name] = $rule ?: 'nullable';
        }
        $data = $request->validate($rules);
        $out = [];
        foreach ($r['fields'] as $name => $f) {
            if (! array_key_exists($name, $rules)) {
                continue;
            }
            $v = $data[$name] ?? null;
            $out[$name] = match ($f[0]) {
                'bool' => $request->boolean($name),
                'money' => ($v === null || $v === '') ? null : Money::fromRupees($v),
                'int' => ($v === null || $v === '') ? null : (int) $v,
                'lines' => $v ? array_values(array_filter(array_map('trim', preg_split('/\R/', $v)))) : [],
                'tags' => $v ? array_values(array_filter(array_map('trim', explode(',', $v)))) : [],
                'json' => is_array($j = json_decode((string) $v, true)) ? $j : throw ValidationException::withMessages([$name => 'Invalid JSON.']),
                'html' => $v ? clean($v) : null,
                'image', 'file' => $request->hasFile($name) ? $request->file($name)->store('uploads/'.$r['key'], 'public') : ($row?->{$name}),
                'select' => $v === '' ? null : $v,
                default => $v,
            };
        }

        return $out;
    }

    private function beforeSave(Request $request, string $resource, $row): void
    {
        if ($resource === 'commission_rules' && $row->is_active && ! $row->approved_at) {
            $row->approved_at = now();
            $row->approved_by = $request->user('admin')->id;
        }
        if ($resource === 'whatsapp_packages' && $row->is_active && $row->price < 100) {
            throw ValidationException::withMessages(['price' => 'Set a price of at least ₹1 before you activate this package.']);
        }
        if ($resource === 'question_templates') {
            $types = config('apollo.question_types');
            $questions = (array) $row->questions;
            if (! $questions || array_is_list($questions) === false) {
                throw ValidationException::withMessages(['questions' => 'Questions must be a JSON list of question objects.']);
            }
            foreach ($questions as $q) {
                if (! is_array($q) || empty($q['question']) || ! in_array($q['type'] ?? null, $types, true)) {
                    throw ValidationException::withMessages(['questions' => 'Each question needs "question" and a supported "type".']);
                }
                if (in_array($q['type'], ['single_select', 'multi_select', 'dropdown'], true) && count(array_filter((array) ($q['options'] ?? []))) < 2) {
                    throw ValidationException::withMessages(['questions' => "“{$q['question']}” needs at least two options."]);
                }
                if (isset($q['show_for']) && array_diff((array) $q['show_for'], ['poor', 'average', 'good'])) {
                    throw ValidationException::withMessages(['questions' => '"show_for" may only contain poor, average and good.']);
                }
            }
            $row->category = filled($row->category) ? trim($row->category) : null;
            $row->services = $row->services ?: null;
            if ($row->is_default && ! $row->is_active) {
                throw ValidationException::withMessages(['is_default' => 'A default template must be active.']);
            }
        }
        if ($resource === 'blogs' && $row->status === 'published' && ! $row->published_at) {
            $row->published_at = now();
        }
    }

    private function afterSave(string $resource, $row): void
    {
        // One default per scope: marking a template as default un-marks the previous default with the same
        // industry, category, services and language. Customer questionnaires already built are never changed.
        if ($resource === 'question_templates' && $row->is_default) {
            $norm = fn ($t) => [
                $t->industry_id ? (int) $t->industry_id : null, mb_strtolower(trim((string) $t->category)), $t->language,
                collect((array) $t->services)->map(fn ($s) => mb_strtolower(trim($s)))->sort()->values()->all(),
            ];
            QuestionTemplate::where('is_default', true)->whereKeyNot($row->id)->get()
                ->filter(fn ($t) => $norm($t) === $norm($row))
                ->each(fn ($t) => $t->forceFill(['is_default' => false])->save());
        }
    }
}
