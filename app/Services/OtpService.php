<?php

namespace App\Services;

use App\Exceptions\OtpCooldownException;
use App\Models\OtpVerification;
use App\Models\User;
use App\Notifications\LoginOtpNotification;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class OtpService
{
    private const TTL_MINUTES = 5;

    private const COOLDOWN_SECONDS = 60;

    private const MAX_ATTEMPTS = 3;

    public function request(string $email): void
    {
        $email = strtolower($email);
        $existing = OtpVerification::query()->where('email', $email)->first();

        if ($existing && $existing->sent_at->gt(now()->subSeconds(self::COOLDOWN_SECONDS))) {
            throw new OtpCooldownException;
        }

        if (! Cache::add('otp-cooldown:'.sha1($email), true, self::COOLDOWN_SECONDS)) {
            throw new OtpCooldownException;
        }

        $user = User::query()->where('email', $email)->first();

        if (! $user) {
            return;
        }

        $code = (string) random_int(100000, 999999);

        OtpVerification::query()->updateOrCreate(
            ['email' => $email],
            [
                'user_id' => $user->id,
                'otp_hash' => Hash::make($code),
                'attempts' => 0,
                'expires_at' => now()->addMinutes(self::TTL_MINUTES),
                'sent_at' => now(),
                'used_at' => null,
            ]
        );

        $user->notify(new LoginOtpNotification($code));
    }

    public function verify(string $email, string $code): User
    {
        $email = strtolower($email);
        $user = User::query()->where('email', $email)->first();
        $otp = OtpVerification::query()->where('email', $email)->first();

        if (! $user || ! $otp || $otp->used_at !== null || $otp->expires_at->isPast() || $otp->attempts >= self::MAX_ATTEMPTS) {
            throw $this->invalidCode();
        }

        if (! Hash::check($code, $otp->otp_hash)) {
            $otp->increment('attempts');

            throw $this->invalidCode();
        }

        $otp->forceFill(['used_at' => now()])->save();

        return $user;
    }

    private function invalidCode(): ValidationException
    {
        return ValidationException::withMessages([
            'code' => 'The code is invalid or has expired.',
        ]);
    }
}
