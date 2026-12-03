<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Support\BusinessFiles;

/**
 * https://<domain>/<business-folder>/logo/<file> — serves a business logo from public_html/apollo_review/<folder>/logo/.
 * Used when the web server rewrites every request into Laravel's public/ folder (common on cPanel), so the file
 * itself is not reachable directly. Only image files in a "<folder>/logo/" directory can be served.
 */
class BusinessLogoController extends Controller
{
    public function show(string $folder, string $file)
    {
        $path = BusinessFiles::servableLogo($folder, $file);
        abort_unless($path, 404);

        // File names are unique per upload, so the browser may cache them for a long time.
        return response()->file($path, [
            'Cache-Control' => 'public, max-age=31536000, immutable',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
