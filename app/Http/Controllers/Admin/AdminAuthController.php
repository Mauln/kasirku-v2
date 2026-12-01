<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AdminUser;
use App\Services\Audit\AuditLogger;
use App\Services\Auth\SessionRegistryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class AdminAuthController extends Controller
{
    public function __construct(
        private readonly SessionRegistryService $sessionRegistry,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function showLogin(): View|RedirectResponse
    {
        if (Auth::guard('admin')->check()) {
            return redirect('/admin/dashboard');
        }

        return view('admin.auth.login');
    }

    public function login(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);

        $email = strtolower(trim($validated['email']));
        $admin = AdminUser::query()->where('email', $email)->first();

        if (! $admin || ! $admin->is_active || ! Hash::check((string) $validated['password'], (string) $admin->password_hash)) {
            $this->auditLogger->log(
                actorType: 'system',
                actorId: $admin?->id,
                tenantId: null,
                action: 'admin_auth.login_failed',
                entityType: 'admin_user',
                entityId: $admin ? (string) $admin->id : null,
                request: $request,
            );

            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Kredensial backoffice tidak valid.']);
        }

        Auth::guard('admin')->login($admin, false);
        $request->session()->regenerate();
        $request->session()->forget(['admin_mfa_attempts', 'admin_mfa_pending_secret', 'mfa_recovery_codes_display']);

        $admin->forceFill(['last_login_at' => now()])->save();

        // Single concurrent session per internal admin + unverified MFA state
        $this->sessionRegistry->recordAdminLogin(
            admin: $admin,
            sessionId: $request->session()->getId(),
            request: $request,
        );

        $this->auditLogger->log(
            actorType: 'admin',
            actorId: $admin->id,
            tenantId: null,
            action: 'admin_auth.login',
            entityType: 'admin_user',
            entityId: (string) $admin->id,
            metadata: ['role' => $admin->role, 'mfa_enrolled' => $admin->mfa_enabled_at !== null],
            request: $request,
        );

        if ($admin->mfa_enabled_at === null) {
            return redirect('/admin/mfa/setup');
        }

        return redirect('/admin/mfa/verify');
    }

    public function logout(Request $request): RedirectResponse
    {
        $admin = Auth::guard('admin')->user();

        if ($admin instanceof AdminUser) {
            $this->sessionRegistry->revokeAllAdminSessions($admin, 'admin_logout', $request);

            $this->auditLogger->log(
                actorType: 'admin',
                actorId: $admin->id,
                tenantId: null,
                action: 'admin_auth.logout',
                entityType: 'admin_user',
                entityId: (string) $admin->id,
                request: $request,
            );
        }

        Auth::guard('admin')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/admin/login')->with('status', 'Anda berhasil keluar dari Backoffice.');
    }
}
