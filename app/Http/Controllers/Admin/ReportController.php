<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Jobs\GenerateReportExport;
use App\Models\Reseller;
use App\Models\ReportExport;
use App\Services\Finance\FinanceReportService;
use App\Services\Finance\ReportCatalog;
use App\Support\Gstin;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

class ReportController extends Controller
{
    public function index(Request $request)
    {
        $exports = ReportExport::where('admin_id', $request->user('admin')->id)->latest()->take(30)->get()
            ->each(fn ($e) => $e->setAttribute('url', $e->status === 'ready' ? URL::temporarySignedRoute('admin.exports.download', $e->expires_at, ['export' => $e->id]) : null));

        return view('admin.reports.index', ['reports' => ReportCatalog::list(), 'exports' => $exports, 'states' => Gstin::STATES,
            'resellers' => Reseller::orderBy('company_name')->get(['id', 'company_name'])]);
    }

    public function export(Request $request)
    {
        $data = $request->validate([
            'report' => 'required|in:'.implode(',', array_keys(ReportCatalog::list())), 'format' => 'required|in:xlsx,pdf',
            'from' => 'nullable|date', 'to' => 'nullable|date|after_or_equal:from', 'fy' => ['nullable', 'regex:/^\d{4}$/'],
            'b2b' => 'nullable|in:b2b,b2c', 'state' => 'nullable|string|size:2', 'gstin' => 'nullable|string|max:15',
            'reseller_id' => 'nullable|integer', 'customer_id' => 'nullable|integer', 'status' => 'nullable|string|max:30',
        ]);
        $export = ReportExport::create(['admin_id' => $request->user('admin')->id, 'report' => $data['report'], 'format' => $data['format'],
            'filters' => array_filter(collect($data)->except(['report', 'format'])->all(), fn ($v) => $v !== null && $v !== '')]);
        GenerateReportExport::dispatch($export->id);
        app(\App\Services\AuditLogger::class)->log('report.export_requested', $export, null, $data);

        return back()->with('status', 'Export queued. It will appear below when ready (links expire after 24 hours).');
    }

    /** Signed, time-limited, single-owner download. */
    public function download(Request $request, ReportExport $export)
    {
        abort_unless($export->status === 'ready' && $export->path && $export->expires_at?->isFuture(), 404);
        $admin = auth('admin')->user();
        abort_unless($admin && $admin->id === $export->admin_id && $admin->hasPermission('reports.export'), 403);

        return Storage::disk(config('apollo.documents_disk'))->download($export->path, basename($export->path));
    }

    public function gst(Request $request, FinanceReportService $finance)
    {
        $f = $request->only('from', 'to', 'fy');

        return view('admin.reports.gst', ['g' => $finance->gstSummary($f), 'hsn' => $finance->hsnSummary($f), 'states' => $finance->stateWise($f), 'filters' => $f, 'range' => $finance->range($f)]);
    }
}
