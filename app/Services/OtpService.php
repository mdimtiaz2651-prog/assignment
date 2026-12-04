<?php

namespace App\Services;

use App\Exceptions\InvalidOtpException;
use App\Exceptions\OtpCooldownException;
use App\Models\LoginOtp;
use App\Models\PasswordOtp;
use App\Models\User;
use App\Notifications\LoginOtpNotification;
use App\Notifications\PasswordResetOtpNotification;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class OtpService
{
    public const CODE_TTL_MINUTES = 5;

    public const COOLDOWN_SECONDS = 60;

    public const MAX_ATTEMPTS = 3;

    public const RESET_TOKEN_TTL_MINUTES = 10;

    /**
     * Issue a login code. Unknown addresses deliberately receive no mail and
     * no different response: the controller answers identically either way.
     */
    public function requestLoginCode(string $email): void
    {
        $email = $this->normaliseEmail($email);
        $cooldownKey = 'otp:login:request:'.hash('sha256', $email);

        if (Cache::has($cooldownKey)) {
            throw new OtpCooldownException();
        }

        $user = User::query()->where('email', $email)->first();

        if ($user !== null) {
            $existing = $user->loginOtp;

            if ($existing !== null
                && $existing->sent_at !== null
                && $existing->sent_at->gt(now()->subSeconds(self::COOLDOWN_SECONDS))) {
                Cache::put($cooldownKey, true, self::COOLDOWN_SECONDS);

                throw new OtpCooldownException();
            }

            $code = $this->generateCode();
            $sentAt = now();

            $user->loginOtp()->updateOrCreate([], [
                'otp_hash' => Hash::make($code),
                'attempts' => 0,
                'expires_at' => $sentAt->copy()->addMinutes(self::CODE_TTL_MINUTES),
                'sent_at' => $sentAt,
                'used_at' => null,
            ]);

            $user->notify(new LoginOtpNotification($code));
        }

        Cache::put($cooldownKey, true, self::COOLDOWN_SECONDS);
    }

    /**
     * @return array{user: User, token: string}
     */
    public function verifyLoginCode(string $email, string $code): array
    {
        $email = $this->normaliseEmail($email);
        $user = User::query()->where('email', $email)->first();
        $otp = $user?->loginOtp;

        if ($user === null || $otp === null) {
            throw new InvalidOtpException();
        }

        $this->assertUsable($otp);

        if (! Hash::check($code, $otp->otp_hash)) {
            $otp->increment('attempts');

            throw new InvalidOtpException();
        }

        $otp->forceFill(['used_at' => now()])->save();

        return [
            'user' => $user->fresh(),
            'token' => $user->createToken('api-token')->plainTextToken,
        ];
    }

    public function requestPasswordResetCode(string $email): void
    {
        $email = $this->normaliseEmail($email);
        $cooldownKey = 'otp:password:request:'.hash('sha256', $email);

        if (Cache::has($cooldownKey)) {
            throw new OtpCooldownException();
        }

        $user = User::query()->where('email', $email)->first();

        if ($user !== null) {
            $existing = PasswordOtp::query()->where('email', $email)->latest('id')->first();

            if ($existing !== null
                && $existing->created_at !== null
                && $existing->created_at->gt(now()->subSeconds(self::COOLDOWN_SECONDS))) {
                Cache::put($cooldownKey, true, self::COOLDOWN_SECONDS);

                throw new OtpCooldownException();
            }

            PasswordOtp::query()->where('email', $email)->delete();

            $code = $this->generateCode();

            PasswordOtp::query()->create([
                'email' => $email,
                'otp_hash' => Hash::make($code),
                'reset_token_hash' => null,
                'attempts' => 0,
                'expires_at' => now()->addMinutes(self::CODE_TTL_MINUTES),
                'verified_at' => null,
            ]);

            $user->notify(new PasswordResetOtpNotification($code));
        }

        Cache::put($cooldownKey, true, self::COOLDOWN_SECONDS);
    }

    /**
     * Verify a reset code and return the one-time reset token in plain text.
     * Only its hash is stored.
     */
    public function verifyPasswordResetCode(string $email, string $code): string
    {
        $email = $this->normaliseEmail($email);
        $record = PasswordOtp::query()->where('email', $email)->latest('id')->first();

        if ($record === null || $record->isVerified()) {
            throw new InvalidOtpException();
        }

        if ($record->isExpired() || $record->isLocked()) {
            throw new InvalidOtpException();
        }

        if (! Hash::check($code, $record->otp_hash)) {
            $record->increment('attempts');

            throw new InvalidOtpException();
        }

        $resetToken = Str::random(64);

        $record->forceFill([
            'verified_at' => now(),
            'reset_token_hash' => Hash::make($resetToken),
            'expires_at' => now()->addMinutes(self::RESET_TOKEN_TTL_MINUTES),
        ])->save();

        return $resetToken;
    }

    public function resetPassword(string $email, string $resetToken, string $password): void
    {
        $email = $this->normaliseEmail($email);
        $record = PasswordOtp::query()
            ->where('email', $email)
            ->whereNotNull('verified_at')
            ->latest('id')
            ->first();

        if ($record === null
            || $record->isExpired()
            || $record->reset_token_hash === null
            || ! Hash::check($resetToken, $record->reset_token_hash)) {
            throw new InvalidOtpException('Invalid or expired password reset token.');
        }

        $user = User::query()->where('email', $email)->first();

        if ($user === null) {
            throw new InvalidOtpException('Invalid or expired password reset token.');
        }

        $user->forceFill(['password' => $password])->save();
        $user->tokens()->delete();
        $record->delete();
    }

    private function assertUsable(LoginOtp $otp): void
    {
        if ($otp->isUsed() || $otp->isExpired() || $otp->isLocked()) {
            throw new InvalidOtpException();
        }
    }

    private function generateCode(): string
    {
        return (string) random_int(100000, 999999);
    }

    private function normaliseEmail(string $email): string
    {
        return Str::lower(trim($email));
    }
}
