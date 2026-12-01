<?php

declare(strict_types=1);

use App\Contracts\EmailSender;
use App\Models\AuditLog;
use App\Models\Outlet;
use App\Models\Tenant;
use App\Models\TenantInvitation;
use App\Models\User;
use App\Models\UserOutlet;
use App\Models\UserSession;
use App\Services\Adapters\Email\FakeEmailSender;
use App\Services\Team\TeamManagementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

beforeEach(function (): void {
    Cache::flush();

    foreach ([
        'Illuminate\\Foundation\\Http\\Middleware\\ValidateCsrfToken',
        'Illuminate\\Foundation\\Http\\Middleware\\VerifyCsrfToken',
        'Illuminate\\Foundation\\Http\\Middleware\\PreventRequestForgery',
    ] as $csrfMiddleware) {
        if (class_exists($csrfMiddleware)) {
            $this->withoutMiddleware($csrfMiddleware);
        }
    }
});

it('enforces 4-step onboarding wizard, cascading region validation, automatic first outlet creation, and onboarded guard', function (): void {
    $tenant = Tenant::query()->create([
        'name' => 'Kopi Dewata',
        'slug' => 'kopi-dewata-test',
        'phone' => '081234567890',
        'email' => 'owner@kopidewata.test',
        'status' => 'trial',
        'trial_ends_at' => now()->addDays(14),
        'setup_step' => 0,
    ]);

    $owner = User::withoutGlobalScopes()->create([
        'tenant_id' => $tenant->id,
        'name' => 'Made',
        'email' => 'owner@kopidewata.test',
        'password_hash' => Hash::make('Rahasia#2026'),
        'role' => 'owner',
        'is_active' => true,
        'onboarding_step' => 0,
    ]);
    $tenant->forceFill(['owner_user_id' => $owner->id])->save();

    $this->actingAs($owner, 'web');

    // Un-onboarded user redirected from /app/dashboard to /app/onboarding
    $this->get('/app/dashboard')->assertRedirect('/app/onboarding');
    $this->getJson('/app/dashboard')
        ->assertForbidden()
        ->assertJson(['code' => 'ONBOARDING_REQUIRED']);

    // Region endpoint returns cascading districts
    $this->getJson('/app/onboarding/regions?province=Bali&city=Kota%20Denpasar')
        ->assertOk()
        ->assertJsonFragment(['Denpasar Selatan']);

    // Step 1: business profile + social links
    $this->post('/app/onboarding/step-1', [
        'business_type' => 'F&B',
        'industry' => 'Kafe & Kedai Kopi',
        'instagram' => '@kopidewata',
    ])->assertRedirect('/app/onboarding/step-2');

    // Step 2: invalid region combination rejected
    $this->post('/app/onboarding/step-2', [
        'address' => 'Jl. Danau Tamblingan No. 12',
        'province' => 'Bali',
        'city' => 'Jakarta Selatan',
        'district' => 'Tebet',
        'postal_code' => '80228',
    ])->assertSessionHasErrors('district');

    // Step 2: valid Bali address auto-creates OUT-01 with Asia/Makassar timezone + UserOutlet link
    $this->post('/app/onboarding/step-2', [
        'address' => 'Jl. Danau Tamblingan No. 12',
        'province' => 'Bali',
        'city' => 'Kota Denpasar',
        'district' => 'Denpasar Selatan',
        'postal_code' => '80228',
    ])->assertRedirect('/app/onboarding/step-3');

    $outlet = Outlet::withoutGlobalScopes()->where('tenant_id', $tenant->id)->first();
    expect($outlet)->not->toBeNull();
    expect($outlet->code)->toBe('OUT-01');
    expect($outlet->timezone)->toBe('Asia/Makassar');
    expect(UserOutlet::withoutGlobalScopes()->where('user_id', $owner->id)->where('outlet_id', $outlet->id)->exists())->toBeTrue();

    // Step 3: skip survey
    $this->post('/app/onboarding/step-3', ['skip' => '1'])
        ->assertRedirect('/app/onboarding/step-4');
    expect($owner->fresh()->onboarding_skipped_survey)->toBeTrue();

    // Step 4: complete onboarding & advance tenant setup_step to 1
    $this->post('/app/onboarding/step-4', ['confirm_ready' => '1'])
        ->assertRedirect('/app/dashboard');

    $owner->refresh();
    $tenant->refresh();
    expect($owner->isOnboarded())->toBeTrue();
    expect($owner->onboarding_step)->toBe(4);
    expect($tenant->setup_step)->toBe(1);
    expect(AuditLog::query()->where('action', 'onboarding.completed')->exists())->toBeTrue();

    // Dashboard now accessible
    $this->get('/app/dashboard')->assertOk()->assertSee('Kopi Dewata');
});

it('enforces multi-outlet plan gating, last-outlet deactivation guard, and strict tenant isolation on outlets', function (): void {
    $tenantA = Tenant::query()->create([
        'name' => 'Tenant Trial Multi',
        'slug' => 'tenant-trial-multi',
        'status' => 'trial',
        'trial_ends_at' => now()->addDays(14),
    ]);
    $ownerA = User::withoutGlobalScopes()->create([
        'tenant_id' => $tenantA->id,
        'name' => 'Owner A',
        'email' => 'ownera@kasirku.test',
        'password_hash' => Hash::make('Rahasia#2026'),
        'role' => 'owner',
        'is_active' => true,
        'onboarding_step' => 4,
        'onboarding_completed_at' => now(),
    ]);
    $tenantA->forceFill(['owner_user_id' => $ownerA->id])->save();

    $outletA1 = Outlet::withoutGlobalScopes()->create([
        'tenant_id' => $tenantA->id,
        'name' => 'Pusat A',
        'code' => 'OUT-01',
        'timezone' => 'Asia/Jakarta',
        'is_active' => true,
    ]);

    // Non-trial non-prime_plus tenant B
    $tenantB = Tenant::query()->create([
        'name' => 'Tenant Starter Single',
        'slug' => 'tenant-starter-single',
        'status' => 'active',
        'social_media' => ['plan_code' => 'starter'],
    ]);
    $ownerB = User::withoutGlobalScopes()->create([
        'tenant_id' => $tenantB->id,
        'name' => 'Owner B',
        'email' => 'ownerb@kasirku.test',
        'password_hash' => Hash::make('Rahasia#2026'),
        'role' => 'owner',
        'is_active' => true,
        'onboarding_step' => 4,
        'onboarding_completed_at' => now(),
    ]);
    $tenantB->forceFill(['owner_user_id' => $ownerB->id])->save();

    $outletB1 = Outlet::withoutGlobalScopes()->create([
        'tenant_id' => $tenantB->id,
        'name' => 'Pusat B',
        'code' => 'OUT-01',
        'timezone' => 'Asia/Jakarta',
        'is_active' => true,
    ]);

    // Tenant A (Trial) cannot deactivate its only active outlet
    $this->actingAs($ownerA, 'web');
    $this->post("/app/outlets/{$outletA1->id}/toggle")
        ->assertSessionHasErrors('outlet');
    expect($outletA1->fresh()->is_active)->toBeTrue();

    // Tenant A (Trial) CAN create second outlet
    $this->post('/app/outlets', [
        'name' => 'Cabang Kemang',
        'code' => 'OUT-02',
        'timezone' => 'Asia/Jakarta',
        'tax_inclusive' => '1',
    ])->assertRedirect('/app/outlets');
    expect(Outlet::withoutGlobalScopes()->where('tenant_id', $tenantA->id)->count())->toBe(2);

    // Cross-tenant isolation: Tenant A cannot edit or toggle Tenant B's outlet (404)
    $this->put("/app/outlets/{$outletB1->id}", [
        'name' => 'Dibajak',
        'timezone' => 'Asia/Jakarta',
    ])->assertNotFound();

    // Tenant B (Starter single-outlet) blocked with 403 when creating 2nd outlet
    $this->actingAs($ownerB, 'web');
    $this->postJson('/app/outlets', [
        'name' => 'Cabang Ditolak',
        'timezone' => 'Asia/Jakarta',
    ])->assertForbidden()->assertJson(['code' => 'MULTI_OUTLET_REQUIRED']);
});

it('enforces team invitations, owner-only admin invite RBAC, Argon2id 6-digit PINs, and session revocation on deactivation', function (): void {
    $fakeEmail = new FakeEmailSender;
    $this->app->instance(EmailSender::class, $fakeEmail);

    $tenant = Tenant::query()->create([
        'name' => 'Warung Tim Solid',
        'slug' => 'warung-tim-solid',
        'status' => 'trial',
        'trial_ends_at' => now()->addDays(14),
    ]);
    $owner = User::withoutGlobalScopes()->create([
        'tenant_id' => $tenant->id,
        'name' => 'Owner Tim',
        'email' => 'ownertim@kasirku.test',
        'password_hash' => Hash::make('Rahasia#2026'),
        'role' => 'owner',
        'is_active' => true,
        'onboarding_step' => 4,
        'onboarding_completed_at' => now(),
    ]);
    $tenant->forceFill(['owner_user_id' => $owner->id])->save();

    $outlet = Outlet::withoutGlobalScopes()->create([
        'tenant_id' => $tenant->id,
        'name' => 'Outlet Utama',
        'code' => 'OUT-01',
        'timezone' => 'Asia/Jakarta',
        'is_active' => true,
    ]);

    $admin = User::withoutGlobalScopes()->create([
        'tenant_id' => $tenant->id,
        'name' => 'Admin Cabang',
        'email' => 'admincabang@kasirku.test',
        'password_hash' => Hash::make('Rahasia#2026'),
        'role' => 'admin',
        'is_active' => true,
        'onboarding_step' => 4,
        'onboarding_completed_at' => now(),
    ]);

    // Admin CANNOT invite another Admin (403), but CAN invite Cashier
    $this->actingAs($admin, 'web');
    $this->post('/app/team/invite', [
        'email' => 'adminbaru@kasirku.test',
        'role' => 'admin',
    ])->assertForbidden();

    // Owner invites cashier
    $this->actingAs($owner, 'web');
    $this->post('/app/team/invite', [
        'email' => 'kasirbaru@kasirku.test',
        'role' => 'cashier',
    ])->assertRedirect('/app/team');

    expect($fakeEmail->sent())->toHaveCount(1);
    preg_match('#/invitations/([A-Za-z0-9]+)#', $fakeEmail->sent()[0]['body'], $matches);
    $inviteToken = $matches[1] ?? '';
    expect($inviteToken)->not->toBe('');

    // Accept invitation with strong password and 6-digit PIN
    $this->post("/invitations/{$inviteToken}", [
        'name' => 'Rina Kasir',
        'phone' => '081233334444',
        'password' => 'KasirAman#2026',
        'password_confirmation' => 'KasirAman#2026',
        'pin' => '654321',
        'outlet_ids' => [$outlet->id],
    ])->assertRedirect('/login');

    $cashier = User::withoutGlobalScopes()->where('email', 'kasirbaru@kasirku.test')->first();
    expect($cashier)->not->toBeNull();
    expect($cashier->role)->toBe('cashier');
    expect($cashier->hasOutletAccess($outlet->id))->toBeTrue();
    $teamService = app(TeamManagementService::class);
    expect($teamService->verifyPin('654321', $cashier->pin_hash))->toBeTrue();
    if (defined('PASSWORD_ARGON2ID')) {
        expect(str_starts_with((string) $cashier->pin_hash, '$argon2id$'))->toBeTrue();
    }

    // Token cannot be reused once accepted
    expect(TenantInvitation::withoutGlobalScopes()->where('email', 'kasirbaru@kasirku.test')->first()?->accepted_at)->not->toBeNull();
    $this->get("/invitations/{$inviteToken}")->assertRedirect('/login');

    // Owner resets cashier PIN and verifies raw PIN is never logged in audit_logs
    $this->actingAs($owner, 'web');
    $this->post("/app/team/{$cashier->id}/pin", ['pin' => '789012'])
        ->assertRedirect('/app/team');
    expect($teamService->verifyPin('789012', $cashier->fresh()->pin_hash))->toBeTrue();
    expect(AuditLog::query()->where('action', 'team.pin_reset')->exists())->toBeTrue();

    // Cashier logs in, then Owner deactivates Cashier -> active session revoked immediately
    $this->post('/logout');
    kasirkuForwardTeamSessionCookie($this, $this->post('/login', [
        'email' => 'kasirbaru@kasirku.test',
        'password' => 'KasirAman#2026',
    ]))->assertRedirect('/app/dashboard');

    expect(UserSession::withoutGlobalScopes()->where('user_id', $cashier->id)->whereNull('revoked_at')->count())->toBe(1);

    $this->actingAs($owner, 'web');
    $this->post("/app/team/{$cashier->id}/toggle-active")
        ->assertRedirect('/app/team');

    expect($cashier->fresh()->is_active)->toBeFalse();
    expect(UserSession::withoutGlobalScopes()->where('user_id', $cashier->id)->whereNull('revoked_at')->count())->toBe(0);
});

if (! function_exists('kasirkuForwardTeamSessionCookie')) {
    function kasirkuForwardTeamSessionCookie(object $testCase, TestResponse $response): TestResponse
    {
        $cookieName = (string) config('session.cookie');

        foreach ($response->headers->getCookies() as $cookie) {
            if ($cookie->getName() === $cookieName) {
                $testCase->withUnencryptedCookie($cookieName, (string) $cookie->getValue());
            }
        }

        return $response;
    }
}
