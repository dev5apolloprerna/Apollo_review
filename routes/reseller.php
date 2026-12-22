<?php

use App\Http\Controllers\Auth\ResellerAuthController;
use App\Http\Controllers\Reseller;
use App\Http\Middleware\EnsureTermsAccepted;
use Illuminate\Support\Facades\Route;

/*
| Reseller portal (/reseller/*) — "reseller" guard, separate session cookie.
| There is NO public sign-up: resellers are created by Admin (Admin → Resellers → Add reseller)
| and receive their login ID + temporary password by email.
*/
Route::middleware('guest:reseller')->controller(ResellerAuthController::class)->group(function () {
    Route::get('/login', 'showLogin')->name('login');
    Route::post('/login', 'login')->middleware('throttle:login');
    // Old public links (/reseller/apply) now just land on the partner info page.
    Route::get('/apply', fn () => redirect()->route('reseller.program'))->name('apply');
    Route::get('/forgot-password', 'showForgot')->name('password.request');
    Route::post('/forgot-password', 'sendReset')->middleware('throttle:5,10')->name('password.email');
    Route::get('/reset-password/{token}', 'showReset')->name('password.reset');
    Route::post('/reset-password', 'reset')->middleware('throttle:5,10')->name('password.update');
});

Route::middleware(['auth:reseller', 'noindex'])->group(function () {
    Route::post('/logout', [ResellerAuthController::class, 'logout'])->name('logout');
    Route::get('/pending', [ResellerAuthController::class, 'pending'])->name('pending');
    // First login with the emailed temporary password → must set own password.
    Route::get('/welcome', [ResellerAuthController::class, 'showFirstLogin'])->name('first-login');
    Route::put('/welcome', [ResellerAuthController::class, 'firstLogin'])->middleware('throttle:5,10')->name('first-login.update');

    // Terms & Conditions: asked after the password step, before any other page of the portal.
    Route::get('/accept-terms', [ResellerAuthController::class, 'showTerms'])->name('terms.show');
    Route::post('/accept-terms', [ResellerAuthController::class, 'acceptTerms'])->middleware('throttle:10,10')->name('terms.accept');

    Route::middleware(['reseller.active', EnsureTermsAccepted::class.':reseller'])->group(function () {
        Route::get('/dashboard', [Reseller\DashboardController::class, 'index'])->name('dashboard');

        Route::get('/customers', [Reseller\CustomerController::class, 'index'])->name('customers.index');
        Route::get('/customers/create', [Reseller\CustomerController::class, 'create'])->name('customers.create');
        Route::post('/customers', [Reseller\CustomerController::class, 'store'])->middleware('throttle:20,60')->name('customers.store');
        Route::get('/customers/invitations', [Reseller\CustomerController::class, 'invitations'])->name('customers.invitations');
        Route::post('/customers/invitations/{user}/resend', [Reseller\CustomerController::class, 'resend'])->middleware('throttle:5,10')->name('customers.invitations.resend');
        Route::get('/customers/{account}', [Reseller\CustomerController::class, 'show'])->whereNumber('account')->name('customers.show');
        Route::post('/customers/{account}/remind/{subscription}', [Reseller\CustomerController::class, 'remind'])->middleware('throttle:10,60')->name('customers.remind');

        // Reseller sets up the customer's full profile: business → services → rating questions → pay → QR → reviews.
        Route::controller(Reseller\CustomerSetupController::class)->prefix('/customers/{account}')->group(function () {
            Route::get('/setup', 'show')->whereNumber(['account', 'profile', 'question'])->name('customers.setup');
            Route::post('/setup/profile', 'saveProfile')->whereNumber(['account', 'profile', 'question'])->name('customers.setup.profile');
            Route::post('/setup/{profile}/services', 'saveServices')->whereNumber(['account', 'profile', 'question'])->name('customers.setup.services');
            Route::post('/setup/{profile}/questions/do/{action}', 'questionsAction')->whereNumber(['account', 'profile', 'question'])->whereIn('action', ['ai', 'template', 'recommended', 'publish'])->middleware('throttle:20,10')->name('customers.setup.questions.action');
            Route::post('/setup/{profile}/questions', 'storeQuestion')->whereNumber(['account', 'profile', 'question'])->name('customers.setup.questions.store');
            Route::put('/setup/{profile}/questions/{question}', 'updateQuestion')->whereNumber(['account', 'profile', 'question'])->name('customers.setup.questions.update');
            Route::delete('/setup/{profile}/questions/{question}', 'destroyQuestion')->whereNumber(['account', 'profile', 'question'])->name('customers.setup.questions.destroy');
            Route::post('/setup/{profile}/questions/{question}/move/{dir}', 'moveQuestion')->whereNumber(['account', 'profile', 'question'])->whereIn('dir', ['up', 'down'])->name('customers.setup.questions.move');
            Route::get('/setup/{profile}/qr/{format}', 'qr')->whereNumber(['account', 'profile', 'question'])->whereIn('format', ['png', 'pdf', 'print'])->name('customers.setup.qr');
            Route::get('/feedback', 'feedback')->whereNumber(['account', 'profile', 'question'])->name('customers.feedback');
            Route::get('/feedback/{session}', 'feedbackShow')->whereNumber(['account', 'profile', 'question'])->name('customers.feedback.show');
        });

        // Reseller pays online for its customer's new subscription / renewal (discount taken up front).
        Route::get('/customers/{account}/pay', [Reseller\CustomerPaymentController::class, 'form'])->whereNumber('account')->name('customers.pay');
        Route::post('/customers/{account}/pay', [Reseller\CustomerPaymentController::class, 'store'])->whereNumber('account')->middleware('throttle:20,10')->name('customers.pay.store');
        Route::get('/customer-payments/{order}/pay', [Reseller\CustomerPaymentController::class, 'pay'])->name('customer-payments.pay');
        Route::post('/customer-payments/{order}/callback', [Reseller\CustomerPaymentController::class, 'callback'])->name('customer-payments.callback');

        // Acrylic QR stand the reseller orders and pays for a customer (paid on the same payment pages).
        Route::get('/acrylic-stand', [Reseller\StandController::class, 'index'])->name('stand.index');
        Route::get('/customers/{account}/acrylic-stand', [Reseller\StandController::class, 'form'])->whereNumber('account')->name('customers.stand');
        Route::post('/customers/{account}/acrylic-stand', [Reseller\StandController::class, 'store'])->whereNumber('account')->middleware('throttle:20,10')->name('customers.stand.store');

        // WhatsApp message packages the reseller buys for a customer (paid on the same payment pages).
        Route::get('/whatsapp-packages', [Reseller\WhatsappPackageController::class, 'index'])->name('whatsapp.index');
        Route::get('/customers/{account}/whatsapp', [Reseller\WhatsappPackageController::class, 'show'])->whereNumber('account')->name('customers.whatsapp');
        Route::post('/customers/{account}/whatsapp', [Reseller\WhatsappPackageController::class, 'store'])->whereNumber('account')->middleware('throttle:20,10')->name('customers.whatsapp.store');

        Route::get('/referral', [Reseller\DashboardController::class, 'referral'])->name('referral');
        Route::get('/referral/qr.png', [Reseller\DashboardController::class, 'referralQr'])->name('referral.qr');
        Route::get('/subscriptions', [Reseller\SalesController::class, 'subscriptions'])->name('subscriptions');
        Route::get('/subscriptions/expiring', [Reseller\SalesController::class, 'expiring'])->name('expiring');
        Route::get('/renewals', [Reseller\SalesController::class, 'renewals'])->name('renewals');
        Route::get('/sales/{type}', [Reseller\SalesController::class, 'sales'])->whereIn('type', ['additional_qr', 'ai_package', 'whatsapp_package', 'acrylic_stand'])->name('sales');
        Route::get('/orders', [Reseller\SalesController::class, 'orders'])->name('orders');
        Route::get('/pricing', [Reseller\SalesController::class, 'pricing'])->name('pricing');

        Route::middleware('reseller.active:commission')->group(function () {
            Route::get('/commissions', [Reseller\CommissionController::class, 'index'])->name('commissions');
            Route::get('/commissions/statement.pdf', [Reseller\CommissionController::class, 'statement'])->name('commissions.statement');
            Route::get('/payouts', [Reseller\CommissionController::class, 'payouts'])->name('payouts');
            Route::post('/payouts', [Reseller\CommissionController::class, 'requestPayout'])->middleware('throttle:3,10')->name('payouts.request');
            Route::get('/payouts/{payout}/statement.pdf', [Reseller\CommissionController::class, 'payoutStatement'])->name('payouts.statement');
            Route::get('/payout-profile', [Reseller\CommissionController::class, 'profile'])->name('payout-profile');
            Route::put('/payout-profile', [Reseller\CommissionController::class, 'saveProfile'])->name('payout-profile.update');
        });

        Route::middleware('reseller.active:wallet')->group(function () {
            Route::get('/wallet', [Reseller\WalletController::class, 'index'])->name('wallet');
            Route::post('/wallet/topup', [Reseller\WalletController::class, 'topup'])->middleware('throttle:10,10')->name('wallet.topup');
            Route::get('/wallet/topup/{order}/pay', [Reseller\WalletController::class, 'pay'])->name('wallet.pay');
            Route::post('/wallet/topup/{order}/callback', [Reseller\WalletController::class, 'callback'])->name('wallet.callback');
            Route::get('/wallet/statement.xlsx', [Reseller\WalletController::class, 'statement'])->name('wallet.statement');
            Route::get('/customers/{account}/purchase', [Reseller\WalletController::class, 'purchaseForm'])->name('purchase.form');
            Route::post('/customers/{account}/purchase', [Reseller\WalletController::class, 'purchase'])->middleware('throttle:20,10')->name('purchase.store');
        });

        Route::get('/documents', [Reseller\DocumentController::class, 'index'])->name('documents');
        Route::get('/documents/invoices/{invoice}.pdf', [Reseller\DocumentController::class, 'invoice'])->name('documents.invoice');
        Route::get('/documents/receipts/{voucher}.pdf', [Reseller\DocumentController::class, 'receipt'])->name('documents.receipt');
        Route::get('/marketing', [Reseller\DocumentController::class, 'marketing'])->name('marketing');
        Route::get('/marketing/{material}/download', [Reseller\DocumentController::class, 'download'])->name('marketing.download');

        Route::get('/notifications', [Reseller\AccountController::class, 'notifications'])->name('notifications');
        Route::get('/profile', [Reseller\AccountController::class, 'edit'])->name('profile');
        Route::put('/profile', [Reseller\AccountController::class, 'update'])->name('profile.update');
        Route::put('/profile/password', [Reseller\AccountController::class, 'password'])->name('profile.password');
        Route::put('/profile/billing', [Reseller\AccountController::class, 'billing'])->name('profile.billing');
        Route::get('/support', [Reseller\AccountController::class, 'support'])->name('support.index');
        Route::post('/support', [Reseller\AccountController::class, 'createTicket'])->name('support.store');
        Route::get('/support/{ticket}', [Reseller\AccountController::class, 'ticketShow'])->name('support.show');
        Route::post('/support/{ticket}', [Reseller\AccountController::class, 'replyTicket'])->name('support.reply');
    });
});
