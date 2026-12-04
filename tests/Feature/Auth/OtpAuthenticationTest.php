<?php

namespace Tests\Feature\Auth;

use App\Models\LoginOtp;
use App\Models\User;
use App\Notifications\LoginOtpNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class OtpAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Cache::flush();
    }

    public function test_known_and_unknown_email_receive_an_identical_response(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'known@example.com']);

        $known = $this->postJson('/api/otp-request', ['email' => $user->email]);
        $unknown = $this->postJson('/api/otp-request', ['email' => 'ghost@example.com']);

        $known->assertOk();
        $unknown->assertOk();
        $this->assertSame($known->status(), $unknown->status());
        $this->assertSame($known->json(), $unknown->json());
        Notification::assertSentTimes(LoginOtpNotification::class, 1);
    }

    public function test_code_is_hashed_and_expires_in_five_minutes(): void
    {
        $user = User::factory()->create();
        $code = $this->requestLoginCode($user);

        $otp = LoginOtp::query()->where('user_id', $user->id)->firstOrFail();

        $this->assertNotSame($code, $otp->otp_hash);
        $this->assertTrue(Hash::check($code, $otp->otp_hash));
        $this->assertSame(0, $otp->attempts);
        $this->assertNull($otp->used_at);
        $this->assertTrue(
            $otp->expires_at->between(
                $otp->sent_at->copy()->addMinutes(5)->subSeconds(5),
                $otp->sent_at->copy()->addMinutes(5)->addSeconds(5)
            )
        );
    }

    public function test_a_second_request_within_sixty_seconds_is_refused(): void
    {
        Notification::fake();
        $user = User::factory()->create();

        $this->postJson('/api/otp-request', ['email' => $user->email])->assertOk();
        $second = $this->postJson('/api/otp-request', ['email' => $user->email]);

        $second->assertStatus(429)
            ->assertJsonPath('success', false)
            ->assertJsonPath('code', 'OTP_COOLDOWN');

        $this->assertNotNull($second->headers->get('Retry-After'));
    }

    public function test_unknown_email_cooldown_response_matches_known_email_cooldown(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'known@example.com']);

        $this->postJson('/api/otp-request', ['email' => $user->email])->assertOk();
        $knownSecond = $this->postJson('/api/otp-request', ['email' => $user->email]);

        $this->postJson('/api/otp-request', ['email' => 'ghost@example.com'])->assertOk();
        $unknownSecond = $this->postJson('/api/otp-request', ['email' => 'ghost@example.com']);

        $knownSecond->assertStatus(429);
        $unknownSecond->assertStatus(429);
        $this->assertSame($knownSecond->json(), $unknownSecond->json());
    }

    public function test_a_valid_code_returns_a_sanctum_token_and_cannot_be_replayed(): void
    {
        $user = User::factory()->create();
        $code = $this->requestLoginCode($user);

        $response = $this->postJson('/api/otp-verify', [
            'email' => $user->email,
            'code' => $code,
        ]);

        $response->assertOk()
            ->assertJsonPath('success', true)
            ->assertJsonPath('data.token_type', 'Bearer')
            ->assertJsonPath('data.user.id', $user->id)
            ->assertJsonStructure(['data' => ['token', 'user' => ['id', 'name', 'email', 'role']]]);

        $token = $response->json('data.token');
        $this->assertNotEmpty($token);
        $this->assertDatabaseCount('personal_access_tokens', 1);

        $this->withToken($token)->getJson('/api/me')->assertOk();

        $this->postJson('/api/otp-verify', [
            'email' => $user->email,
            'code' => $code,
        ])->assertStatus(422)->assertJsonPath('code', 'INVALID_OTP');

        $this->assertNotNull(
            LoginOtp::query()->where('user_id', $user->id)->firstOrFail()->used_at
        );
    }

    public function test_three_wrong_guesses_lock_the_code_even_for_a_correct_guess(): void
    {
        $user = User::factory()->create();
        $code = $this->requestLoginCode($user);

        foreach (range(1, 3) as $attempt) {
            $this->postJson('/api/otp-verify', [
                'email' => $user->email,
                'code' => '000000',
            ])->assertStatus(422)->assertJsonPath('code', 'INVALID_OTP');
        }

        $otp = LoginOtp::query()->where('user_id', $user->id)->firstOrFail();
        $this->assertSame(3, $otp->attempts);

        $this->postJson('/api/otp-verify', [
            'email' => $user->email,
            'code' => $code,
        ])->assertStatus(422)->assertJsonPath('code', 'INVALID_OTP');
    }

    public function test_expired_code_is_rejected(): void
    {
        $user = User::factory()->create();
        $code = $this->requestLoginCode($user);

        LoginOtp::query()->where('user_id', $user->id)->update([
            'expires_at' => now()->subMinute(),
        ]);

        $this->postJson('/api/otp-verify', [
            'email' => $user->email,
            'code' => $code,
        ])->assertStatus(422)->assertJsonPath('code', 'INVALID_OTP');
    }

    public function test_wrong_code_and_unknown_email_are_indistinguishable(): void
    {
        $user = User::factory()->create(['email' => 'known@example.com']);
        $this->requestLoginCode($user);

        $wrong = $this->postJson('/api/otp-verify', [
            'email' => $user->email,
            'code' => '000000',
        ]);
        $unknown = $this->postJson('/api/otp-verify', [
            'email' => 'ghost@example.com',
            'code' => '000000',
        ]);

        $wrong->assertStatus(422);
        $unknown->assertStatus(422);
        $this->assertSame($wrong->status(), $unknown->status());
        $this->assertSame($wrong->json(), $unknown->json());
    }

    public function test_logout_revokes_the_current_token_and_second_call_is_401(): void
    {
        $user = User::factory()->create();
        $token = $user->createToken('test')->plainTextToken;

        $this->withToken($token)->postJson('/api/logout')->assertOk();
        $this->assertDatabaseCount('personal_access_tokens', 0);

        // The auth guard caches its user inside a single test process; a real
        // server starts a fresh guard for every request.
        $this->app['auth']->forgetGuards();

        $this->withToken($token)->postJson('/api/logout')
            ->assertStatus(401)
            ->assertJsonPath('success', false)
            ->assertJsonPath('code', 'UNAUTHENTICATED');
    }

    public function test_unauthenticated_request_returns_a_401_envelope(): void
    {
        $this->getJson('/api/dashboard')
            ->assertStatus(401)
            ->assertJsonPath('success', false)
            ->assertJsonPath('code', 'UNAUTHENTICATED');
    }

    public function test_otp_verify_route_is_throttled(): void
    {
        foreach (range(1, 5) as $attempt) {
            $this->postJson('/api/otp-verify', [
                'email' => 'ghost@example.com',
                'code' => '123456',
            ])->assertStatus(422);
        }

        $this->postJson('/api/otp-verify', [
            'email' => 'ghost@example.com',
            'code' => '123456',
        ])->assertStatus(429)->assertJsonPath('code', 'TOO_MANY_REQUESTS');
    }

    private function requestLoginCode(User $user): string
    {
        Notification::fake();

        $this->postJson('/api/otp-request', ['email' => $user->email])->assertOk();

        $code = null;
        Notification::assertSentTo(
            $user,
            LoginOtpNotification::class,
            function (LoginOtpNotification $notification) use (&$code) {
                $code = $notification->code;

                return true;
            }
        );

        $this->assertNotNull($code);

        return $code;
    }
}
