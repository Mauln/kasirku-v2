<?php

declare(strict_types=1);

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use App\Services\Auth\SessionRegistryService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;

class LoginController extends Controller
{
    public function __construct(
        private readonly SessionRegistryService $sessionRegistry,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function show(): View|RedirectResponse
    {
        if (Auth::guard('web')->check()) {
            return redirect('/app/dashboard');
        }

        return view('auth.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
            'remember' => ['nullable', 'boolean'],
        ]);

        $email = strtolower(trim($validated['email']));
        $user = User::withoutGlobalScopes()
            ->where('email', $email)
            ->first();

        if (! $user || ! Hash::check((string) $validated['password'], (string) $user->password_hash)) {
            $this->auditLogger->log(
                actorType: 'system',
                actorId: $user?->id,
                tenantId: $user?->tenant_id,
                action: 'auth.login_failed',
                entityType: 'user',
                entityId: $user ? (string) $user->id : null,
                request: $request,
            );

            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Email atau kata sandi salah.']);
        }

        if (! $user->is_active) {
            return back()
                ->withInput($request->only('email'))
                ->withErrors(['email' => 'Email atau kata sandi salah.']);
        }

        $remember = (bool) ($validated['remember'] ?? false);

        if ($remember) {
            config(['session.lifetime' => 60 * 24 * 30]);
        }

        Auth::guard('web')->login($user, false);
        $request->session()->regenerate();

        $user->forceFill(['last_login_at' => now()])->save();

        $this->sessionRegistry->recordMerchantLogin(
            user: $user,
            sessionId: $request->session()->getId(),
            rememberMe: $remember,
            request: $request,
        );

        $this->auditLogger->log(
            actorType: 'user',
            actorId: $user->id,
            tenantId: $user->tenant_id,
            action: 'auth.login',
            entityType: 'user',
            entityId: (string) $user->id,
            metadata: ['remember' => $remember, 'role' => $user->role],
            request: $request,
        );

        return redirect()->intended('/app/dashboard');
    }

    public function destroy(Request $request): RedirectResponse
    {
        $user = Auth::guard('web')->user();

        if ($user instanceof User) {
            // Logout Dashboard revokes ALL sessions of the user (POS + dashboard) per Architecture §6.3
            $this->sessionRegistry->revokeAllUserSessions($user, 'dashboard_logout', $request);

            $this->auditLogger->log(
                actorType: 'user',
                actorId: $user->id,
                tenantId: $user->tenant_id,
                action: 'auth.logout',
                entityType: 'user',
                entityId: (string) $user->id,
                request: $request,
            );
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect('/login')->with('status', 'Anda berhasil keluar dari Kasirku.');
    }
}
