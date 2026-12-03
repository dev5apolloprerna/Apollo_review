<?php

use App\Http\Controllers\Public\BusinessLogoController;
use App\Http\Controllers\Public\PublicQrController;
use Illuminate\Support\Facades\Route;

/*
| Review link printed on every QR code: /<business-profile-slug>/reviews/<GUID>
| Loaded LAST (bootstrap/app.php) so it never shadows an app page; the GUID pattern keeps it from matching anything else.
| The review steps (session, answers, AI draft, save review) still post to the /r/{publicId}/... endpoints in web.php.
*/
$slug = '[a-z0-9]+(?:-[a-z0-9]+)*';
$guid = '[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}';

Route::get('/{profileSlug}/reviews/{qrUuid}', [PublicQrController::class, 'pretty'])
    ->where(['profileSlug' => $slug, 'qrUuid' => $guid])
    ->middleware(['throttle:public-qr', 'noindex'])
    ->name('qr.pretty');

// Already-printed QR codes with the previous link format (/<slug>/<GUID>) move permanently to the new link.
Route::get('/{profileSlug}/{qrUuid}', [PublicQrController::class, 'legacyPretty'])
    ->where(['profileSlug' => $slug, 'qrUuid' => $guid])
    ->middleware(['throttle:public-qr', 'noindex'])
    ->name('qr.pretty.legacy');

// Business logo: public_html/apollo_review/<business-folder>/logo/<file>. The web server serves it directly where it
// can; when every request is rewritten into public/, Laravel serves it here (image files in <folder>/logo/ only).
Route::get('/{folder}/logo/{file}', [BusinessLogoController::class, 'show'])
    ->where(['folder' => $slug, 'file' => '[A-Za-z0-9._-]+\.(?:png|jpe?g|webp|PNG|JPE?G|WEBP)'])
    ->name('business.logo');
