<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EscalationCaseController;
use App\Http\Controllers\EscalationConfirmController;
use App\Http\Controllers\EscalationPlaceholderController;
use App\Http\Controllers\EscalationSummaryController;
use App\Http\Controllers\EscalationTypeController;
use App\Http\Controllers\InboxController;
use App\Http\Controllers\InboxImageProxyController;
use App\Http\Controllers\ProfilController;
use App\Models\Escalation;
use App\Http\Controllers\UserController;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/dashboard');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'index'])->name('login.index');
    Route::post('/login', [LoginController::class, 'store'])->name('login.store');

    Route::get('/lupa-password', [PasswordResetController::class, 'forgotForm'])->name('lupa-password.index');
    Route::post('/lupa-password', [PasswordResetController::class, 'sendLink'])->name('lupa-password.store');
    Route::get('/reset-password/{token}/{email}', [PasswordResetController::class, 'resetForm'])->name('reset-password.index');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])->name('reset-password.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    Route::get('/dashboard', DashboardController::class)->name('dashboard');

    Route::middleware('permission:inbox')->prefix('inbox')->name('inbox.')->group(function () {
        // Registered before /{conversation} so "image-proxy" is not read as a conversation id.
        Route::get('/image-proxy', [InboxImageProxyController::class, 'show'])->name('image-proxy');
        Route::get('/attachment', [InboxImageProxyController::class, 'file'])->name('attachment');

        Route::middleware('nostore.json')->group(function () {
            Route::get('/', [InboxController::class, 'index'])->name('index');
            Route::post('/bulk', [InboxController::class, 'bulk'])->name('bulk');
            Route::get('/stream', [InboxController::class, 'stream'])->name('stream');
            Route::get('/{conversation}', [InboxController::class, 'show'])->name('show');
            Route::get('/{conversation}/messages', [InboxController::class, 'messages'])->name('messages');
            Route::get('/{conversation}/older', [InboxController::class, 'older'])->name('older');
            Route::get('/{conversation}/profile', [InboxController::class, 'profile'])->name('profile');
            Route::put('/{conversation}/status', [InboxController::class, 'updateStatus'])->name('status');
            Route::put('/{conversation}/star', [InboxController::class, 'toggleStar'])->name('star');
            Route::put('/{conversation}/read', [InboxController::class, 'toggleRead'])->name('read.toggle');
            Route::post('/{conversation}/escalation-summary', EscalationSummaryController::class)
                ->middleware('permission:manage escalations')
                ->name('escalation-summary');
            Route::post('/{conversation}/escalation-confirm', EscalationConfirmController::class)
                ->middleware('permission:manage escalations')
                ->name('escalation-confirm');
        });
    });

    Route::middleware('permission:manage escalations')->prefix('escalations')->name('escalations.')->group(function () {
        Route::get('/', [EscalationCaseController::class, 'index'])->name('index');

        // Registered before /{escalationCase} so "types" is not read as a case id.
        Route::middleware('permission:manage ai center')->prefix('types')->name('types.')->group(function () {
            Route::get('/', [EscalationTypeController::class, 'index'])->name('index');
            Route::post('/', [EscalationTypeController::class, 'store'])->name('store');
            Route::put('/{type}', [EscalationTypeController::class, 'update'])->name('update');
            Route::delete('/{type}', [EscalationTypeController::class, 'destroy'])->name('destroy');
        });

        Route::middleware('permission:manage ai center')->prefix('placeholders')->name('placeholders.')->group(function () {
            Route::get('/', [EscalationPlaceholderController::class, 'index'])->name('index');
            Route::post('/', [EscalationPlaceholderController::class, 'store'])->name('store');
            Route::put('/{key}', [EscalationPlaceholderController::class, 'update'])->name('update');
            Route::delete('/{key}', [EscalationPlaceholderController::class, 'destroy'])->name('destroy');
        });

        Route::get('/{escalationCase}', [EscalationCaseController::class, 'show'])->whereNumber('escalationCase')->name('show');
        Route::put('/{escalationCase}/status', [EscalationCaseController::class, 'updateStatus'])->whereNumber('escalationCase')->name('status');
        Route::put('/{escalationCase}/priority', [EscalationCaseController::class, 'updatePriority'])->whereNumber('escalationCase')->name('priority');
        Route::post('/{escalationCase}/notes', [EscalationCaseController::class, 'addNote'])->whereNumber('escalationCase')->name('notes');
        Route::post('/{escalationCase}/customer-update', [EscalationCaseController::class, 'customerUpdate'])->whereNumber('escalationCase')->name('customer-update');
        Route::post('/{escalationCase}/notify/{kind}', [EscalationCaseController::class, 'notify'])->whereNumber('escalationCase')->whereIn('kind', Escalation::EMAIL_KINDS)->name('notify');
        Route::post('/{escalationCase}/resolve', [EscalationCaseController::class, 'resolve'])->whereNumber('escalationCase')->name('resolve');
        Route::post('/{escalationCase}/close', [EscalationCaseController::class, 'close'])->whereNumber('escalationCase')->name('close');
    });

    Route::get('/profil', [ProfilController::class, 'index'])->name('profil.index');
    Route::post('/profil/update', [ProfilController::class, 'update'])->name('profil.update');
    Route::post('/profil/password', [ProfilController::class, 'updatePassword'])->name('profil.password');

    Route::resource('users', UserController::class)
        ->except('show')
        ->middleware('permission:manage users');
});
