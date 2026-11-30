<?php

use App\Http\Middleware\AdminTwoFactor;
use App\Http\Middleware\CaptureResellerReferral;
use App\Http\Middleware\EnsureBusinessAccountActive;
use App\Http\Middleware\EnsureOnboarded;
use App\Http\Middleware\EnsureResellerActive;
use App\Http\Middleware\NoIndex;
use App\Http\Middleware\PortalSessionCookie;
use App\Http\Middleware\RequireAdminPermission;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            Route::middleware('web')->group(base_path('routes/customer.php'));
            Route::middleware('web')->prefix('reseller')->name('reseller.')->group(base_path('routes/reseller.php'));
            Route::middleware('web')->prefix('admin')->name('admin.')->group(base_path('routes/admin.php'));
            Route::middleware('api')->prefix('webhooks')->group(base_path('routes/webhooks.php'));
            Route::middleware('api')->prefix('api')->name('api.')->group(base_path('routes/api.php'));
            // Must stay last: /<profile-slug>/<GUID> QR links.
            Route::middleware('web')->group(base_path('routes/qr.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Use the visitor's real IP behind cPanel/Cloudflare/load-balancer proxies (otherwise everyone shares one IP for rate limits).
        $middleware->trustProxies(at: '*');
        // Each portal gets its own session cookie so customer, reseller and admin sessions never share state.
        $middleware->web(prepend: [PortalSessionCookie::class], append: [SecurityHeaders::class, CaptureResellerReferral::class]);
        $middleware->alias([
            'onboarded' => EnsureOnboarded::class,
            'account.active' => EnsureBusinessAccountActive::class,
            'reseller.active' => EnsureResellerActive::class,
            'admin.2fa' => AdminTwoFactor::class,
            'admin.can' => RequireAdminPermission::class,
            'noindex' => NoIndex::class,
            'api.key' => \App\Http\Middleware\AuthenticateBusinessApiKey::class,
        ]);
        $middleware->redirectGuestsTo(function (Request $request) {
            if ($request->is('admin/*') || $request->is('admin')) return route('admin.login');
            if ($request->is('reseller/*') || $request->is('reseller')) return route('reseller.login');
            return route('login');
        });
        $middleware->redirectUsersTo(function (Request $request) {
            if ($request->is('admin/*')) return route('admin.dashboard');
            if ($request->is('reseller/*')) return route('reseller.dashboard');
            return route('dashboard');
        });
        $middleware->validateCsrfTokens(except: ['webhooks/*']);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // API always answers in JSON (validation errors, 404, 429 …), never with an HTML page.
        $exceptions->shouldRenderJsonWhen(fn (Request $request) => $request->is('api/*') || $request->expectsJson());
        $exceptions->dontFlash(['password', 'password_confirmation', 'current_password', 'account_number', 'two_factor_code']);
    })
    ->create();
