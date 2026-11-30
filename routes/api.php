<?php

use App\Http\Controllers\Api\BusinessController;
use App\Http\Controllers\Api\ReviewFlowController;
use Illuminate\Support\Facades\Route;

/*
| REST API v1 — mounted at /api/v1 (see bootstrap/app.php). JSON only, no cookies/CSRF.
| Full reference: docs/API.md
*/
Route::prefix('v1')->name('v1.')->group(function () {
    Route::get('/', fn () => response()->json(['ok' => true, 'name' => 'Apollo Review API', 'version' => 'v1', 'docs' => url('/api/v1/docs')]))->name('index');

    // Public review flow (no key) — for mobile apps, kiosks, tablets or a business's own website.
    Route::prefix('review/{publicId}')->middleware('throttle:api-public')->controller(ReviewFlowController::class)->name('review.')->group(function () {
        Route::get('/', 'show')->name('show');
        Route::post('/google', 'google')->name('google.direct');
        Route::post('/sessions', 'start')->name('start');
        Route::post('/sessions/{session}/answers', 'answers')->name('answers');
        Route::post('/sessions/{session}/generate', 'generate')->middleware('throttle:ai-generate')->name('generate');
        Route::post('/sessions/{session}/events', 'event')->name('event');
        Route::post('/sessions/{session}/google', 'google')->name('google');
    });

    // Business API (API key from Business panel → Account → API Access). Read-only, own account only.
    Route::prefix('business')->middleware(['api.key', 'throttle:api-business'])->controller(BusinessController::class)->name('business.')->group(function () {
        Route::get('/me', 'me')->name('me');
        Route::get('/profiles', 'profiles')->name('profiles');
        Route::get('/campaigns', 'campaigns')->name('campaigns');
        Route::get('/feedback', 'feedback')->name('feedback');
        Route::get('/feedback/{id}', 'feedbackShow')->name('feedback.show');
        Route::get('/summary', 'summary')->name('summary');
    });
});
