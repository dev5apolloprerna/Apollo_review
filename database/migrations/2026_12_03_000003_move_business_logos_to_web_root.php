<?php

use App\Support\BusinessFiles;
use Illuminate\Database\Migrations\Migration;

/**
 * Logos are now kept in the web root: <public_html>/<business-slug>/logo/<file>, so they show on live servers
 * without the storage:link symlink. This copies logos uploaded earlier (storage/app/public/logos/...) to the new place.
 * Safe to run again: `php artisan apollo:move-logos` does the same.
 */
return new class extends Migration
{
    public function up(): void
    {
        try {
            BusinessFiles::migrateLegacyLogos();
        } catch (\Throwable $e) {
            report($e); // never block a deploy because of a file permission problem; run apollo:move-logos later
        }
    }

    public function down(): void
    {
        // Files are copied, not moved: the old copies in storage/app/public are still there.
    }
};
