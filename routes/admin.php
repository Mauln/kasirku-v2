<?php

declare(strict_types=1);

use App\Http\Controllers\Admin\AdminAuthController;
use App\Http\Controllers\Admin\AdminDashboardController;
use App\Http\Controllers\Admin\AdminMfaController;
use Illuminate\Support\Facades\Route;

Route::prefix('admin')->group(function (): void {
    Route::get('/login', [AdminAuthController::class, 'showLogin'])->name('admin.login');
    Route::post('/login', [AdminAuthController::class, 'login'])->middleware('throttle:admin-login');

    Route::middleware('auth:admin')->group(function (): void {
        Route::post('/logout', [AdminAuthController::class, 'logout'])->name('admin.logout');

        Route::get('/mfa/setup', [AdminMfaController::class, 'showSetup'])->name('admin.mfa.setup');
        Route::post('/mfa/setup', [AdminMfaController::class, 'confirmSetup']);
        Route::post('/mfa/recovery-ack', [AdminMfaController::class, 'acknowledgeRecoveryCodes'])
            ->name('admin.mfa.recovery-ack');

        Route::get('/mfa/verify', [AdminMfaController::class, 'showVerify'])->name('admin.mfa.verify');
        Route::post('/mfa/verify', [AdminMfaController::class, 'verify']);

        // Protected Backoffice Stack: auth:admin -> mfa -> admin.role -> audit
        Route::middleware(['mfa', 'audit'])->group(function (): void {
            Route::get('/', fn () => redirect('/admin/dashboard'));
            Route::get('/dashboard', [AdminDashboardController::class, 'index'])
                ->middleware('admin.role:dashboard:r')
                ->name('admin.dashboard');

            Route::post('/staff/{adminUser}/reset-mfa', [AdminMfaController::class, 'resetStaffMfa'])
                ->middleware('admin.role:mfa_reset:rw')
                ->name('admin.staff.reset-mfa');

            Route::get('/partners', fn () => response()->json(['module' => 'partner_management', 'status' => 'ok']))
                ->middleware('admin.role:partner_management:rw')
                ->name('admin.partners');

            Route::post('/tenants/{tenantId}/extend-trial', fn (string $tenantId) => response()->json(['tenant' => $tenantId, 'extended' => true]))
                ->middleware('admin.role:tenant_extend_trial:rw')
                ->name('admin.tenants.extend-trial');
        });
    });
});
