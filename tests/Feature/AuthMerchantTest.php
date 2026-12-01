<?php

declare(strict_types=1);

use App\Contracts\EmailSender;
use App\Contracts\OtpSender;
use App\Models\AuditLog;
use App\Models\EmailVerification;
use App\Models\OtpVerification;
use App\Models\PasswordReset;
use App\Models\Tenant;
use App\Models\User;
use App\Models\UserSession;
use App\Services\Adapters\Email\FakeEmailSender;
use App\Services\Adapters\Otp\FakeOtpSender;
use App\Services\Auth\EmailVerificationService;
use App\Services\Auth\OtpService;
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

it('rejects registration without UU PDP consent and enforces 3-step OTP + strong password + 14-day trial creation', function (): void {
    $fakeOtp = new FakeOtpSender;
    $fakeEmail = new FakeEmailSender;
    $this->app->instance(OtpSender::class, $fakeOtp);
    $this->app->instance(EmailSender::class, $fakeEmail);

    $missingConsent = $this->post('/register', [
        'business_name' => 'Kopi Nusantara',
        'owner_name' => 'Budi Santoso',
        'email' => 'budi@kopinusantara.test',
        'phone' => '081234567890',
    ]);
    $missingConsent->assertSessionHasErrors('consent');

    $step1 = $this->post('/register', [
        'business_name' => 'Kopi Nusantara',
        'owner_name' => 'Budi Santoso',
        'email' => 'budi@kopinusantara.test',
        'phone' => '081234567890',
        'consent' => '1',
    ]);
    $step1->assertRedirect('/register/otp');

    expect($fakeOtp->sent())->toHaveCount(1);
    $otpCode = $fakeOtp->sent()[0]['code'];

    // Weak password blocked before completion or wrong OTP rejected first
    $badOtp = $this->post('/register/otp', ['otp_code' => '000000']);
    $badOtp->assertSessionHasErrors('otp_code');

    $goodOtp = $this->post('/register/otp', ['otp_code' => $otpCode]);
    $goodOtp->assertRedirect('/register/password');

    $weakPassword = $this->post('/register/password', [
        'password' => 'lemah123',
        'password_confirmation' => 'lemah123',
    ]);
    $weakPassword->assertSessionHasErrors('password');

    $complete = $this->post('/register/password', [
        'password' => 'Rahasia#2026',
        'password_confirmation' => 'Rahasia#2026',
    ]);
    $complete->assertRedirect('/verify-email/notice');

    $tenant = Tenant::query()->where('email', 'budi@kopinusantara.test')->first();
    $user = User::withoutGlobalScopes()->where('email', 'budi@kopinusantara.test')->first();

    expect($tenant)->not->toBeNull();
    expect($tenant->status)->toBe('trial');
    expect($tenant->owner_user_id)->toBe($user->id);
    expect($user->role)->toBe('owner');
    expect($fakeEmail->sent())->toHaveCount(1);
    expect(UserSession::withoutGlobalScopes()->where('user_id', $user->id)->whereNull('revoked_at')->count())->toBe(1);
    expect(AuditLog::query()->where('action', 'tenant.registered')->exists())->toBeTrue();
});

it('locks OTP after 5 failed attempts and rejects expired OTP codes', function (): void {
    $fakeOtp = new FakeOtpSender;
    $this->app->instance(OtpSender::class, $fakeOtp);

    /** @var OtpService $otpService */
    $otpService = app(OtpService::class);
    $record = $otpService->issue('081299990000', 'whatsapp', 'register');

    for ($i = 1; $i <= 4; $i++) {
        $attempt = $otpService->verify('081299990000', '999999', 'register');
        expect($attempt['valid'])->toBeFalse();
        expect($attempt['reason'])->toBe('invalid_code');
        expect($attempt['remaining_attempts'])->toBe(5 - $i);
    }

    $fifth = $otpService->verify('081299990000', '999999', 'register');
    expect($fifth['valid'])->toBeFalse();
    expect($fifth['reason'])->toBe('max_attempts');

    // Fresh OTP expired after 5 minutes
    $expiredRecord = $otpService->issue('081288887777', 'whatsapp', 'register');
    OtpVerification::query()->whereKey($expiredRecord->id)->update([
        'expires_at' => now()->subMinute(),
    ]);

    $expiredResult = $otpService->verify('081288887777', $fakeOtp->sent()[1]['code'], 'register');
    expect($expiredResult['valid'])->toBeFalse();
    expect($expiredResult['reason'])->toBe('expired');
});

it('enforces email verification token consumption and max 3 resends per 24 hours', function (): void {
    $fakeEmail = new FakeEmailSender;
    $this->app->instance(EmailSender::class, $fakeEmail);

    $tenant = Tenant::query()->create([
        'name' => 'Warung Maju',
        'slug' => 'warung-maju-test',
        'status' => 'trial',
        'trial_ends_at' => now()->addDays(14),
    ]);

    $user = User::withoutGlobalScopes()->create([
        'tenant_id' => $tenant->id,
        'name' => 'Siti',
        'email' => 'siti@warungmaju.test',
        'password_hash' => Hash::make('Rahasia#2026'),
        'role' => 'owner',
        'is_active' => true,
    ]);

    /** @var EmailVerificationService $service */
    $service = app(EmailVerificationService::class);

    // Initial verification email does not count toward resend cap
    expect($service->sendForUser($user, false)['sent'])->toBeTrue();
    expect($service->sendForUser($user, true)['sent'])->toBeTrue();
    expect($service->sendForUser($user, true)['sent'])->toBeTrue();
    expect($service->sendForUser($user, true)['sent'])->toBeTrue();

    $fourthResend = $service->sendForUser($user, true);
    expect($fourthResend['sent'])->toBeFalse();
    expect($fourthResend['reason'])->toBe('resend_limit_reached');

    $lastBody = $fakeEmail->sent()[3]['body'];
    preg_match('#/verify-email/([A-Za-z0-9]+)#', $lastBody, $matches);
    expect($matches[1] ?? null)->not->toBeNull();

    $verifyResponse = $this->get('/verify-email/'.$matches[1]);
    $verifyResponse->assertRedirect('/login');

    $user->refresh();
    expect($user->email_verified_at)->not->toBeNull();
    expect(EmailVerification::query()->whereNotNull('verified_at')->count())->toBe(1);
});

it('returns generic login errors, revokes all sessions on logout and password reset, and keeps audit_logs immutable', function (): void {
    $fakeEmail = new FakeEmailSender;
    $this->app->instance(EmailSender::class, $fakeEmail);

    $tenant = Tenant::query()->create([
        'name' => 'Toko Jaya',
        'slug' => 'toko-jaya-test',
        'status' => 'trial',
        'trial_ends_at' => now()->addDays(14),
    ]);

    $user = User::withoutGlobalScopes()->create([
        'tenant_id' => $tenant->id,
        'name' => 'Andi',
        'email' => 'andi@tokojaya.test',
        'password_hash' => Hash::make('Rahasia#2026'),
        'role' => 'owner',
        'is_active' => true,
        'onboarding_step' => 4,
        'onboarding_completed_at' => now(),
    ]);

    $badLogin = $this->post('/login', [
        'email' => 'tidakada@tokojaya.test',
        'password' => 'Salah#123',
    ]);
    $badLogin->assertSessionHasErrors('email');
    expect(session('errors')->first('email'))->toBe('Email atau kata sandi salah.');

    $goodLogin = kasirkuForwardSessionCookie($this, $this->post('/login', [
        'email' => 'andi@tokojaya.test',
        'password' => 'Rahasia#2026',
        'remember' => '1',
    ]));
    $goodLogin->assertRedirect('/app/dashboard');

    $this->get('/app/dashboard')->assertOk()->assertSee('Toko Jaya');
    expect(UserSession::withoutGlobalScopes()->where('user_id', $user->id)->whereNull('revoked_at')->count())->toBe(1);

    $logout = kasirkuForwardSessionCookie($this, $this->post('/logout'));
    $logout->assertRedirect('/login');
    expect(UserSession::withoutGlobalScopes()->where('user_id', $user->id)->whereNull('revoked_at')->count())->toBe(0);

    // Simulate an active session on another device, then trigger forgot & reset password
    UserSession::withoutGlobalScopes()->create([
        'session_id' => 'other-device-session-001',
        'tenant_id' => $tenant->id,
        'user_id' => $user->id,
        'ip_address' => '10.0.0.5',
        'is_remember_me' => false,
        'last_activity_at' => now(),
    ]);
    expect(UserSession::withoutGlobalScopes()->where('user_id', $user->id)->whereNull('revoked_at')->count())->toBe(1);

    $this->post('/forgot-password', ['email' => 'andi@tokojaya.test'])->assertSessionHas('status');
    $resetBody = $fakeEmail->sent()[0]['body'];
    preg_match('#/reset-password/([A-Za-z0-9]+)#', $resetBody, $resetMatches);
    $plainResetToken = $resetMatches[1];

    $this->post('/reset-password', [
        'token' => $plainResetToken,
        'password' => 'BaruAman#2026',
        'password_confirmation' => 'BaruAman#2026',
    ])->assertRedirect('/login');

    expect(UserSession::withoutGlobalScopes()->where('user_id', $user->id)->whereNull('revoked_at')->count())->toBe(0);
    expect(PasswordReset::query()->whereNotNull('used_at')->count())->toBe(1);
    expect(Hash::check('BaruAman#2026', $user->fresh()->password_hash))->toBeTrue();

    // Token cannot be reused
    $this->post('/reset-password', [
        'token' => $plainResetToken,
        'password' => 'BaruLagi#2026',
        'password_confirmation' => 'BaruLagi#2026',
    ])->assertRedirect('/forgot-password');

    // AuditLog INSERT-only immutability enforcement
    $audit = AuditLog::query()->firstOrFail();
    expect(fn () => $audit->update(['action' => 'tampered']))->toThrow(RuntimeException::class);
    expect(fn () => $audit->delete())->toThrow(RuntimeException::class);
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
