<?php

declare(strict_types=1);

namespace App\Services\Auth;

use App\Models\AdminSession;
use App\Models\AdminUser;
use App\Models\User;
use App\Models\UserSession;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Session;

class SessionRegistryService
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function recordMerchantLogin(
        User $user,
        string $sessionId,
        bool $rememberMe,
        ?Request $request = null,
    ): UserSession {
        return UserSession::withoutGlobalScopes()->updateOrCreate(
            ['session_id' => $sessionId],
            [
                'tenant_id' => $user->tenant_id,
                'user_id' => $user->id,
                'ip_address' => $request?->ip(),
                'user_agent' => $request?->userAgent() ? substr((string) $request->userAgent(), 0, 255) : null,
                'is_remember_me' => $rememberMe,
                'last_activity_at' => now(),
                'revoked_at' => null,
            ],
        );
    }

    public function revokeAllUserSessions(User $user, string $reason = 'logout', ?Request $request = null): int
    {
        $activeSessions = UserSession::withoutGlobalScopes()
            ->where('user_id', $user->id)
            ->whereNull('revoked_at')
            ->get();

        $handler = Session::getHandler();
        $revokedCount = 0;

        foreach ($activeSessions as $session) {
            $handler->destroy($session->session_id);
            $session->forceFill(['revoked_at' => now()])->save();
            $revokedCount++;
        }

        $this->auditLogger->log(
            actorType: 'user',
            actorId: $user->id,
            tenantId: $user->tenant_id,
            action: 'session.revoked_all',
            entityType: 'user',
            entityId: (string) $user->id,
            metadata: ['reason' => $reason, 'revoked_count' => $revokedCount],
            request: $request,
        );

        return $revokedCount;
    }

    public function recordAdminLogin(AdminUser $admin, string $sessionId, ?Request $request = null): AdminSession
    {
        // Concurrent session rule: max 1 active backoffice session per admin
        $this->revokeAllAdminSessions($admin, 'concurrent_login_replaced', $request);

        return AdminSession::query()->updateOrCreate(
            ['session_id' => $sessionId],
            [
                'admin_user_id' => $admin->id,
                'ip_address' => $request?->ip(),
                'user_agent' => $request?->userAgent() ? substr((string) $request->userAgent(), 0, 255) : null,
                'mfa_verified_at' => null,
                'reauth_at' => null,
                'last_activity_at' => now(),
                'revoked_at' => null,
            ],
        );
    }

    public function markAdminMfaVerified(AdminUser $admin, string $sessionId): void
    {
        AdminSession::query()
            ->where('admin_user_id', $admin->id)
            ->where('session_id', $sessionId)
            ->whereNull('revoked_at')
            ->update([
                'mfa_verified_at' => now(),
                'last_activity_at' => now(),
            ]);
    }

    public function revokeAllAdminSessions(AdminUser $admin, string $reason = 'logout', ?Request $request = null): int
    {
        $activeSessions = AdminSession::query()
            ->where('admin_user_id', $admin->id)
            ->whereNull('revoked_at')
            ->get();

        $handler = Session::getHandler();
        $revokedCount = 0;

        foreach ($activeSessions as $session) {
            $handler->destroy($session->session_id);
            $session->forceFill(['revoked_at' => now()])->save();
            $revokedCount++;
        }

        $this->auditLogger->log(
            actorType: 'admin',
            actorId: $admin->id,
            tenantId: null,
            action: 'admin_session.revoked_all',
            entityType: 'admin_user',
            entityId: (string) $admin->id,
            metadata: ['reason' => $reason, 'revoked_count' => $revokedCount],
            request: $request,
        );

        return $revokedCount;
    }
}
