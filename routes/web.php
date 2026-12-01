<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\EscalationCaseController;
use App\Http\Controllers\EscalationTypeController;
use App\Http\Controllers\InboxController;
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

    Route::get('/inbox', [InboxController::class, 'index'])
        ->middleware('permission:inbox')
        ->name('inbox.index');

    Route::get('/escalations', [EscalationCaseController::class, 'index'])
        ->middleware('permission:manage escalations')
        ->name('escalations.index');

    Route::get('/escalations/types', [EscalationTypeController::class, 'index'])
        ->middleware(['permission:manage escalations', 'permission:manage ai center'])
        ->name('escalations.types.index');

    Route::get('/profil', [ProfilController::class, 'index'])->name('profil.index');
    Route::post('/profil/update', [ProfilController::class, 'update'])->name('profil.update');
    Route::post('/profil/password', [ProfilController::class, 'updatePassword'])->name('profil.password');

    Route::resource('users', UserController::class)
        ->except('show')
        ->middleware('permission:manage users');
});
