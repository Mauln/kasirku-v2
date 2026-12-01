<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\User;
use App\Models\UserSession;
use App\Services\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class ResolveTenantMiddleware
{
    public function __construct(private readonly TenantContext $tenantContext) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = Auth::guard('web')->user();

        if (! $user instanceof User) {
            $this->tenantContext->clear();

            return $request->expectsJson()
                ? response()->json(['message' => 'Unauthenticated.'], 401)
                : redirect('/login');
        }

        if (! $user->is_active) {
            Auth::guard('web')->logout();
            $this->tenantContext->clear();

            return $request->expectsJson()
                ? response()->json(['message' => 'Akun dinonaktifkan.'], 403)
                : redirect('/login')->withErrors(['email' => 'Akun Anda tidak aktif.']);
        }

        $sessionId = $request->session()->getId();
        $sessionMeta = UserSession::withoutGlobalScopes()
            ->where('session_id', $sessionId)
            ->where('user_id', $user->id)
            ->first();

        if ($sessionMeta !== null && $sessionMeta->revoked_at !== null) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            $this->tenantContext->clear();

            return $request->expectsJson()
                ? response()->json(['message' => 'Sesi telah dicabut. Silakan masuk kembali.'], 401)
                : redirect('/login')->withErrors(['email' => 'Sesi Anda telah berakhir. Silakan masuk kembali.']);
        }

        if ($sessionMeta !== null) {
            $sessionMeta->forceFill(['last_activity_at' => now()])->save();
        }

        $this->tenantContext->set($user->tenant_id);

        try {
            return $next($request);
        } finally {
            $this->tenantContext->clear();
        }
    }
}
