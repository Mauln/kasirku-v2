<?php

declare(strict_types=1);

namespace App\Services\Guard;

use App\Exceptions\ProductionGuardException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Throwable;

class ProductionGuardService
{
    /**
     * Evaluate all 8 mandatory production guard rules (Architecture §8.1 & Rule §13.3).
     *
     * @return array<int, array{rule: int, env_key: string, message: string, expected: string}>
     */
    public function evaluate(): array
    {
        $violations = [];

        // Rule #1: OTP_DRIVER must not be log or fake
        $otpDriver = (string) config('services.otp.driver', 'log');
        if (in_array($otpDriver, ['log', 'fake', ''], true)) {
            $violations[] = [
                'rule' => 1,
                'env_key' => 'OTP_DRIVER',
                'message' => 'OTP_DRIVER cannot be log or fake in production',
                'expected' => 'fonnte or email',
            ];
        }

        // Rule #2: MAIL_MAILER must not be log or array
        $mailMailer = (string) config('mail.default', 'log');
        if (in_array($mailMailer, ['log', 'array', ''], true)) {
            $violations[] = [
                'rule' => 2,
                'env_key' => 'MAIL_MAILER',
                'message' => 'MAIL_MAILER cannot be log or array in production',
                'expected' => 'ses, postmark, or smtp',
            ];
        }

        // Rule #3: APP_DEBUG must be false
        if ((bool) config('app.debug', false) === true) {
            $violations[] = [
                'rule' => 3,
                'env_key' => 'APP_DEBUG',
                'message' => 'APP_DEBUG must be false in production',
                'expected' => 'false',
            ];
        }

        // Rule #4: TELESCOPE_ENABLED must be false
        $telescopeEnabled = (bool) config('telescope.enabled', config('services.guard.telescope_enabled', false));
        if ($telescopeEnabled === true) {
            $violations[] = [
                'rule' => 4,
                'env_key' => 'TELESCOPE_ENABLED',
                'message' => 'TELESCOPE_ENABLED must be false in production',
                'expected' => 'false',
            ];
        }

        // Rule #5: SESSION_DRIVER must be redis
        $sessionDriver = (string) config('session.driver', 'file');
        if ($sessionDriver !== 'redis') {
            $violations[] = [
                'rule' => 5,
                'env_key' => 'SESSION_DRIVER',
                'message' => 'SESSION_DRIVER must be redis in production',
                'expected' => 'redis',
            ];
        }

        // Rule #6: QUEUE_CONNECTION must not be sync
        $queueDriver = (string) config('queue.default', 'sync');
        if (in_array($queueDriver, ['sync', ''], true)) {
            $violations[] = [
                'rule' => 6,
                'env_key' => 'QUEUE_CONNECTION',
                'message' => 'QUEUE_CONNECTION cannot be sync in production',
                'expected' => 'redis',
            ];
        }

        // Rule #7: Required provider credentials must not be empty when non-fake driver is active
        $missingCredentials = $this->findMissingProviderCredentials($otpDriver);
        if ($missingCredentials !== []) {
            $violations[] = [
                'rule' => 7,
                'env_key' => implode(', ', $missingCredentials),
                'message' => 'Required provider credentials cannot be empty for active non-fake drivers',
                'expected' => 'non-empty secret configured via env',
            ];
        }

        // Rule #8: APP_URL must use https:// and FORCE_HTTPS must be true
        $appUrl = (string) config('app.url', '');
        $forceHttps = (bool) config('services.guard.force_https', false);
        if (! str_starts_with($appUrl, 'https://') || ! $forceHttps) {
            $violations[] = [
                'rule' => 8,
                'env_key' => 'APP_URL, FORCE_HTTPS',
                'message' => 'APP_URL must start with https:// and FORCE_HTTPS must be true in production',
                'expected' => 'APP_URL=https://... & FORCE_HTTPS=true',
            ];
        }

        return $violations;
    }

    public function enforceIfProduction(): void
    {
        if (! app()->isProduction()) {
            return;
        }

        if (! (bool) config('services.guard.enforced', false)) {
            return;
        }

        $violations = $this->evaluate();
        if ($violations !== []) {
            $this->recordFailure($violations);

            throw new ProductionGuardException($violations);
        }
    }

    /**
     * @param  array<int, array{rule: int, env_key: string, message: string, expected: string}>  $violations
     */
    public function recordFailure(array $violations): void
    {
        $sanitized = array_map(
            static fn (array $item): array => [
                'rule' => $item['rule'],
                'env_key' => $item['env_key'],
                'value' => '***',
                'expected' => $item['expected'],
            ],
            $violations
        );

        Log::critical('[ENV_GUARD_FAILED] Production guard check failed', [
            'action' => 'env_guard_failed',
            'violations' => $sanitized,
        ]);

        try {
            if (Schema::hasTable('audit_logs')) {
                DB::table('audit_logs')->insert([
                    'action' => 'env_guard_failed',
                    'entity_type' => 'system',
                    'metadata' => json_encode(['violations' => $sanitized], JSON_THROW_ON_ERROR),
                    'created_at' => now(),
                ]);
            }
        } catch (Throwable) {
            // Safe fallback before database or audit_logs table is available
        }
    }

    /**
     * @return array<int, string>
     */
    private function findMissingProviderCredentials(string $otpDriver): array
    {
        $missing = [];

        if ($otpDriver === 'fonnte') {
            if (trim((string) config('services.otp.fonnte.token', '')) === '') {
                $missing[] = 'FONNTE_TOKEN';
            }
            if (trim((string) config('services.otp.fonnte.url', '')) === '') {
                $missing[] = 'FONNTE_URL';
            }
        }

        $storageDriver = (string) config('services.storage.driver', 'local');
        if (in_array($storageDriver, ['s3', 'r2', 'minio'], true)) {
            if (trim((string) config('services.storage.key', '')) === '') {
                $missing[] = 'STORAGE_KEY';
            }
            if (trim((string) config('services.storage.secret', '')) === '') {
                $missing[] = 'STORAGE_SECRET';
            }
            if (trim((string) config('services.storage.bucket', '')) === '') {
                $missing[] = 'STORAGE_BUCKET';
            }
        }

        $errorDriver = (string) config('services.error_tracker.driver', 'log');
        if (in_array($errorDriver, ['sentry', 'glitchtip'], true)) {
            if (trim((string) config('services.error_tracker.dsn', '')) === '') {
                $missing[] = 'SENTRY_LARAVEL_DSN';
            }
        }

        return $missing;
    }
}
