<?php

use App\Http\Controllers\AppearanceController;
use App\Http\Controllers\AttachmentDownloadController;
use App\Http\Controllers\Auth\InviteController;
use App\Http\Controllers\Auth\OidcController;
use App\Http\Controllers\Auth\PasswordChangeController;
use App\Http\Controllers\Auth\SignInController;
use App\Http\Controllers\DigestUnsubscribeController;
use App\Http\Controllers\ExportController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\LogoController;
use App\Http\Controllers\ScanDownloadController;
use App\Queries\Inventory\FindScanDownload;
use App\Support\Logo;
use Illuminate\Support\Facades\Route;

// Signed out too: the sign-in page, the favicon and mail show the logos.
Route::get('/branding/logo/{slot}', LogoController::class)->whereIn('slot', array_keys(Logo::SLOTS))->name('branding.logo');

Route::middleware('guest')->group(function () {
    Route::get('/sign-in', [SignInController::class, 'show'])->name('login');
    Route::post('/sign-in', [SignInController::class, 'store']);
    Route::get('/sign-in/microsoft', [OidcController::class, 'start'])->middleware('throttle:30,1')->name('login.oidc');
    Route::middleware('throttle:30,1')->group(function () {
        Route::get('/invite/{user}/{token}', [InviteController::class, 'show'])->whereNumber('user')->name('invite.show');
        Route::post('/invite/{user}/{token}', [InviteController::class, 'store'])->whereNumber('user');
    });
});

Route::get('/sign-in/microsoft/callback', [OidcController::class, 'callback'])->middleware(['throttle:30,1', 'session.limits'])->name('login.oidc.callback');

// The token is the only authorization: these work signed out, and the post takes a mail client's one click
// unsubscribe, which carries no CSRF token.
Route::middleware('throttle:30,1')->group(function () {
    Route::get('/digest/unsubscribe/{token}', [DigestUnsubscribeController::class, 'show'])->where('token', '[A-Za-z0-9_-]+')->name('digest.unsubscribe');
    Route::post('/digest/unsubscribe/{token}', [DigestUnsubscribeController::class, 'store'])->where('token', '[A-Za-z0-9_-]+');
});

Route::middleware(['auth', 'session.limits'])->group(function () {
    Route::get('/password', [PasswordChangeController::class, 'edit'])->name('password.change');
    Route::post('/password', [PasswordChangeController::class, 'update']);
    Route::post('/sign-out', [SignInController::class, 'destroy'])->name('logout');
});

Route::middleware(['auth', 'session.limits', 'password.changed'])->group(function () {
    Route::get('/', HomeController::class)->name('home');
    Route::view('/about', 'about')->name('about');

    Route::view('/dashboard', 'dashboard.index')->middleware('permission:dashboard.view')->name('dashboard');
    Route::view('/users', 'users.index')->middleware('permission:users.view')->name('users');
    Route::view('/scan-tokens', 'scan-tokens.index')->middleware('permission:scan_tokens.manage')->name('scan-tokens');
    Route::view('/settings', 'settings.index')->middleware('permission:settings.view')->name('settings');

    Route::view('/items', 'items.index')->middleware('permission:items.view')->name('items');
    Route::get('/items/export', [ExportController::class, 'items'])->middleware('permission:inventory.export')->name('items.export');
    Route::view('/items/new', 'items.create')->middleware('permission:items.edit')->name('items.create');
    Route::view('/items/import', 'items.import')->middleware('permission:inventory.import')->name('items.import');
    Route::get('/items/import/downloads/{file}', ScanDownloadController::class)->whereIn('file', FindScanDownload::FILES)->middleware('permission:inventory.import')->name('items.import.download');
    Route::view('/items/{item}', 'items.show')->whereNumber('item')->middleware('permission:items.view')->name('items.show');

    Route::view('/vendors', 'vendors.index')->middleware('permission:vendors.view')->name('vendors');
    Route::get('/vendors/export', [ExportController::class, 'vendors'])->middleware('permission:inventory.export')->name('vendors.export');
    Route::view('/vendors/new', 'vendors.create')->middleware('permission:vendors.edit')->name('vendors.create');
    Route::view('/vendors/{vendor}', 'vendors.show')->whereNumber('vendor')->middleware('permission:vendors.view')->name('vendors.show');

    Route::get('/questionnaires/export', [ExportController::class, 'questionnaires'])->middleware('permission:inventory.export', 'permission:questionnaires.view')->name('questionnaires.export');
    Route::get('/questionnaires/attachments/{attachment}', AttachmentDownloadController::class)->whereNumber('attachment')->middleware('permission:questionnaires.view')->name('questionnaires.attachments.download');

    Route::view('/stakeholders', 'stakeholders.index')->middleware('permission:stakeholders.view')->name('stakeholders');
    Route::view('/stakeholders/{stakeholder}', 'stakeholders.show')->whereNumber('stakeholder')->middleware('permission:stakeholders.view')->name('stakeholders.show');

    Route::view('/stakeholders/{stakeholder}/digest', 'stakeholders.digest')->whereNumber('stakeholder')->middleware('permission:stakeholders.edit')->name('stakeholders.digest');

    Route::view('/review-queue', 'review-queue.index')->middleware('permission:review_queue.view')->name('review-queue');

    Route::view('/published', 'published.index')->middleware('permission:published.view')->name('published');
    Route::view('/published/{item}', 'published.show')->whereNumber('item')->middleware('permission:published.view')->name('published.show');

    Route::view('/audit-log', 'audit-log.index')->middleware('permission:audit.view')->name('audit-log');
    Route::get('/audit-log/export', [ExportController::class, 'auditLog'])->middleware('permission:audit.view', 'permission:inventory.export')->name('audit-log.export');

    Route::put('/appearance', AppearanceController::class)->name('appearance.update');

    Route::post('/account/microsoft', [OidcController::class, 'link'])->middleware('throttle:10,1')->name('account.microsoft.link');
});
