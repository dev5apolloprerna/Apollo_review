<?php

use App\Http\Controllers\Webhooks\RazorpayWebhookController;
use App\Http\Controllers\Webhooks\WhatsappWebhookController;
use Illuminate\Support\Facades\Route;

Route::post('/razorpay', RazorpayWebhookController::class)->middleware('throttle:webhooks')->name('webhooks.razorpay');

Route::get('/whatsapp', [WhatsappWebhookController::class, 'verify'])->middleware('throttle:webhooks')->name('webhooks.whatsapp.verify');
Route::post('/whatsapp', [WhatsappWebhookController::class, 'receive'])->middleware('throttle:webhooks')->name('webhooks.whatsapp');
