<?php

use App\Http\Controllers\Admin;
use App\Http\Controllers\Auth\AdminAuthController;
use Illuminate\Support\Facades\Route;

/*
| Super Admin portal (/admin/*) — "admin" guard, separate short-lived session cookie, mandatory TOTP 2FA,
| per-action permissions (admin.can:*) and full audit logging.
*/
Route::middleware('guest:admin')->controller(AdminAuthController::class)->group(function () {
    Route::get('/login', 'showLogin')->name('login');
    Route::post('/login', 'login')->middleware('throttle:admin-login');
    Route::get('/forgot-password', 'showForgot')->name('password.request');
    Route::post('/forgot-password', 'sendReset')->middleware('throttle:3,10')->name('password.email');
    Route::get('/reset-password/{token}', 'showReset')->name('password.reset');
    Route::post('/reset-password', 'reset')->middleware('throttle:3,10')->name('password.update');
});

Route::middleware(['auth:admin', 'noindex'])->group(function () {
    Route::post('/logout', [AdminAuthController::class, 'logout'])->name('logout');
    Route::get('/2fa/setup', [AdminAuthController::class, 'setup2fa'])->name('2fa.setup');
    Route::post('/2fa/setup', [AdminAuthController::class, 'confirm2fa'])->middleware('throttle:5,5')->name('2fa.confirm');
    Route::get('/2fa', [AdminAuthController::class, 'challenge'])->name('2fa.challenge');
    Route::post('/2fa', [AdminAuthController::class, 'verify2fa'])->middleware('throttle:5,5')->name('2fa.verify');

    Route::middleware('admin.2fa')->group(function () {
        Route::get('/', fn () => redirect()->route('admin.dashboard'));
        Route::get('/dashboard', [Admin\DashboardController::class, 'index'])->name('dashboard');

        // My profile & password (every admin, no extra permission)
        Route::get('/profile', [Admin\ProfileController::class, 'edit'])->name('profile');
        Route::put('/profile', [Admin\ProfileController::class, 'update'])->name('profile.update');
        Route::put('/profile/password', [Admin\ProfileController::class, 'password'])->middleware('throttle:5,10')->name('profile.password');

        // Customers & subscriptions
        Route::middleware('admin.can:customers.view')->group(function () {
            Route::get('/customers', [Admin\CustomerController::class, 'index'])->name('customers.index');
            Route::get('/customers/{account}', [Admin\CustomerController::class, 'show'])->name('customers.show');
            Route::get('/campaigns', [Admin\CustomerController::class, 'campaigns'])->name('campaigns.index');
            Route::get('/business-profiles', [Admin\CustomerController::class, 'profiles'])->name('profiles.index');
            Route::get('/whatsapp-clients', [Admin\WhatsappController::class, 'index'])->name('whatsapp.index');
            Route::get('/whatsapp-purchases', [Admin\WhatsappController::class, 'purchases'])->name('whatsapp.purchases');
            Route::get('/feedback', [Admin\FeedbackController::class, 'index'])->name('feedback.index');
            Route::get('/feedback/{session}', [Admin\FeedbackController::class, 'show'])->name('feedback.show');
            Route::get('/subscriptions', [Admin\SubscriptionController::class, 'index'])->name('subscriptions.index');
            Route::get('/subscriptions/{subscription}', [Admin\SubscriptionController::class, 'show'])->name('subscriptions.show');
            Route::get('/subscription-extensions', [Admin\SubscriptionController::class, 'extensions'])->name('extensions.index');
            Route::get('/complimentary', [Admin\SubscriptionController::class, 'complimentary'])->name('complimentary.index');
        });
        Route::middleware('admin.can:customers.manage')->group(function () {
            Route::post('/customers/{account}/status', [Admin\CustomerController::class, 'status'])->name('customers.status');
            Route::post('/customers/{account}/notes', [Admin\CustomerController::class, 'notes'])->name('customers.notes');
            Route::post('/customers/{account}/reseller', [Admin\CustomerController::class, 'transfer'])->middleware('admin.can:resellers.manage')->name('customers.transfer');
            Route::delete('/customers/{account}', [Admin\CustomerController::class, 'destroy'])->name('customers.destroy');
            Route::delete('/business-profiles/{profile}', [Admin\CustomerController::class, 'destroyProfile'])->name('profiles.destroy');
        });
        Route::middleware('admin.can:subscriptions.extend')->group(function () {
            Route::post('/subscriptions/{subscription}/extend/preview', [Admin\SubscriptionController::class, 'preview'])->name('subscriptions.extend.preview');
            Route::post('/subscriptions/{subscription}/extend', [Admin\SubscriptionController::class, 'extend'])->name('subscriptions.extend');
            Route::post('/subscriptions/{subscription}/paid-extension', [Admin\SubscriptionController::class, 'paidExtension'])->name('subscriptions.paid-extension');
        });
        Route::middleware('admin.can:entitlements.grant')->group(function () {
            Route::post('/subscriptions/{subscription}/ai-credits', [Admin\SubscriptionController::class, 'aiCredits'])->name('subscriptions.ai-credits');
            Route::post('/customers/{account}/grant-qr', [Admin\CustomerController::class, 'grantQr'])->name('customers.grant-qr');
            Route::post('/campaigns/{campaign}/grant-subscription', [Admin\CustomerController::class, 'grantSubscription'])->name('campaigns.grant-subscription');
        });

        // Resellers — created ONLY here (no public sign-up).
        // "create" is registered before "{reseller}" and {reseller} is numeric-only, so /resellers/create never hits show().
        Route::middleware('admin.can:resellers.manage')->group(function () {
            Route::get('/resellers/create', [Admin\ResellerController::class, 'create'])->name('resellers.create');
            Route::post('/resellers', [Admin\ResellerController::class, 'store'])->middleware('throttle:20,10')->name('resellers.store');
        });
        Route::middleware('admin.can:resellers.view')->group(function () {
            Route::get('/resellers', [Admin\ResellerController::class, 'index'])->name('resellers.index');
            Route::get('/resellers/{reseller}', [Admin\ResellerController::class, 'show'])->whereNumber('reseller')->name('resellers.show');
            Route::get('/reseller-dashboard', [Admin\ResellerController::class, 'dashboard'])->name('resellers.dashboard');
            Route::get('/commissions', [Admin\ResellerFinanceController::class, 'commissions'])->name('commissions.index');
            Route::get('/payouts', [Admin\ResellerFinanceController::class, 'payouts'])->name('payouts.index');
            Route::get('/payouts/{payout}', [Admin\ResellerFinanceController::class, 'payout'])->name('payouts.show');
            Route::get('/wallets', [Admin\ResellerFinanceController::class, 'wallets'])->name('wallets.index');
            Route::get('/wallets/{reseller}', [Admin\ResellerFinanceController::class, 'wallet'])->name('wallets.show');
        });
        Route::middleware('admin.can:resellers.manage')->group(function () {
            Route::post('/resellers/{reseller}/approve', [Admin\ResellerController::class, 'approve'])->name('resellers.approve');
            Route::post('/resellers/{reseller}/status', [Admin\ResellerController::class, 'status'])->name('resellers.status');
            Route::put('/resellers/{reseller}/commercial', [Admin\ResellerController::class, 'commercial'])->name('resellers.commercial');
            Route::put('/resellers/{reseller}/discounts', [Admin\ResellerController::class, 'discounts'])->name('resellers.discounts');
            Route::post('/resellers/{reseller}/resend-credentials', [Admin\ResellerController::class, 'resendCredentials'])->middleware('throttle:5,10')->name('resellers.resend-credentials');
            Route::put('/resellers/{reseller}/payout-profile/verify', [Admin\ResellerController::class, 'verifyPayoutProfile'])->name('resellers.verify-payout');
        });
        Route::post('/commissions/{commission}/{action}', [Admin\ResellerFinanceController::class, 'commissionAction'])->whereIn('action', ['approve', 'hold'])->middleware('admin.can:commissions.approve')->name('commissions.action');
        Route::post('/payouts/{payout}/transition', [Admin\ResellerFinanceController::class, 'transition'])->middleware('admin.can:payouts.process')->name('payouts.transition');
        Route::post('/wallets/{reseller}/adjust', [Admin\ResellerFinanceController::class, 'adjust'])->middleware('admin.can:wallets.adjust')->name('wallets.adjust');

        // Payments, invoices, refunds, finance
        Route::middleware('admin.can:finance.view')->group(function () {
            Route::get('/finance', [Admin\FinanceController::class, 'dashboard'])->name('finance.dashboard');
            Route::get('/orders', [Admin\FinanceController::class, 'orders'])->name('orders.index');
            Route::get('/orders/{order}', [Admin\FinanceController::class, 'order'])->name('orders.show');
            Route::get('/payments', [Admin\FinanceController::class, 'payments'])->name('payments.index');
            Route::get('/invoices', [Admin\FinanceController::class, 'invoices'])->name('invoices.index');
            Route::get('/invoices/{invoice}/pdf', [Admin\FinanceController::class, 'invoicePdf'])->name('invoices.pdf');
            Route::post('/invoices/zip', [Admin\FinanceController::class, 'bulkZip'])->middleware('admin.can:reports.export')->name('invoices.zip');
            Route::get('/credit-notes', [Admin\FinanceController::class, 'creditNotes'])->name('credit-notes.index');
            Route::get('/credit-notes/{creditNote}/pdf', [Admin\FinanceController::class, 'creditNotePdf'])->name('credit-notes.pdf');
            Route::get('/refunds', [Admin\FinanceController::class, 'refunds'])->name('refunds.index');
            Route::get('/settlements', [Admin\FinanceController::class, 'settlements'])->name('settlements.index');
            Route::get('/settlements/{settlement}', [Admin\FinanceController::class, 'settlement'])->name('settlements.show');
            Route::get('/reports', [Admin\ReportController::class, 'index'])->name('reports.index');
            Route::get('/reports/gst', [Admin\ReportController::class, 'gst'])->name('reports.gst');
        });
        // Time-limited signed download, only for the admin who requested it (admin session cookie is scoped to /admin).
        Route::get('/exports/{export}/download', [Admin\ReportController::class, 'download'])->middleware('signed')->name('exports.download');
        Route::post('/reports/export', [Admin\ReportController::class, 'export'])->middleware('admin.can:reports.export')->name('reports.export');
        Route::middleware('admin.can:refunds.manage')->group(function () {
            Route::post('/orders/{order}/refunds', [Admin\FinanceController::class, 'requestRefund'])->name('refunds.store');
            Route::post('/refunds/{refund}/approve', [Admin\FinanceController::class, 'approveRefund'])->name('refunds.approve');
            Route::post('/refunds/{refund}/reject', [Admin\FinanceController::class, 'rejectRefund'])->name('refunds.reject');
        });
        Route::middleware('admin.can:finance.manage')->group(function () {
            Route::post('/settlements/import', [Admin\FinanceController::class, 'importSettlements'])->name('settlements.import');
            Route::post('/settlements/items/{item}/resolve', [Admin\FinanceController::class, 'resolveItem'])->name('settlements.resolve');
        });

        // Physical orders
        Route::middleware('admin.can:orders.manage')->group(function () {
            Route::get('/physical-orders', [Admin\PhysicalOrderController::class, 'index'])->name('physical.index');
            Route::get('/physical-orders/{physicalOrder}', [Admin\PhysicalOrderController::class, 'show'])->name('physical.show');
            Route::post('/physical-orders/{physicalOrder}/status', [Admin\PhysicalOrderController::class, 'status'])->name('physical.status');
            Route::post('/physical-orders/{physicalOrder}/shipment', [Admin\PhysicalOrderController::class, 'shipment'])->name('physical.shipment');
            Route::get('/physical-orders/{physicalOrder}/artwork', [Admin\PhysicalOrderController::class, 'artwork'])->name('physical.artwork');
        });

        // AI management
        Route::middleware('admin.can:ai.manage')->group(function () {
            Route::get('/ai', [Admin\AiController::class, 'index'])->name('ai.index');
            Route::put('/ai/settings', [Admin\AiController::class, 'settings'])->name('ai.settings');
            Route::post('/ai/prompts', [Admin\AiController::class, 'prompt'])->name('ai.prompts');
        });

        // Settings, policies, tax profile
        Route::get('/settings', [Admin\SettingsController::class, 'index'])->middleware('admin.can:settings.manage')->name('settings.index');
        Route::put('/settings', [Admin\SettingsController::class, 'update'])->middleware('admin.can:settings.manage')->name('settings.update');
        Route::get('/tax-profile', [Admin\SettingsController::class, 'taxProfile'])->middleware('admin.can:tax.settings')->name('tax.profile');
        Route::put('/tax-profile', [Admin\SettingsController::class, 'saveTaxProfile'])->middleware('admin.can:tax.settings')->name('tax.profile.update');
        Route::middleware('admin.can:cms.manage')->group(function () {
            Route::get('/policies', [Admin\PolicyController::class, 'index'])->name('policies.index');
            Route::get('/policies/{policy}', [Admin\PolicyController::class, 'edit'])->name('policies.edit');
            Route::put('/policies/{policy}', [Admin\PolicyController::class, 'update'])->name('policies.update');
            Route::post('/policies/{policy}/versions', [Admin\PolicyController::class, 'publish'])->name('policies.publish');
            Route::get('/pages/{key}', [Admin\PolicyController::class, 'page'])->name('pages.edit');
            Route::put('/pages/{key}', [Admin\PolicyController::class, 'savePage'])->name('pages.update');
            Route::get('/enquiries', [Admin\SupportController::class, 'enquiries'])->name('enquiries.index');
        });
        Route::middleware('admin.can:support.manage')->group(function () {
            Route::get('/support', [Admin\SupportController::class, 'index'])->name('support.index');
            Route::get('/support/{ticket}', [Admin\SupportController::class, 'show'])->name('support.show');
            Route::post('/support/{ticket}', [Admin\SupportController::class, 'reply'])->name('support.reply');
        });
        Route::middleware('admin.can:admins.manage')->group(function () {
            Route::get('/admins', [Admin\AdminUserController::class, 'index'])->name('admins.index');
            Route::post('/admins', [Admin\AdminUserController::class, 'store'])->name('admins.store');
            Route::put('/admins/{admin}', [Admin\AdminUserController::class, 'update'])->name('admins.update');
            Route::put('/roles/{role}', [Admin\AdminUserController::class, 'role'])->name('roles.update');
            Route::post('/roles', [Admin\AdminUserController::class, 'storeRole'])->name('roles.store');
        });
        Route::get('/audit-logs', [Admin\AdminUserController::class, 'audit'])->middleware('admin.can:audit.view')->name('audit.index');

        // Generic, config-driven CRUD for catalogue/CMS entities (see app/Admin/Resources.php)
        Route::get('/manage/{resource}', [Admin\ResourceController::class, 'index'])->name('resources.index');
        Route::get('/manage/{resource}/create', [Admin\ResourceController::class, 'create'])->name('resources.create');
        Route::post('/manage/{resource}', [Admin\ResourceController::class, 'store'])->name('resources.store');
        Route::get('/manage/{resource}/{id}/edit', [Admin\ResourceController::class, 'edit'])->name('resources.edit');
        Route::put('/manage/{resource}/{id}', [Admin\ResourceController::class, 'update'])->name('resources.update');
        Route::delete('/manage/{resource}/{id}', [Admin\ResourceController::class, 'destroy'])->name('resources.destroy');
    });
});
