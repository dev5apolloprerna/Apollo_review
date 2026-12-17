<?php

use App\Http\Controllers\Auth\CustomerAuthController;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\Public\PublicQrController;
use App\Http\Controllers\Public\SiteController;
use App\Http\Controllers\PagesController;

use Illuminate\Support\Facades\Route;

/*
| API reference page (renders docs/API.md). The API itself lives in routes/api.php under /api/v1.
*/

Route::get('privacy-policy', [PagesController::class, 'privacypolicy'])->name('privacypolicy');
Route::get('terms-of-services', [PagesController::class, 'termscondition'])->name('termscondition');


Route::get('/api/v1/docs', fn () => view('api-docs', [
    'html' => \Illuminate\Support\Str::markdown(str_replace('https://YOUR-DOMAIN', rtrim(url('/'), '/'), (string) @file_get_contents(base_path('docs/API.md'))), ['html_input' => 'strip']),
]))->name('api.docs');

/*
| Public website (SEO-friendly, CMS-driven)
*/
Route::controller(SiteController::class)->group(function () {
    Route::get('/', 'home')->name('home');
    Route::get('/features', 'features')->name('features');
    Route::get('/how-it-works', 'how')->name('how');
    Route::get('/pricing', 'pricing')->name('pricing');
    Route::get('/industries', 'industries')->name('industries');
    Route::get('/industries/{slug}', 'industry')->name('industries.show');
    Route::get('/about', 'about')->name('about');
    Route::get('/contact', 'contact')->name('contact');
    Route::post('/contact', 'contactSubmit')->middleware('throttle:5,10')->name('contact.submit');
    Route::get('/faq', 'faq')->name('faq');
    Route::get('/become-a-reseller', 'reseller')->name('reseller.program');
    Route::get('/reseller-program', 'reseller');
    Route::get('/acrylic-stand', 'stand')->name('stand');
    Route::get('/blog', 'blog')->name('blog');
    Route::get('/blog/{slug}', 'post')->name('blog.show');
    Route::get('/policies/{slug}', 'policy')->name('policy');
    Route::get('/sitemap.xml', 'sitemap')->name('sitemap');
    Route::get('/robots.txt', 'robots');
});

/*
| Public QR review experience — no login. Rate-limited; AI endpoint has its own stricter limiter.
*/
// Button in the WhatsApp review message
Route::get('/w/{token}', \App\Http\Controllers\Public\WhatsappLinkController::class)->where('token', '[a-z0-9]{14}')->middleware(['throttle:public-qr', 'noindex'])->name('whatsapp.link');

Route::prefix('r/{publicId}')->middleware(['throttle:public-qr', 'noindex'])->controller(PublicQrController::class)->name('qr.')->group(function () {
    Route::get('/', 'show')->name('show');
    Route::post('/session', 'start')->name('start');
    Route::post('/session/{session:uuid}/answers', 'submit')->name('submit');
    Route::post('/session/{session:uuid}/generate', 'generate')->middleware('throttle:ai-generate')->name('generate');
    Route::post('/session/{session:uuid}/review', 'saveReview')->name('review');
    Route::post('/event', 'event')->name('event');
    Route::get('/google', 'google')->name('google');
});

/*
| Business customer authentication (/login) — "web" guard only.
*/
Route::middleware('guest:web')->controller(CustomerAuthController::class)->group(function () {
    Route::get('/login', 'showLogin')->name('login');
    Route::post('/login', 'login')->middleware('throttle:login');
    // Email signup form, used while Google login is hidden (Admin → System Settings → Google reviews). When Google
    // login is shown, /signup?ref=CODE lands on the login page (referral cookie: CaptureResellerReferral).
    Route::get('/signup', 'showRegister')->name('register');
    Route::post('/signup', 'register')->middleware('throttle:register');
    Route::get('/forgot-password', 'showForgot')->name('password.request');
    Route::post('/forgot-password', 'sendReset')->middleware('throttle:5,10')->name('password.email');
    Route::get('/reset-password/{token}', 'showReset')->name('password.reset');
    Route::post('/reset-password', 'reset')->middleware('throttle:5,10')->name('password.update');
    Route::get('/activate/{token}', 'showActivation')->name('activation.show');
    Route::post('/activate/{token}', 'activate')->middleware('throttle:5,10')->name('activation.store');
});
/*
| "Continue with Google" — sign in / create account. The callback also serves "Connect another Google account"
| (started from the customer panel), so it has no guest middleware; the flow type is kept in the session.
*/
Route::get('/auth/google', [GoogleAuthController::class, 'redirect'])->middleware(['guest:web', 'throttle:20,1'])->name('google.login');
Route::get('/auth/google/callback', [GoogleAuthController::class, 'callback'])->middleware(['throttle:20,1', 'noindex'])->name('google.callback');
Route::post('/auth/google/popup', [GoogleAuthController::class, 'popupLogin'])->middleware(['guest:web', 'throttle:20,1'])->name('google.popup');
Route::middleware('auth:web')->controller(CustomerAuthController::class)->group(function () {
    Route::post('/logout', 'logout')->name('logout');
    Route::get('/email/verify', 'verifyNotice')->name('verification.notice');
    Route::get('/email/verify/{id}/{hash}', 'verify')->middleware('signed')->name('verification.verify');
    Route::post('/email/verification-notification', 'resendVerification')->middleware('throttle:3,10')->name('verification.send');
});


/*
| TEMPORARY maintenance route (no SSH on shared hosting).
| DELETE THIS BLOCK right after you use it.
*/
Route::get('/sys-maintenance/{token}', function (string $token) {
    // Change this to your own long random string before uploading.
    $secret = 'CHANGE-ME-8f3k2Lq9xVb7Rt1Zp4Wm6Yc0';
    abort_unless(hash_equals($secret, $token), 404);

    $out = [];
    $run = function (string $cmd, array $args = []) use (&$out) {
        try {
            \Illuminate\Support\Facades\Artisan::call($cmd, $args);
            $out[] = "✔ {$cmd}\n".trim(\Illuminate\Support\Facades\Artisan::output());
        } catch (\Throwable $e) {
            $out[] = "✘ {$cmd}: ".$e->getMessage();
        }
    };

    // Clears config, route, view, event and application caches in one go.
    $run('optimize:clear');

    // Run new migrations (Google tables) only when ?migrate=1 is added.
    if (request()->boolean('migrate')) {
        $run('migrate', ['--force' => true]);
    }

    return response('<pre>'.e(implode("\n\n", $out)).'</pre>');
})->middleware('throttle:5,1');
