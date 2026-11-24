<?php

namespace Tests\Feature;

use App\Models\ReportExport;
use App\Services\Finance\ReportCatalog;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class ExportTest extends TestCase
{
    public function test_every_report_builds_without_error(): void
    {
        $catalog = app(ReportCatalog::class);
        foreach (array_keys(ReportCatalog::list()) as $key) {
            $this->assertIsArray($catalog->build($key, ['from' => now()->subYear()->toDateString()]), $key);
        }
    }

    public function test_export_download_is_signed_and_owner_only(): void
    {
        Storage::fake('local');
        $owner = $this->admin();
        $owner->save();
        $other = $this->admin();
        $other->save();
        Storage::disk('local')->put('exports/x.xlsx', 'data');
        $e = ReportExport::create(['admin_id' => $owner->id, 'report' => 'sales_register', 'format' => 'xlsx', 'status' => 'ready', 'path' => 'exports/x.xlsx', 'expires_at' => now()->addHour()]);
        $url = URL::temporarySignedRoute('admin.exports.download', now()->addHour(), ['export' => $e->id]);
        $this->actingAsAdmin($other)->get($url)->assertForbidden();
        $this->actingAsAdmin($owner)->get($url)->assertOk();
        $this->actingAsAdmin($owner)->get(route('admin.exports.download', $e))->assertForbidden(); // unsigned
    }
}
