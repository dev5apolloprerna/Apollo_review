<?php

use App\Http\Controllers\Public\PublicQrController;
use Illuminate\Support\Facades\Route;

/*
| Pretty QR link printed on every QR code: /<business-profile-slug>/<GUID>
| Loaded LAST (bootstrap/app.php) so it never shadows an app page; the GUID pattern keeps it from matching anything else.
| The review steps (session, answers, AI draft, save review) still post to the /r/{publicId}/... endpoints in web.php.
*/
Route::get('/{profileSlug}/{qrUuid}', [PublicQrController::class, 'pretty'])
    ->where('profileSlug', '[a-z0-9]+(?:-[a-z0-9]+)*')
    ->where('qrUuid', '[0-9a-fA-F]{8}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{4}-[0-9a-fA-F]{12}')
    ->middleware(['throttle:public-qr', 'noindex'])
    ->name('qr.pretty');
