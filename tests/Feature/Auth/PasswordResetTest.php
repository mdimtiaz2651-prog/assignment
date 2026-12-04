<?php

namespace Tests\Feature\Auth;

use App\Models\PasswordOtp;
use App\Models\User;
use App\Notifications\PasswordResetOtpNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
    }

    public function test_password_otp_request_is_indistinguishable_for_unknown_email(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'known@example.com']);

        $known = $this->postJson('/api/password/otp-request', ['email' => $user->email]);
        $unknown = $this->postJson('/api/password/otp-request', ['email' => 'ghost@example.com']);

        $known->assertOk();
        $unknown->assertOk();
        $this->assertSame($known->json(), $unknown->json());
        Notification::assertSentTimes(PasswordResetOtpNotification::class, 1);
    }

    public function test_password_otp_row_starts_unverified_and_stores_only_hashes(): void
    {
        $user = User::factory()->create();
        $code = $this->requestResetCode($user);

        $record = PasswordOtp::query()->where('email', $user->email)->firstOrFail();

        $this->assertNull($record->verified_at);
        $this->assertNull($record->reset_token_hash);
        $this->assertNotSame($code, $record->otp_hash);
        $this->assertTrue(Hash::check($code, $record->otp_hash));
    }

    public function test_full_password_reset_flow_revokes_all_tokens(): void
    {
        $user = User::factory()->create();
        $user->createToken('old-session-one');
        $user->createToken('old-session-two');
        $this->assertDatabaseCount('personal_access_tokens', 2);

        $code = $this->requestResetCode($user);

        $verify = $this->postJson('/api/password/otp-verify', [
            'email' => $user->email,
            'code' => $code,
        ])->assertOk()->assertJsonStructure(['data' => ['reset_token', 'expires_in_minutes']]);

        $resetToken = $verify->json('data.reset_token');
        $record = PasswordOtp::query()->where('email', $user->email)->firstOrFail();

        $this->assertNotNull($record->verified_at);
        $this->assertNotSame($resetToken, $record->reset_token_hash);
        $this->assertTrue(Hash::check($resetToken, $record->reset_token_hash));

        $this->postJson('/api/password/reset', [
            'email' => $user->email,
            'token' => $resetToken,
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ])->assertOk()->assertJsonPath('success', true);

        $this->assertTrue(Hash::check('new-password-123', $user->fresh()->password));
        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->assertDatabaseCount('password_otps', 0);
    }

    public function test_an_invalid_reset_token_is_rejected(): void
    {
        $user = User::factory()->create();
        $code = $this->requestResetCode($user);

        $this->postJson('/api/password/otp-verify', [
            'email' => $user->email,
            'code' => $code,
        ])->assertOk();

        $this->postJson('/api/password/reset', [
            'email' => $user->email,
            'token' => 'not-the-token',
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ])->assertStatus(422)->assertJsonPath('code', 'INVALID_RESET_TOKEN');
    }

    public function test_an_expired_reset_token_is_rejected(): void
    {
        $user = User::factory()->create();
        $code = $this->requestResetCode($user);

        $resetToken = $this->postJson('/api/password/otp-verify', [
            'email' => $user->email,
            'code' => $code,
        ])->assertOk()->json('data.reset_token');

        PasswordOtp::query()->where('email', $user->email)->update([
            'expires_at' => now()->subMinute(),
        ]);

        $this->postJson('/api/password/reset', [
            'email' => $user->email,
            'token' => $resetToken,
            'password' => 'new-password-123',
            'password_confirmation' => 'new-password-123',
        ])->assertStatus(422)->assertJsonPath('code', 'INVALID_RESET_TOKEN');
    }

    public function test_wrong_password_code_is_rejected_and_increments_attempts(): void
    {
        $user = User::factory()->create();
        $this->requestResetCode($user);

        $this->postJson('/api/password/otp-verify', [
            'email' => $user->email,
            'code' => '000000',
        ])->assertStatus(422)->assertJsonPath('code', 'INVALID_OTP');

        $this->assertSame(
            1,
            PasswordOtp::query()->where('email', $user->email)->firstOrFail()->attempts
        );
    }

    private function requestResetCode(User $user): string
    {
        Notification::fake();

        $this->postJson('/api/password/otp-request', ['email' => $user->email])->assertOk();

        $code = null;
        Notification::assertSentTo(
            $user,
            PasswordResetOtpNotification::class,
            function (PasswordResetOtpNotification $notification) use (&$code) {
                $code = $notification->code;

                return true;
            }
        );

        $this->assertNotNull($code);

        return $code;
    }
}
