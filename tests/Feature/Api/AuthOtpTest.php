<?php

namespace Tests\Feature\Api;

use App\Models\OtpVerification;
use App\Models\User;
use App\Notifications\LoginOtpNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AuthOtpTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
        Notification::fake();
    }

    public function test_known_and_unknown_emails_receive_identical_otp_request_responses(): void
    {
        $user = User::factory()->create(['email' => 'known@example.test']);

        $known = $this->postJson('/api/otp-request', ['email' => $user->email]);
        Cache::flush();
        $unknown = $this->postJson('/api/otp-request', ['email' => 'missing@example.test']);

        $known->assertOk()->assertJsonPath('success', true);
        $unknown->assertOk()->assertJsonPath('success', true);
        $this->assertSame($known->json(), $unknown->json());
        Notification::assertSentTo($user, LoginOtpNotification::class);
        $this->assertDatabaseCount('otp_verifications', 1);
    }

    public function test_otp_is_hashed_expires_in_five_minutes_and_cannot_be_reused(): void
    {
        $user = User::factory()->create(['email' => 'reader@example.test']);
        $code = $this->requestCodeFor($user);

        $otp = OtpVerification::query()->where('email', $user->email)->firstOrFail();
        $this->assertNotSame($code, $otp->otp_hash);
        $this->assertTrue(Hash::check($code, $otp->otp_hash));
        $this->assertTrue($otp->expires_at->between(now()->addMinutes(4), now()->addMinutes(6)));

        $this->postJson('/api/otp-verify', ['email' => $user->email, 'code' => $code])
            ->assertOk()
            ->assertJsonPath('data.token_type', 'Bearer');

        $this->postJson('/api/otp-verify', ['email' => $user->email, 'code' => $code])
            ->assertUnprocessable()
            ->assertJsonPath('success', false);
    }

    public function test_wrong_code_and_unknown_email_have_identical_verification_responses(): void
    {
        $user = User::factory()->create(['email' => 'verify@example.test']);
        $this->requestCodeFor($user);

        $wrongCode = $this->postJson('/api/otp-verify', ['email' => $user->email, 'code' => '000000']);
        $unknown = $this->postJson('/api/otp-verify', ['email' => 'nobody@example.test', 'code' => '000000']);

        $wrongCode->assertUnprocessable();
        $unknown->assertUnprocessable();
        $this->assertSame($wrongCode->json(), $unknown->json());
    }

    public function test_attempts_are_incremented_and_three_failures_lock_the_code(): void
    {
        $user = User::factory()->create(['email' => 'locked@example.test']);
        $this->requestCodeFor($user);

        foreach (range(1, 3) as $attempt) {
            $this->postJson('/api/otp-verify', ['email' => $user->email, 'code' => '000000'])
                ->assertUnprocessable();
        }

        $otp = OtpVerification::query()->where('email', $user->email)->firstOrFail();
        $this->assertSame(3, $otp->attempts);

        $this->postJson('/api/otp-verify', ['email' => $user->email, 'code' => '000000'])
            ->assertUnprocessable();
        $this->assertSame(3, $otp->fresh()->attempts);
    }

    public function test_second_request_inside_sixty_seconds_is_throttled(): void
    {
        $user = User::factory()->create(['email' => 'cooldown@example.test']);

        $this->postJson('/api/otp-request', ['email' => $user->email])->assertOk();
        $this->postJson('/api/otp-request', ['email' => $user->email])
            ->assertStatus(429)
            ->assertJsonPath('success', false);
    }

    public function test_logout_revokes_only_the_current_token(): void
    {
        $user = User::factory()->create(['email' => 'logout@example.test']);
        $code = $this->requestCodeFor($user);

        $token = $this->postJson('/api/otp-verify', ['email' => $user->email, 'code' => $code])
            ->json('data.token');

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/profile')
            ->assertOk();

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->postJson('/api/logout')
            ->assertOk();

        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->app['auth']->forgetGuards();

        $this->withHeader('Authorization', 'Bearer '.$token)
            ->getJson('/api/profile')
            ->assertUnauthorized();
    }

    private function requestCodeFor(User $user): string
    {
        $code = null;

        Notification::fake();
        $this->postJson('/api/otp-request', ['email' => $user->email])->assertOk();

        Notification::assertSentTo($user, LoginOtpNotification::class, function (LoginOtpNotification $notification) use (&$code) {
            $code = $notification->code;

            return true;
        });

        $this->assertNotNull($code);

        return $code;
    }
}
