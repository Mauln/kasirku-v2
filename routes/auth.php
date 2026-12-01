<?php

declare(strict_types=1);

use App\Http\Controllers\Auth\EmailVerificationController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\Auth\PasswordResetController;
use App\Http\Controllers\Auth\RegisterController;
use App\Http\Controllers\Merchant\DashboardController;
use Illuminate\Support\Facades\Route;

// Public Merchant Auth Routes
Route::middleware('guest:web')->group(function (): void {
    Route::get('/register', [RegisterController::class, 'showStep1'])->name('register');
    Route::post('/register', [RegisterController::class, 'submitStep1'])->middleware('throttle:auth-register');
    Route::get('/register/otp', [RegisterController::class, 'showOtp'])->name('register.otp');
    Route::post('/register/otp', [RegisterController::class, 'verifyOtp'])->name('register.otp.verify');
    Route::post('/register/otp/resend', [RegisterController::class, 'resendOtp'])
        ->middleware('throttle:otp-request')
        ->name('register.otp.resend');
    Route::get('/register/password', [RegisterController::class, 'showPassword'])->name('register.password');
    Route::post('/register/password', [RegisterController::class, 'completeRegistration'])->name('register.complete');

    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:auth-login');

    Route::get('/forgot-password', [PasswordResetController::class, 'showForgot'])->name('password.request');
    Route::post('/forgot-password', [PasswordResetController::class, 'sendResetLink'])
        ->middleware('throttle:forgot-password')
        ->name('password.email');
    Route::get('/reset-password/{token}', [PasswordResetController::class, 'showResetForm'])->name('password.reset');
    Route::post('/reset-password', [PasswordResetController::class, 'reset'])->name('password.update');
});

Route::post('/logout', [LoginController::class, 'destroy'])
    ->middleware('auth:web')
    ->name('logout');

// Email Verification Routes
Route::get('/verify-email/notice', [EmailVerificationController::class, 'notice'])
    ->middleware('auth:web')
    ->name('verification.notice');
Route::get('/verify-email/{token}', [EmailVerificationController::class, 'verify'])
    ->name('verification.verify');
Route::post('/verify-email/resend', [EmailVerificationController::class, 'resend'])
    ->middleware('auth:web')
    ->name('verification.send');

// Authenticated Merchant Workspace (Sub-Fase 1A/1B Core Stack: auth -> tenant -> onboarded -> role -> audit)
Route::prefix('app')
    ->middleware(['auth:web', 'tenant', 'onboarded', 'audit'])
    ->group(function (): void {
        Route::get('/dashboard', [DashboardController::class, 'index'])
            ->middleware('role:dashboard:r')
            ->name('merchant.dashboard');

        Route::get('/billing', fn () => response()->json(['module' => 'billing', 'status' => 'ok']))
            ->middleware('role:billing:rw')
            ->name('merchant.billing');
    });
