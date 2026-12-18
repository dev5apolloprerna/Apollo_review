<?php

use App\Http\Controllers\Auth\CustomerAuthController;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\Customer;
use App\Http\Middleware\EnsureTermsAccepted;
use Illuminate\Support\Facades\Route;

/*
| Business customer panel. Every route: authenticated on the web guard, verified email, active account,
| Terms & Conditions accepted, no indexing. Tenant ownership is enforced in controllers via Gate 'own' / scoped queries.
*/
Route::middleware(['auth:web', 'verified', 'account.active', 'noindex', EnsureTermsAccepted::class])->group(function () {
    // Accounts without a recorded Terms & Conditions acceptance (IP + date/time) accept them here once.
    Route::get('/accept-terms', [CustomerAuthController::class, 'showTerms'])->name('terms.show');
    Route::post('/accept-terms', [CustomerAuthController::class, 'acceptTerms'])->middleware('throttle:10,10')->name('terms.accept');

    // Reseller-created customers sign in with an auto-generated password and must set their own here first.
    Route::get('/set-password', [CustomerAuthController::class, 'showFirstPassword'])->name('password.first');
    Route::put('/set-password', [CustomerAuthController::class, 'firstPassword'])->middleware('throttle:10,10')->name('password.first.update');

    Route::get('/onboarding/{step}', [Customer\OnboardingController::class, 'show'])->whereNumber('step')->name('onboarding.show');
    Route::post('/onboarding/{step}', [Customer\OnboardingController::class, 'store'])->whereNumber('step')->name('onboarding.store');

    // Google Business Profile reviews.
    Route::prefix('google')->name('google.')->group(function () {
        Route::get('/reviews', [Customer\GoogleReviewController::class, 'index'])->name('reviews.index');
        Route::post('/reviews/{review}/ai-reply', [Customer\GoogleReviewController::class, 'generateReply'])->middleware('throttle:20,1')->name('reviews.ai');
        Route::put('/reviews/{review}/reply', [Customer\GoogleReviewController::class, 'postReply'])->middleware('throttle:30,1')->name('reviews.reply');
        Route::delete('/reviews/{review}/reply', [Customer\GoogleReviewController::class, 'deleteReply'])->middleware('throttle:30,1')->name('reviews.reply.destroy');

        Route::get('/profiles', [Customer\GoogleReviewController::class, 'locations'])->name('locations.index');
        Route::put('/profiles/{location}/toggle', [Customer\GoogleReviewController::class, 'toggleLocation'])->name('locations.toggle');
        Route::post('/profiles/{location}/sync', [Customer\GoogleReviewController::class, 'syncLocation'])->middleware('throttle:10,1')->name('locations.sync');

        Route::get('/connect', [GoogleAuthController::class, 'connect'])->middleware('throttle:10,1')->name('connect');
        Route::post('/connect/popup', [GoogleAuthController::class, 'popupConnect'])->middleware('throttle:10,1')->name('connect.popup');
        Route::post('/accounts/{googleAccount}/sync', [Customer\GoogleReviewController::class, 'syncAccount'])->middleware('throttle:6,1')->name('accounts.sync');
        Route::delete('/accounts/{googleAccount}', [GoogleAuthController::class, 'disconnect'])->name('accounts.destroy');
    });
    
    // Google Business Profile reviews. Available right after "Continue with Google", before the QR setup is finished.
    /*Route::prefix('google')->name('google.')->group(function () {
        Route::get('/reviews', [Customer\GoogleReviewController::class, 'index'])->name('reviews.index');
        Route::post('/reviews/{review}/ai-reply', [Customer\GoogleReviewController::class, 'generateReply'])->middleware('throttle:20,1')->name('reviews.ai');
        Route::put('/reviews/{review}/reply', [Customer\GoogleReviewController::class, 'postReply'])->middleware('throttle:30,1')->name('reviews.reply');
        Route::delete('/reviews/{review}/reply', [Customer\GoogleReviewController::class, 'deleteReply'])->middleware('throttle:30,1')->name('reviews.reply.destroy');

        Route::get('/profiles', [Customer\GoogleReviewController::class, 'locations'])->name('locations.index');
        Route::put('/profiles/{location}/toggle', [Customer\GoogleReviewController::class, 'toggleLocation'])->name('locations.toggle');
        Route::post('/profiles/{location}/sync', [Customer\GoogleReviewController::class, 'syncLocation'])->middleware('throttle:10,1')->name('locations.sync');

        Route::get('/connect', [GoogleAuthController::class, 'connect'])->middleware('throttle:10,1')->name('connect');
        Route::post('/accounts/{googleAccount}/sync', [Customer\GoogleReviewController::class, 'syncAccount'])->middleware('throttle:6,1')->name('accounts.sync');
        Route::delete('/accounts/{googleAccount}', [GoogleAuthController::class, 'disconnect'])->name('accounts.destroy');
    });*/

    Route::middleware('onboarded')->group(function () {
        Route::get('/dashboard', [Customer\DashboardController::class, 'index'])->name('dashboard');
        Route::get('/business-setup/new', [Customer\OnboardingController::class, 'create'])->name('business.setup.create');
        Route::post('/business-setup/new', [Customer\OnboardingController::class, 'storeNew'])->name('business.setup.store-new');
        Route::get('/business-setup/{profile}/{step}', [Customer\OnboardingController::class, 'showBusiness'])->whereNumber('step')->name('business.setup.show');
        Route::post('/business-setup/{profile}/{step}', [Customer\OnboardingController::class, 'storeBusiness'])->whereNumber('step')->name('business.setup.store');
        
        // destroy = delete a business profile (soft delete, confirmed by typing the name)
        Route::resource('profiles', Customer\BusinessProfileController::class)->except(['show']);
        Route::post('/profiles/{profile}/items', [Customer\BusinessProfileController::class, 'storeItem'])->name('profiles.items.store');
        Route::put('/profiles/{profile}/items/{item}', [Customer\BusinessProfileController::class, 'updateItem'])->name('profiles.items.update');
        Route::delete('/profiles/{profile}/items/{item}', [Customer\BusinessProfileController::class, 'destroyItem'])->name('profiles.items.destroy');
        Route::post('/profiles/{profile}/items/reorder', [Customer\BusinessProfileController::class, 'reorderItems'])->name('profiles.items.reorder');

        // Share the review link with a client on WhatsApp (popup on each business profile) + registered clients
        Route::post('/profiles/{profile}/whatsapp', [Customer\WhatsappController::class, 'send'])->middleware('throttle:20,1')->name('whatsapp.send');
        Route::get('/whatsapp-clients', [Customer\WhatsappController::class, 'clients'])->name('whatsapp.clients');
        Route::get('/whatsapp-plans', [Customer\WhatsappPlanController::class, 'plans'])->name('whatsapp.plans');
        Route::get('/whatsapp-usage', [Customer\WhatsappPlanController::class, 'usage'])->name('whatsapp.usage');
        Route::post('/whatsapp-clients/{client}/resend', [Customer\WhatsappController::class, 'resend'])->middleware('throttle:20,1')->name('whatsapp.clients.resend');

        Route::resource('campaigns', Customer\CampaignController::class)->except(['destroy']);
        Route::post('/campaigns/{campaign}/status/{status}', [Customer\CampaignController::class, 'status'])->whereIn('status', ['activate', 'pause', 'archive'])->name('campaigns.status');
        Route::get('/campaigns/{campaign}/qr.{format}', [Customer\CampaignController::class, 'qr'])->whereIn('format', ['png', 'svg', 'pdf'])->name('campaigns.qr');
        Route::get('/campaigns/{campaign}/artwork.pdf', [Customer\CampaignController::class, 'artwork'])->name('campaigns.artwork');

        Route::get('/questions', [Customer\QuestionnaireController::class, 'index'])->name('questionnaire.index');
        Route::post('/campaigns/{campaign}/questionnaire/rating-flow', [Customer\QuestionnaireController::class, 'ratingFlow'])->name('questionnaire.rating-flow');
        Route::get('/campaigns/{campaign}/questionnaire', [Customer\QuestionnaireController::class, 'edit'])->name('questionnaire.edit');
        Route::post('/campaigns/{campaign}/questionnaire/generate', [Customer\QuestionnaireController::class, 'generate'])->middleware('throttle:6,10')->name('questionnaire.generate');
        Route::post('/campaigns/{campaign}/questionnaire/template', [Customer\QuestionnaireController::class, 'template'])->name('questionnaire.template');
        Route::post('/campaigns/{campaign}/questions', [Customer\QuestionnaireController::class, 'store'])->name('questions.store');
        Route::put('/campaigns/{campaign}/questions/{question}', [Customer\QuestionnaireController::class, 'update'])->name('questions.update');
        Route::delete('/campaigns/{campaign}/questions/{question}', [Customer\QuestionnaireController::class, 'destroy'])->name('questions.destroy');
        Route::post('/campaigns/{campaign}/questions/reorder', [Customer\QuestionnaireController::class, 'reorder'])->name('questions.reorder');
        Route::post('/campaigns/{campaign}/questionnaire/publish', [Customer\QuestionnaireController::class, 'publish'])->name('questionnaire.publish');
        Route::get('/campaigns/{campaign}/preview', [Customer\QuestionnaireController::class, 'preview'])->name('questionnaire.preview');
        Route::post('/campaigns/{campaign}/preview/review', [Customer\QuestionnaireController::class, 'previewReview'])->middleware('throttle:20,10')->name('questionnaire.preview-review');


        Route::get('/feedback', [Customer\FeedbackController::class, 'index'])->name('feedback.index');
        Route::get('/feedback/{session}', [Customer\FeedbackController::class, 'show'])->name('feedback.show');
        Route::get('/review-activity', [Customer\FeedbackController::class, 'drafts'])->name('feedback.drafts');
        Route::get('/analytics', [Customer\AnalyticsController::class, 'index'])->name('analytics');
        Route::get('/analytics/export', [Customer\AnalyticsController::class, 'export'])->name('analytics.export');
        Route::get('/ai-usage', [Customer\AnalyticsController::class, 'aiUsage'])->name('ai-usage');

        Route::get('/subscriptions', [Customer\SubscriptionController::class, 'index'])->name('subscriptions.index');
        Route::post('/subscriptions/{subscription}/auto-renew', [Customer\SubscriptionController::class, 'enableAutoRenew'])->name('subscriptions.autorenew');
        Route::post('/subscriptions/{subscription}/auto-renew/confirm', [Customer\SubscriptionController::class, 'confirmAutoRenew'])->name('subscriptions.autorenew.confirm');
        Route::delete('/subscriptions/{subscription}/auto-renew', [Customer\SubscriptionController::class, 'cancelAutoRenew'])->name('subscriptions.autorenew.cancel');
        Route::get('/buy/qr', [Customer\SubscriptionController::class, 'buyQr'])->name('buy.qr');
        Route::get('/buy/ai', [Customer\SubscriptionController::class, 'buyAi'])->name('buy.ai');

        Route::get('/stand', [Customer\StandController::class, 'index'])->name('stand.index');
        Route::get('/stand/{campaign}/preview', [Customer\StandController::class, 'preview'])->name('stand.preview');
        Route::post('/stand/{campaign}/approve', [Customer\StandController::class, 'approve'])->name('stand.approve');

        Route::get('/checkout', [Customer\CheckoutController::class, 'show'])->name('checkout');
        Route::post('/checkout', [Customer\CheckoutController::class, 'store'])->middleware('throttle:10,1')->name('checkout.store');
        Route::get('/orders', [Customer\CheckoutController::class, 'orders'])->name('orders.index');
        Route::get('/orders/{order}', [Customer\CheckoutController::class, 'order'])->name('orders.show');
        Route::get('/orders/{order}/pay', [Customer\CheckoutController::class, 'pay'])->name('orders.pay');
        Route::post('/orders/{order}/callback', [Customer\CheckoutController::class, 'callback'])->name('orders.callback');

        Route::get('/billing', [Customer\BillingController::class, 'index'])->name('billing.index');
        Route::get('/billing/payments', [Customer\BillingController::class, 'payments'])->name('billing.payments');
        Route::get('/billing/invoices/{invoice}', [Customer\BillingController::class, 'invoice'])->name('billing.invoice');
        Route::get('/billing/invoices/{invoice}/pdf', [Customer\BillingController::class, 'invoicePdf'])->name('billing.invoice.pdf');
        Route::get('/billing/credit-notes/{creditNote}/pdf', [Customer\BillingController::class, 'creditNotePdf'])->name('billing.creditnote.pdf');
        Route::get('/billing/receipts/{payment}', [Customer\BillingController::class, 'receipt'])->name('billing.receipt');
        Route::resource('billing-profiles', Customer\BillingProfileController::class)->except(['show']);

        Route::get('/notifications', [Customer\AccountController::class, 'notifications'])->name('notifications');
        Route::post('/notifications/read', [Customer\AccountController::class, 'markRead'])->name('notifications.read');
        Route::get('/settings', [Customer\AccountController::class, 'edit'])->name('settings');
        Route::put('/settings', [Customer\AccountController::class, 'update'])->name('settings.update');
        Route::put('/settings/password', [Customer\AccountController::class, 'password'])->name('settings.password');
        Route::put('/settings/reseller-access', [Customer\AccountController::class, 'resellerAccess'])->name('settings.reseller-access');
        Route::post('/settings/delete-request', [Customer\AccountController::class, 'requestDeletion'])->name('settings.delete');

        Route::get('/api-access', [Customer\ApiKeyController::class, 'index'])->name('api-keys.index');
        Route::post('/api-access', [Customer\ApiKeyController::class, 'store'])->middleware('throttle:10,10')->name('api-keys.store');
        Route::delete('/api-access/{apiKey}', [Customer\ApiKeyController::class, 'destroy'])->name('api-keys.destroy');

        Route::get('/support', [Customer\SupportController::class, 'index'])->name('support.index');
        Route::post('/support', [Customer\SupportController::class, 'store'])->name('support.store');
        Route::get('/support/{ticket}', [Customer\SupportController::class, 'show'])->name('support.show');
        Route::post('/support/{ticket}', [Customer\SupportController::class, 'reply'])->name('support.reply');
    });
});
