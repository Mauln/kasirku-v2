<?php

declare(strict_types=1);

namespace App\Services\Auth;

use App\Models\AdminUser;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;

class TotpService
{
    private const BASE32_ALPHABET = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';

    private const PERIOD_SECONDS = 30;

    private const DIGITS = 6;

    public function generateSecret(int $length = 32): string
    {
        $secret = '';
        $maxIndex = strlen(self::BASE32_ALPHABET) - 1;

        for ($i = 0; $i < $length; $i++) {
            $secret .= self::BASE32_ALPHABET[random_int(0, $maxIndex)];
        }

        return $secret;
    }

    public function getProvisioningUri(string $issuer, string $accountEmail, string $secret): string
    {
        $encodedIssuer = rawurlencode($issuer);
        $encodedLabel = rawurlencode($issuer.':'.$accountEmail);

        return "otpauth://totp/{$encodedLabel}?secret={$secret}&issuer={$encodedIssuer}&algorithm=SHA1&digits=".self::DIGITS.'&period='.self::PERIOD_SECONDS;
    }

    public function verifyCode(string $base32Secret, string $code, int $window = 1, ?int $timestamp = null): bool
    {
        $normalizedCode = preg_replace('/\s+/', '', $code) ?? '';
        if (! preg_match('/^\d{6}$/', $normalizedCode)) {
            return false;
        }

        $binarySecret = $this->decodeBase32($base32Secret);
        if ($binarySecret === '') {
            return false;
        }

        $currentTime = $timestamp ?? time();
        $currentCounter = (int) floor($currentTime / self::PERIOD_SECONDS);

        for ($offset = -$window; $offset <= $window; $offset++) {
            $expected = $this->hotp($binarySecret, $currentCounter + $offset);
            if (hash_equals($expected, $normalizedCode)) {
                return true;
            }
        }

        return false;
    }

    public function generateCodeForTimestamp(string $base32Secret, int $timestamp): string
    {
        $binarySecret = $this->decodeBase32($base32Secret);
        $counter = (int) floor($timestamp / self::PERIOD_SECONDS);

        return $this->hotp($binarySecret, $counter);
    }

    /**
     * Generate 10 single-use uppercase alphanumeric recovery codes (e.g. ABCD-EFGH).
     *
     * @return list<string>
     */
    public function generateRecoveryCodes(int $count = 10): array
    {
        $codes = [];
        for ($i = 0; $i < $count; $i++) {
            $raw = strtoupper(Str::random(8));
            $codes[] = substr($raw, 0, 4).'-'.substr($raw, 4, 4);
        }

        return $codes;
    }

    /**
     * Encrypt and store TOTP secret + 10 single-use recovery codes on AdminUser.
     *
     * @param  list<string>  $recoveryCodes
     */
    public function enableMfa(AdminUser $admin, string $plainSecret, array $recoveryCodes): void
    {
        $admin->forceFill([
            'mfa_secret' => Crypt::encryptString($plainSecret),
            'mfa_recovery_codes' => Crypt::encryptString(json_encode($recoveryCodes, JSON_THROW_ON_ERROR)),
            'mfa_enabled_at' => now(),
        ])->save();
    }

    public function decryptSecret(AdminUser $admin): ?string
    {
        if (! $admin->mfa_secret) {
            return null;
        }

        return Crypt::decryptString($admin->mfa_secret);
    }

    /**
     * Attempt consuming one single-use recovery code from encrypted JSON store.
     */
    public function consumeRecoveryCode(AdminUser $admin, string $inputCode): bool
    {
        if (! $admin->mfa_recovery_codes) {
            return false;
        }

        $normalizedInput = strtoupper(trim($inputCode));
        $decoded = json_decode(Crypt::decryptString($admin->mfa_recovery_codes), true, 512, JSON_THROW_ON_ERROR);
        if (! is_array($decoded)) {
            return false;
        }

        $remaining = [];
        $matched = false;

        foreach ($decoded as $storedCode) {
            if (! $matched && is_string($storedCode) && hash_equals(strtoupper($storedCode), $normalizedInput)) {
                $matched = true;

                continue;
            }
            $remaining[] = $storedCode;
        }

        if (! $matched) {
            return false;
        }

        $admin->forceFill([
            'mfa_recovery_codes' => Crypt::encryptString(json_encode(array_values($remaining), JSON_THROW_ON_ERROR)),
        ])->save();

        return true;
    }

    private function hotp(string $binarySecret, int $counter): string
    {
        $binaryCounter = pack('N*', 0, $counter);
        $hash = hash_hmac('sha1', $binaryCounter, $binarySecret, true);
        $offset = ord($hash[19]) & 0x0F;

        $truncated = (
            ((ord($hash[$offset]) & 0x7F) << 24) |
            ((ord($hash[$offset + 1]) & 0xFF) << 16) |
            ((ord($hash[$offset + 2]) & 0xFF) << 8) |
            (ord($hash[$offset + 3]) & 0xFF)
        ) % (10 ** self::DIGITS);

        return str_pad((string) $truncated, self::DIGITS, '0', STR_PAD_LEFT);
    }

    private function decodeBase32(string $input): string
    {
        $cleaned = strtoupper(preg_replace('/[^A-Z2-7]/', '', $input) ?? '');
        $buffer = 0;
        $bitsLeft = 0;
        $output = '';

        $length = strlen($cleaned);
        for ($i = 0; $i < $length; $i++) {
            $pos = strpos(self::BASE32_ALPHABET, $cleaned[$i]);
            if ($pos === false) {
                continue;
            }
            $buffer = ($buffer << 5) | $pos;
            $bitsLeft += 5;
            if ($bitsLeft >= 8) {
                $bitsLeft -= 8;
                $output .= chr(($buffer >> $bitsLeft) & 0xFF);
            }
        }

        return $output;
    }
}
