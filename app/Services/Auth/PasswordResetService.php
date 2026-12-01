<?php

declare(strict_types=1);

namespace App\Services\Auth;

use App\Contracts\EmailSender;
use App\Models\PasswordReset;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class PasswordResetService
{
    public const TTL_MINUTES = 30;

    public function __construct(
        private readonly EmailSender $emailSender,
        private readonly SessionRegistryService $sessionRegistry,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function requestReset(string $email, ?Request $request = null): void
    {
        $normalizedEmail = strtolower(trim($email));
        $users = User::withoutGlobalScopes()
            ->where('email', $normalizedEmail)
            ->where('is_active', true)
            ->get();

        foreach ($users as $user) {
            PasswordReset::query()
                ->where('user_id', $user->id)
                ->whereNull('used_at')
                ->update(['used_at' => now()]);

            $plainToken = Str::random(64);
            $record = PasswordReset::query()->create([
                'user_id' => $user->id,
                'token_hash' => hash('sha256', $plainToken),
                'expires_at' => now()->addMinutes(self::TTL_MINUTES),
            ]);

            $resetUrl = url("/reset-password/{$plainToken}");
            $this->emailSender->send(
                to: $user->email,
                subject: 'Reset Kata Sandi Kasirku',
                body: "Gunakan tautan berikut dalam 30 menit untuk mengatur ulang kata sandi Anda: {$resetUrl}",
            );

            $this->auditLogger->log(
                actorType: 'user',
                actorId: $user->id,
                tenantId: $user->tenant_id,
                action: 'password_reset.requested',
                entityType: 'password_reset',
                entityId: (string) $record->id,
                request: $request,
            );
        }
    }

    public function findValidToken(string $plainToken): ?PasswordReset
    {
        if (trim($plainToken) === '') {
            return null;
        }

        return PasswordReset::query()
            ->where('token_hash', hash('sha256', $plainToken))
            ->whereNull('used_at')
            ->where('expires_at', '>', now())
            ->latest('id')
            ->first();
    }

    public function resetPassword(string $plainToken, string $newPassword, ?Request $request = null): bool
    {
        $record = $this->findValidToken($plainToken);
        if (! $record) {
            return false;
        }

        $user = User::withoutGlobalScopes()->find($record->user_id);
        if (! $user) {
            return false;
        }

        $user->forceFill([
            'password_hash' => Hash::make($newPassword),
        ])->save();

        $record->update(['used_at' => now()]);

        // Revoke all active sessions after password reset (PRD §7.12)
        $this->sessionRegistry->revokeAllUserSessions($user, 'password_reset', $request);

        $this->auditLogger->log(
            actorType: 'user',
            actorId: $user->id,
            tenantId: $user->tenant_id,
            action: 'password_reset.completed',
            entityType: 'user',
            entityId: (string) $user->id,
            request: $request,
        );

        return true;
    }
}
