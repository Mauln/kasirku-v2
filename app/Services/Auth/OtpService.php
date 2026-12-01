<?php

declare(strict_types=1);

namespace App\Services\Auth;

use App\Contracts\OtpSender;
use App\Models\OtpVerification;
use App\Services\Audit\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class OtpService
{
    public const TTL_MINUTES = 5;

    public const MAX_ATTEMPTS = 5;

    public function __construct(
        private readonly OtpSender $otpSender,
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * Issue a 6-digit OTP (5-min expiry, max 5 attempts) and dispatch via OtpSender contract.
     */
    public function issue(
        string $target,
        string $channel = 'whatsapp',
        string $purpose = 'register',
        ?string $tenantId = null,
        ?Request $request = null,
    ): OtpVerification {
        $normalizedTarget = $this->normalizeTarget($target);

        // Invalidate previous active OTPs for same target & purpose
        OtpVerification::query()
            ->where('target', $normalizedTarget)
            ->where('purpose', $purpose)
            ->whereNull('used_at')
            ->update(['used_at' => now()]);

        $plainCode = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

        $record = OtpVerification::query()->create([
            'tenant_id' => $tenantId,
            'target' => $normalizedTarget,
            'channel' => $channel,
            'purpose' => $purpose,
            'code_hash' => Hash::make($plainCode),
            'attempts' => 0,
            'expires_at' => now()->addMinutes(self::TTL_MINUTES),
        ]);

        $sent = $this->otpSender->send($normalizedTarget, $plainCode, $channel);

        $this->auditLogger->log(
            actorType: 'system',
            actorId: null,
            tenantId: $tenantId,
            action: $sent ? 'otp.issued' : 'otp.dispatch_failed',
            entityType: 'otp_verification',
            entityId: (string) $record->id,
            metadata: [
                'channel' => $channel,
                'purpose' => $purpose,
                'target_masked' => $this->maskTarget($normalizedTarget),
            ],
            request: $request,
        );

        return $record;
    }

    /**
     * Verify a 6-digit OTP code. Returns ['valid' => bool, 'reason' => string, 'remaining_attempts' => int].
     *
     * @return array{valid: bool, reason: string, remaining_attempts: int}
     */
    public function verify(
        string $target,
        string $code,
        string $purpose = 'register',
        ?Request $request = null,
    ): array {
        $normalizedTarget = $this->normalizeTarget($target);

        $record = OtpVerification::query()
            ->where('target', $normalizedTarget)
            ->where('purpose', $purpose)
            ->whereNull('used_at')
            ->latest('id')
            ->first();

        if (! $record) {
            return [
                'valid' => false,
                'reason' => 'not_found',
                'remaining_attempts' => 0,
            ];
        }

        if ($record->expires_at->isPast()) {
            return [
                'valid' => false,
                'reason' => 'expired',
                'remaining_attempts' => 0,
            ];
        }

        if ($record->attempts >= self::MAX_ATTEMPTS) {
            return [
                'valid' => false,
                'reason' => 'max_attempts',
                'remaining_attempts' => 0,
            ];
        }

        if (! Hash::check(trim($code), $record->code_hash)) {
            $record->increment('attempts');
            $remaining = max(0, self::MAX_ATTEMPTS - (int) $record->attempts);

            $this->auditLogger->log(
                actorType: 'system',
                actorId: null,
                tenantId: $record->tenant_id,
                action: $remaining === 0 ? 'otp.locked' : 'otp.failed',
                entityType: 'otp_verification',
                entityId: (string) $record->id,
                metadata: [
                    'purpose' => $purpose,
                    'remaining_attempts' => $remaining,
                ],
                request: $request,
            );

            return [
                'valid' => false,
                'reason' => $remaining === 0 ? 'max_attempts' : 'invalid_code',
                'remaining_attempts' => $remaining,
            ];
        }

        $record->update(['used_at' => now()]);

        $this->auditLogger->log(
            actorType: 'system',
            actorId: null,
            tenantId: $record->tenant_id,
            action: 'otp.verified',
            entityType: 'otp_verification',
            entityId: (string) $record->id,
            metadata: ['purpose' => $purpose],
            request: $request,
        );

        return [
            'valid' => true,
            'reason' => 'verified',
            'remaining_attempts' => self::MAX_ATTEMPTS - (int) $record->attempts,
        ];
    }

    public function normalizeTarget(string $target): string
    {
        $trimmed = trim($target);
        if (str_contains($trimmed, '@')) {
            return strtolower($trimmed);
        }

        $digits = preg_replace('/[^0-9]/', '', $trimmed) ?? '';
        if (str_starts_with($digits, '0')) {
            return '62'.substr($digits, 1);
        }

        return $digits;
    }

    private function maskTarget(string $target): string
    {
        if (strlen($target) <= 4) {
            return '****';
        }

        return substr($target, 0, 3).'****'.substr($target, -3);
    }
}
