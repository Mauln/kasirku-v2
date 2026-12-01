<?php

declare(strict_types=1);

namespace App\Http\Middleware;

use App\Models\AdminSession;
use App\Models\AdminUser;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminMfaMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $admin = Auth::guard('admin')->user();

        if (! $admin instanceof AdminUser || ! $admin->is_active) {
            Auth::guard('admin')->logout();

            return $request->expectsJson()
                ? response()->json(['message' => 'Unauthenticated admin.'], 401)
                : redirect('/admin/login');
        }

        $sessionId = $request->session()->getId();
        $sessionMeta = AdminSession::query()
            ->where('admin_user_id', $admin->id)
            ->where('session_id', $sessionId)
            ->first();

        if (! $sessionMeta || $sessionMeta->revoked_at !== null) {
            Auth::guard('admin')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return $request->expectsJson()
                ? response()->json(['message' => 'Sesi admin telah dicabut.'], 401)
                : redirect('/admin/login')->withErrors(['email' => 'Sesi admin Anda tidak valid atau telah dicabut.']);
        }

        if ($admin->mfa_enabled_at === null) {
            if ($request->expectsJson()) {
                return response()->json([
                    'code' => 'MFA_SETUP_REQUIRED',
                    'message' => 'Aktivasi MFA TOTP wajib dilakukan sebelum mengakses Backoffice.',
                    'redirect' => '/admin/mfa/setup',
                ], 403);
            }

            return redirect('/admin/mfa/setup');
        }

        if ($sessionMeta->mfa_verified_at === null) {
            if ($request->expectsJson()) {
                return response()->json([
                    'code' => 'MFA_VERIFICATION_REQUIRED',
                    'message' => 'Verifikasi MFA TOTP 6 digit diperlukan.',
                    'redirect' => '/admin/mfa/verify',
                ], 403);
            }

            return redirect('/admin/mfa/verify');
        }

        $sessionMeta->forceFill(['last_activity_at' => now()])->save();

        return $next($request);
    }
}
