<?php

declare(strict_types=1);

use App\Http\Controllers\Merchant\GlobalSearchController;
use App\Http\Controllers\Merchant\OnboardingController;
use App\Http\Controllers\Merchant\OutletController;
use App\Http\Controllers\Merchant\SetupChecklistController;
use App\Http\Controllers\Merchant\TeamController;
use Illuminate\Support\Facades\Route;

// Public Invitation Acceptance Routes
Route::get('/invitations/{token}', [TeamController::class, 'showAcceptInvitation'])
    ->name('invitations.accept.show');
Route::post('/invitations/{token}', [TeamController::class, 'acceptInvitation'])
    ->name('invitations.accept.store');

// Authenticated Merchant Workspace — Sub-Fase 1B Onboarding, Outlets & Team
Route::prefix('app')
    ->middleware(['auth:web', 'tenant', 'audit'])
    ->group(function (): void {
        Route::get('/', fn () => redirect('/app/dashboard'))->name('merchant.root');

        // 4-Step Onboarding Wizard (accessible before onboarding completion)
        Route::middleware('role:dashboard:r')->group(function (): void {
            Route::get('/onboarding', [OnboardingController::class, 'index'])->name('merchant.onboarding');
            Route::get('/onboarding/step-1', [OnboardingController::class, 'showStep1'])->name('merchant.onboarding.step1');
            Route::post('/onboarding/step-1', [OnboardingController::class, 'storeStep1'])->name('merchant.onboarding.step1.store');
            Route::get('/onboarding/step-2', [OnboardingController::class, 'showStep2'])->name('merchant.onboarding.step2');
            Route::post('/onboarding/step-2', [OnboardingController::class, 'storeStep2'])->name('merchant.onboarding.step2.store');
            Route::get('/onboarding/step-3', [OnboardingController::class, 'showStep3'])->name('merchant.onboarding.step3');
            Route::post('/onboarding/step-3', [OnboardingController::class, 'storeStep3'])->name('merchant.onboarding.step3.store');
            Route::get('/onboarding/step-4', [OnboardingController::class, 'showStep4'])->name('merchant.onboarding.step4');
            Route::post('/onboarding/step-4', [OnboardingController::class, 'storeStep4'])->name('merchant.onboarding.step4.store');
            Route::get('/onboarding/regions', [OnboardingController::class, 'regions'])->name('merchant.onboarding.regions');
        });

        // Post-Onboarding Modules (guarded by onboarded middleware)
        Route::middleware('onboarded')->group(function (): void {
            Route::get('/outlets', [OutletController::class, 'index'])
                ->middleware('role:outlets:r')
                ->name('merchant.outlets.index');
            Route::post('/outlets', [OutletController::class, 'store'])
                ->middleware('role:outlets:rw')
                ->name('merchant.outlets.store');
            Route::put('/outlets/{outletId}', [OutletController::class, 'update'])
                ->middleware('role:outlets:rw')
                ->name('merchant.outlets.update');
            Route::post('/outlets/{outletId}/toggle', [OutletController::class, 'toggle'])
                ->middleware('role:outlets:rw')
                ->name('merchant.outlets.toggle');

            Route::get('/team', [TeamController::class, 'index'])
                ->middleware('role:team:r')
                ->name('merchant.team.index');
            Route::post('/team/invite', [TeamController::class, 'invite'])
                ->middleware('role:team:rw')
                ->name('merchant.team.invite');
            Route::post('/team/invitations/{invitationId}/revoke', [TeamController::class, 'revokeInvitation'])
                ->middleware('role:team:rw')
                ->name('merchant.team.invitations.revoke');
            Route::post('/team/{memberId}/pin', [TeamController::class, 'updatePin'])
                ->middleware('role:team:rw')
                ->name('merchant.team.pin');
            Route::post('/team/{memberId}/outlets', [TeamController::class, 'updateOutlets'])
                ->middleware('role:team:rw')
                ->name('merchant.team.outlets');
            Route::post('/team/{memberId}/toggle-active', [TeamController::class, 'toggleActive'])
                ->middleware('role:team:rw')
                ->name('merchant.team.toggle');

            // Sub-Fase 1C: Setup Awal Owner (10 Langkah) & Pencarian Global (Ctrl+K)
            Route::post('/setup/dismiss', [SetupChecklistController::class, 'dismiss'])
                ->middleware('role:dashboard:rw')
                ->name('merchant.setup.dismiss');
            Route::post('/setup/steps/{stepKey}/complete', [SetupChecklistController::class, 'completeStep'])
                ->middleware('role:dashboard:rw')
                ->name('merchant.setup.complete');

            Route::get('/api/partials/search/results', [GlobalSearchController::class, 'results'])
                ->middleware(['role:dashboard:r', 'partial', 'throttle:global-search'])
                ->name('merchant.search.results');
        });
    });
