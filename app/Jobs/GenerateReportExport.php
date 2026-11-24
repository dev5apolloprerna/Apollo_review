<?php

namespace App\Jobs;

use App\Exports\SheetsExport;
use App\Models\ReportExport;
use App\Services\Finance\ReportCatalog;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;

/** Large exports run on the queue; files land on private storage and are served via time-limited signed URLs. */
class GenerateReportExport implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable;

    public int $timeout = 600;

    public function __construct(public int $exportId) {}

    public function handle(ReportCatalog $catalog): void
    {
        $export = ReportExport::find($this->exportId);
        if (! $export || $export->status === 'ready') {
            return;
        }
        $export->update(['status' => 'processing']);
        try {
            $filters = $export->filters ?? [];
            $sheets = $catalog->build($export->report, $filters);
            $base = 'exports/'.now()->format('Ymd').'/'.$export->report.'-'.$export->id.'-'.bin2hex(random_bytes(6));
            $disk = config('apollo.documents_disk');
            if ($export->format === 'pdf') {
                $path = $base.'.pdf';
                Storage::disk($disk)->put($path, Pdf::loadView('pdf.report', ['title' => ReportCatalog::list()[$export->report] ?? $export->report, 'sheets' => $sheets, 'filters' => $filters])->setPaper('a4', 'landscape')->output());
            } else {
                $path = $base.'.xlsx';
                Excel::store(new SheetsExport($sheets, ['Report' => ReportCatalog::list()[$export->report] ?? $export->report, 'Exported at' => now()->format('Y-m-d H:i:s T'), 'Filters' => $filters]), $path, $disk);
            }
            $export->update(['status' => 'ready', 'path' => $path, 'expires_at' => now()->addDay()]);
        } catch (\Throwable $e) {
            $export->update(['status' => 'failed', 'error' => mb_substr($e->getMessage(), 0, 500)]);
            throw $e;
        }
    }
}
