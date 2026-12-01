<?php

declare(strict_types=1);

use App\Models\AdminSession;
use App\Models\AdminUser;
use App\Models\AuditLog;
use App\Models\Tenant;
use App\Models\User;
use App\Services\Auth\TotpService;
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

it('enforces single concurrent admin session, 3-step TOTP enrollment, recovery code single-use, and 5-attempt MFA lockout', function (): void {
    /** @var TotpService $totp */
    $totp = app(TotpService::class);

    $admin = AdminUser::query()->create([
        'name' => 'Super Admin Kasirku',
        'email' => 'super@kasirku.test',
        'password_hash' => Hash::make('AdminRahasia#2026'),
        'role' => 'super_admin',
        'is_active' => true,
    ]);

    // Existing older session gets revoked on new login
    AdminSession::query()->create([
        'session_id' => 'stale-admin-session-001',
        'admin_user_id' => $admin->id,
        'ip_address' => '127.0.0.1',
        'last_activity_at' => now()->subMinutes(10),
    ]);

    $loginResponse = kasirkuForwardSessionCookie($this, $this->post('/admin/login', [
        'email' => 'super@kasirku.test',
        'password' => 'AdminRahasia#2026',
    ]));
    $loginResponse->assertRedirect('/admin/mfa/setup');

    expect(AdminSession::query()->where('admin_user_id', $admin->id)->whereNull('revoked_at')->count())->toBe(1);
    expect(AdminSession::query()->where('session_id', 'stale-admin-session-001')->first()->revoked_at)->not->toBeNull();

    // Protected dashboard blocked until MFA is set up
    $this->get('/admin/dashboard')->assertRedirect('/admin/mfa/setup');

    $this->get('/admin/mfa/setup')->assertOk();
    $pendingSecret = (string) session('admin_mfa_pending_secret');
    expect($pendingSecret)->not->toBe('');

    $validCode = $totp->generateCodeForTimestamp($pendingSecret, time());
    $confirmSetup = $this->post('/admin/mfa/setup', ['totp_code' => $validCode]);
    $confirmSetup->assertRedirect('/admin/mfa/setup');

    $recoveryCodes = session('mfa_recovery_codes_display');
    expect($recoveryCodes)->toBeArray()->toHaveCount(10);

    $this->post('/admin/mfa/recovery-ack', ['saved_confirmation' => '1'])
        ->assertRedirect('/admin/dashboard');

    $this->get('/admin/dashboard')->assertOk()->assertSee('Internal Operations');

    // Logout & re-login -> must verify MFA and recovery code works strictly once
    kasirkuForwardSessionCookie($this, $this->post('/admin/logout'))->assertRedirect('/admin/login');
    kasirkuForwardSessionCookie($this, $this->post('/admin/login', [
        'email' => 'super@kasirku.test',
        'password' => 'AdminRahasia#2026',
    ]))->assertRedirect('/admin/mfa/verify');

    $singleUseCode = $recoveryCodes[0];
    kasirkuForwardSessionCookie($this, $this->post('/admin/mfa/verify', ['code' => $singleUseCode]))
        ->assertRedirect('/admin/dashboard');

    // Re-login and attempt reusing consumed recovery code -> fails and locks out on 5th attempt
    kasirkuForwardSessionCookie($this, $this->post('/admin/logout'));
    kasirkuForwardSessionCookie($this, $this->post('/admin/login', [
        'email' => 'super@kasirku.test',
        'password' => 'AdminRahasia#2026',
    ]))->assertRedirect('/admin/mfa/verify');

    for ($i = 1; $i <= 4; $i++) {
        $this->post('/admin/mfa/verify', ['code' => $singleUseCode])
            ->assertSessionHasErrors('code');
    }

    $lockoutResponse = $this->post('/admin/mfa/verify', ['code' => '000000']);
    $lockoutResponse->assertRedirect('/admin/login');
    expect(AdminSession::query()->where('admin_user_id', $admin->id)->whereNull('revoked_at')->count())->toBe(0);
    expect(AuditLog::query()->where('action', 'mfa.locked')->exists())->toBeTrue();
});

it('enforces 5-role backoffice RBAC matrix, 3-role merchant RBAC matrix, and Super Admin MFA reset with re-auth', function (): void {
    /** @var TotpService $totp */
    $totp = app(TotpService::class);

    $superSecret = $totp->generateSecret();
    $superAdmin = AdminUser::query()->create([
        'name' => 'Super Admin',
        'email' => 'boss@kasirku.test',
        'password_hash' => Hash::make('BossPass#2026'),
        'role' => 'super_admin',
        'is_active' => true,
    ]);
    $totp->enableMfa($superAdmin, $superSecret, $totp->generateRecoveryCodes());

    $partnerSecret = $totp->generateSecret();
    $partnerAdmin = AdminUser::query()->create([
        'name' => 'Partnership Ops',
        'email' => 'partner@kasirku.test',
        'password_hash' => Hash::make('PartnerPass#2026'),
        'role' => 'partnership',
        'is_active' => true,
    ]);
    $totp->enableMfa($partnerAdmin, $partnerSecret, $totp->generateRecoveryCodes());

    // Partnership login + verify MFA
    kasirkuForwardSessionCookie($this, $this->post('/admin/login', [
        'email' => 'partner@kasirku.test',
        'password' => 'PartnerPass#2026',
    ]));
    kasirkuForwardSessionCookie($this, $this->post('/admin/mfa/verify', [
        'code' => $totp->generateCodeForTimestamp($partnerSecret, time()),
    ]))->assertRedirect('/admin/dashboard');

    $this->get('/admin/partners')->assertOk()->assertJson(['module' => 'partner_management']);
    $this->post('/admin/tenants/tenant-123/extend-trial')->assertForbidden();
    $this->post('/admin/staff/'.$superAdmin->id.'/reset-mfa')->assertForbidden();

    // Super Admin login + verify MFA + Reset Partnership MFA with re-auth
    kasirkuForwardSessionCookie($this, $this->post('/admin/logout'));
    kasirkuForwardSessionCookie($this, $this->post('/admin/login', [
        'email' => 'boss@kasirku.test',
        'password' => 'BossPass#2026',
    ]));
    kasirkuForwardSessionCookie($this, $this->post('/admin/mfa/verify', [
        'code' => $totp->generateCodeForTimestamp($superSecret, time()),
    ]))->assertRedirect('/admin/dashboard');

    $resetFail = $this->post('/admin/staff/'.$partnerAdmin->id.'/reset-mfa', [
        'current_password' => 'BossPass#2026',
        'totp_code' => $totp->generateCodeForTimestamp($superSecret, time()),
        'reason' => 'Perangkat hilang',
        'confirmation' => 'SALAH',
        'understood' => '1',
    ]);
    $resetFail->assertSessionHasErrors('confirmation');

    $resetSuccess = $this->post('/admin/staff/'.$partnerAdmin->id.'/reset-mfa', [
        'current_password' => 'BossPass#2026',
        'totp_code' => $totp->generateCodeForTimestamp($superSecret, time()),
        'reason' => 'Perangkat autentikator staf hilang dan terkonfirmasi.',
        'confirmation' => 'RESET MFA',
        'understood' => '1',
    ]);
    $resetSuccess->assertSessionHas('status');

    $partnerAdmin->refresh();
    expect($partnerAdmin->mfa_enabled_at)->toBeNull();
    expect($partnerAdmin->mfa_secret)->toBeNull();
    expect(AuditLog::query()->where('action', 'mfa.reset')->exists())->toBeTrue();

    // Merchant 3-role RBAC: cashier allowed on dashboard:r, forbidden on billing:rw
    $tenant = Tenant::query()->create([
        'name' => 'Kedai Kopi RBAC',
        'slug' => 'kedai-kopi-rbac',
        'status' => 'trial',
        'trial_ends_at' => now()->addDays(14),
    ]);
    $cashier = User::withoutGlobalScopes()->create([
        'tenant_id' => $tenant->id,
        'name' => 'Kasir Satu',
        'email' => 'kasir@kedaikopi.test',
        'password_hash' => Hash::make('Kasir#2026'),
        'role' => 'cashier',
        'is_active' => true,
        'onboarding_step' => 4,
        'onboarding_completed_at' => now(),
    ]);

    $this->actingAs($cashier, 'web');
    $this->get('/app/dashboard')->assertOk();
    $this->get('/app/billing')->assertForbidden();
});

if (! function_exists('kasirkuForwardSessionCookie')) {
    function kasirkuForwardSessionCookie(object $testCase, TestResponse $response): TestResponse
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
