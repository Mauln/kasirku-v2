<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminUser;
use App\Services\Audit\AuditLogger;
use App\Services\Auth\SessionRegistryService;
use App\Services\Auth\TotpService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AdminMfaController extends Controller
{
    public const MAX_MFA_ATTEMPTS = 5;

    public function __construct(
        private readonly TotpService $totpService,
        private readonly SessionRegistryService $sessionRegistry,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function showSetup(Request $request): View|RedirectResponse
    {
        $admin = Auth::guard('admin')->user();
        if (! $admin instanceof AdminUser) {
            return redirect('/admin/login');
        }

        $recoveryCodes = $request->session()->get('mfa_recovery_codes_display');
        if ($admin->mfa_enabled_at !== null && is_array($recoveryCodes)) {
            return view('admin.auth.mfa-recovery-codes', [
                'admin' => $admin,
                'recoveryCodes' => $recoveryCodes,
            ]);
        }

        if ($admin->mfa_enabled_at !== null) {
            return redirect('/admin/mfa/verify');
        }

        $secret = (string) $request->session()->get('admin_mfa_pending_secret', '');
        if ($secret === '') {
            $secret = $this->totpService->generateSecret();
            $request->session()->put('admin_mfa_pending_secret', $secret);
        }

        $provisioningUri = $this->totpService->getProvisioningUri('Kasirku Backoffice', $admin->email, $secret);

        return view('admin.auth.mfa-setup', [
            'admin' => $admin,
            'secret' => $secret,
            'provisioningUri' => $provisioningUri,
        ]);
    }

    public function confirmSetup(Request $request): RedirectResponse
    {
        $admin = Auth::guard('admin')->user();
        if (! $admin instanceof AdminUser) {
            return redirect('/admin/login');
        }

        $validated = $request->validate([
            'totp_code' => ['required', 'digits:6'],
        ]);

        $secret = (string) $request->session()->get('admin_mfa_pending_secret', '');
        if ($secret === '' || ! $this->totpService->verifyCode($secret, (string) $validated['totp_code'])) {
            return back()->withErrors([
                'totp_code' => 'Kode TOTP 6 digit tidak valid. Periksa sinkronisasi waktu aplikasi autentikator.',
            ]);
        }

        $recoveryCodes = $this->totpService->generateRecoveryCodes(10);
        $this->totpService->enableMfa($admin, $secret, $recoveryCodes);
        $this->sessionRegistry->markAdminMfaVerified($admin, $request->session()->getId());

        $request->session()->forget('admin_mfa_pending_secret');
        $request->session()->put('mfa_recovery_codes_display', $recoveryCodes);

        $this->auditLogger->log(
            actorType: 'admin',
            actorId: $admin->id,
            tenantId: null,
            action: 'mfa.enabled',
            entityType: 'admin_user',
            entityId: (string) $admin->id,
            metadata: ['recovery_codes_count' => count($recoveryCodes)],
            request: $request,
        );

        return redirect('/admin/mfa/setup');
    }

    public function acknowledgeRecoveryCodes(Request $request): RedirectResponse
    {
        $request->validate([
            'saved_confirmation' => ['accepted'],
        ], [
            'saved_confirmation.accepted' => 'Centang konfirmasi bahwa 10 recovery codes sudah Anda simpan.',
        ]);

        $request->session()->forget('mfa_recovery_codes_display');

        return redirect('/admin/dashboard')->with('status', 'MFA TOTP aktif dan siap digunakan.');
    }

    public function showVerify(Request $request): View|RedirectResponse
    {
        $admin = Auth::guard('admin')->user();
        if (! $admin instanceof AdminUser) {
            return redirect('/admin/login');
        }

        if ($admin->mfa_enabled_at === null) {
            return redirect('/admin/mfa/setup');
        }

        return view('admin.auth.mfa-verify', [
            'admin' => $admin,
            'attemptsUsed' => (int) $request->session()->get('admin_mfa_attempts', 0),
            'maxAttempts' => self::MAX_MFA_ATTEMPTS,
        ]);
    }

    public function verify(Request $request): RedirectResponse
    {
        $admin = Auth::guard('admin')->user();
        if (! $admin instanceof AdminUser) {
            return redirect('/admin/login');
        }

        $validated = $request->validate([
            'code' => ['required', 'string', 'min:6', 'max:16'],
        ]);

        $input = trim((string) $validated['code']);
        $secret = $this->totpService->decryptSecret($admin);

        $isTotpMatch = $secret !== null && $this->totpService->verifyCode($secret, $input);
        $isRecoveryMatch = ! $isTotpMatch && $this->totpService->consumeRecoveryCode($admin, $input);

        if ($isTotpMatch || $isRecoveryMatch) {
            $request->session()->forget('admin_mfa_attempts');
            $this->sessionRegistry->markAdminMfaVerified($admin, $request->session()->getId());

            $this->auditLogger->log(
                actorType: 'admin',
                actorId: $admin->id,
                tenantId: null,
                action: $isRecoveryMatch ? 'mfa.recovery_used' : 'mfa.verified',
                entityType: 'admin_user',
                entityId: (string) $admin->id,
                request: $request,
            );

            return redirect('/admin/dashboard');
        }

        $attempts = (int) $request->session()->get('admin_mfa_attempts', 0) + 1;
        $request->session()->put('admin_mfa_attempts', $attempts);

        if ($attempts >= self::MAX_MFA_ATTEMPTS) {
            $this->sessionRegistry->revokeAllAdminSessions($admin, 'mfa_lockout_5_attempts', $request);

            $this->auditLogger->log(
                actorType: 'admin',
                actorId: $admin->id,
                tenantId: null,
                action: 'mfa.locked',
                entityType: 'admin_user',
                entityId: (string) $admin->id,
                metadata: ['attempts' => $attempts],
                request: $request,
            );

            Auth::guard('admin')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect('/admin/login')->withErrors([
                'email' => 'Sesi dicabut karena 5 kali gagal verifikasi MFA. Silakan login ulang.',
            ]);
        }

        $remaining = self::MAX_MFA_ATTEMPTS - $attempts;

        return back()->withErrors([
            'code' => "Kode TOTP atau recovery code tidak valid. Sisa percobaan: {$remaining}.",
        ]);
    }

    public function resetStaffMfa(Request $request, AdminUser $adminUser): RedirectResponse
    {
        $actor = Auth::guard('admin')->user();
        if (! $actor instanceof AdminUser) {
            return redirect('/admin/login');
        }

        $validated = $request->validate([
            'current_password' => ['required', 'string'],
            'totp_code' => ['required', 'digits:6'],
            'reason' => ['required', 'string', 'min:5', 'max:500'],
            'confirmation' => ['required', 'in:RESET MFA'],
            'understood' => ['accepted'],
        ]);

        if (! Hash::check((string) $validated['current_password'], (string) $actor->password_hash)) {
            return back()->withErrors(['current_password' => 'Kata sandi konfirmasi tidak sesuai.']);
        }

        $actorSecret = $this->totpService->decryptSecret($actor);
        if ($actorSecret === null || ! $this->totpService->verifyCode($actorSecret, (string) $validated['totp_code'])) {
            return back()->withErrors(['totp_code' => 'Kode TOTP re-auth tidak valid.']);
        }

        $adminUser->forceFill([
            'mfa_secret' => null,
            'mfa_recovery_codes' => null,
            'mfa_enabled_at' => null,
        ])->save();

        $this->sessionRegistry->revokeAllAdminSessions($adminUser, 'super_admin_mfa_reset', $request);

        $this->auditLogger->log(
            actorType: 'admin',
            actorId: $actor->id,
            tenantId: null,
            action: 'mfa.reset',
            entityType: 'admin_user',
            entityId: (string) $adminUser->id,
            metadata: ['reason' => trim((string) $validated['reason'])],
            request: $request,
        );

        return back()->with('status', "MFA untuk {$adminUser->name} berhasil direset dan seluruh sesinya dicabut.");
    }
}
