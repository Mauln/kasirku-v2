<?php

declare(strict_types=1);

namespace App\Services\Auth;

use App\Contracts\EmailSender;
use App\Models\EmailVerification;
use App\Models\User;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class EmailVerificationService
{
    public const TTL_HOURS = 24;

    public const MAX_RESENDS_PER_24H = 3;

    public function __construct(
        private readonly EmailSender $emailSender,
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * Send initial verification email (resend_count = 0) or resend up to 3x per 24 hours.
     *
     * @return array{sent: bool, reason: string, remaining_resends: int}
     */
    public function sendForUser(User $user, bool $isResend = false, ?Request $request = null): array
    {
        $usedResendsLast24h = (int) EmailVerification::query()
            ->where('user_id', $user->id)
            ->where('created_at', '>=', now()->subHours(24))
            ->sum('resend_count');

        if ($isResend && $usedResendsLast24h >= self::MAX_RESENDS_PER_24H) {
            return [
                'sent' => false,
                'reason' => 'resend_limit_reached',
                'remaining_resends' => 0,
            ];
        }

        $plainToken = Str::random(64);
        $tokenHash = hash('sha256', $plainToken);

        $record = EmailVerification::query()->create([
            'user_id' => $user->id,
            'email' => $user->email,
            'token_hash' => $tokenHash,
            'expires_at' => now()->addHours(self::TTL_HOURS),
            'resend_count' => $isResend ? 1 : 0,
        ]);

        $verifyUrl = url("/verify-email/{$plainToken}");
        $this->emailSender->send(
            to: $user->email,
            subject: 'Verifikasi Email Akun Kasirku Anda',
            body: "Halo {$user->name}, silakan verifikasi email Anda dalam 24 jam melalui tautan: {$verifyUrl}",
        );

        $this->auditLogger->log(
            actorType: 'user',
            actorId: $user->id,
            tenantId: $user->tenant_id,
            action: $isResend ? 'email_verification.resent' : 'email_verification.sent',
            entityType: 'email_verification',
            entityId: (string) $record->id,
            metadata: ['resend_count' => $isResend ? $usedResendsLast24h + 1 : $usedResendsLast24h],
            request: $request,
        );

        $newUsed = $isResend ? $usedResendsLast24h + 1 : $usedResendsLast24h;

        return [
            'sent' => true,
            'reason' => 'sent',
            'remaining_resends' => max(0, self::MAX_RESENDS_PER_24H - $newUsed),
        ];
    }

    public function verifyToken(string $plainToken, ?Request $request = null): ?User
    {
        if (trim($plainToken) === '') {
            return null;
        }

        $tokenHash = hash('sha256', $plainToken);

        $record = EmailVerification::query()
            ->where('token_hash', $tokenHash)
            ->whereNull('verified_at')
            ->where('expires_at', '>', now())
            ->latest('id')
            ->first();

        if (! $record) {
            return null;
        }

        $user = User::withoutGlobalScopes()->find($record->user_id);
        if (! $user) {
            return null;
        }

        $now = now();
        $record->update(['verified_at' => $now]);

        if ($user->email_verified_at === null) {
            $user->forceFill(['email_verified_at' => $now])->save();
        }

        $this->auditLogger->log(
            actorType: 'user',
            actorId: $user->id,
            tenantId: $user->tenant_id,
            action: 'email_verification.verified',
            entityType: 'user',
            entityId: (string) $user->id,
            request: $request,
        );

        return $user;
    }
}
