<?php

declare(strict_types=1);

namespace App\Services\Adapters\Otp;

use App\Contracts\OtpSender;
use Illuminate\Support\Facades\Log;
use Throwable;

class CompositeOtpSender implements OtpSender
{
    public function __construct(
        private readonly OtpSender $primary,
        private readonly OtpSender $fallback,
    ) {}

    public function send(string $target, string $code, string $channel = 'whatsapp'): bool
    {
        try {
            if ($this->primary->send($target, $code, $channel)) {
                return true;
            }
        } catch (Throwable $exception) {
            Log::warning('[OTP_FALLBACK] Primary OTP sender threw exception, switching to fallback', [
                'channel' => $channel,
                'error' => $exception->getMessage(),
            ]);
        }

        Log::warning('[OTP_FALLBACK] Primary OTP delivery failed, invoking fallback channel', [
            'event' => 'otp.fallback',
            'channel' => $channel,
        ]);

        try {
            $fallbackSent = $this->fallback->send($target, $code, 'email');
            if (! $fallbackSent) {
                Log::error('[OTP_FALLBACK_FAILED] Fallback OTP delivery returned false', [
                    'event' => 'otp.fallback_failed',
                ]);
            }

            return $fallbackSent;
        } catch (Throwable $exception) {
            Log::error('[OTP_FALLBACK_FAILED] Fallback OTP delivery threw exception', [
                'event' => 'otp.fallback_failed',
                'error' => $exception->getMessage(),
            ]);

            return false;
        }
    }
}
