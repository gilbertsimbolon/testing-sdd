<?php

use App\Http\Controllers\AiSettingsController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\ProfilController;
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

    Route::post('/profil/update', [ProfilController::class, 'update'])->name('profil.update');
    Route::post('/profil/password', [ProfilController::class, 'updatePassword'])->name('profil.password');

    Route::prefix('settings/ai-config')
        ->name('settings.ai-config.')
        ->middleware('permission:manage models')
        ->controller(AiSettingsController::class)
        ->group(function () {
            Route::get('/', 'index')->name('index');
            Route::post('/', 'store')->name('store');
            Route::post('/test-connection', 'testConnection')->name('test');
            Route::put('/{aiModel}', 'update')->name('update');
            Route::post('/{aiModel}/activate', 'activate')->name('activate');
            Route::delete('/{aiModel}', 'destroy')->name('destroy');
        });

    Route::resource('users', UserController::class)
        ->except('show')
        ->middleware('permission:manage users');
});
