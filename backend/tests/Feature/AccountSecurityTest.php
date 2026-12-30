<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\ResetPasswordNotification;
use App\Notifications\VerifyEmailNotification;
use App\Services\TotpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class AccountSecurityTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'app.url' => 'http://dinozlink.test',
            'dinozlink.frontend_url' => 'http://localhost:5173',
            'dinozlink.shortlink_base_url' => 'http://go.dinozlink.test',
            'dinozlink.visitor_hash_key' => 'testing-visitor-hash-key',
            'dinozlink.security.require_email_verification' => false,
            'dinozlink.security.require_admin_two_factor' => false,
            'services.turnstile.enabled' => true,
            'services.turnstile.site_key' => null,
            'services.turnstile.secret_key' => null,
            'sanctum.stateful' => ['localhost:5173'],
        ]);
        $this->withHeaders(['Referer' => 'http://localhost:5173/login']);
    }

    public function test_registration_sends_verification_and_signed_link_verifies_email(): void
    {
        Notification::fake();

        $this->postJson('/api/auth/register', [
            'name' => 'Publisher Aman',
            'email' => 'aman@example.com',
            'city' => 'Malang',
            'password' => 'Password#123',
            'password_confirmation' => 'Password#123',
        ])->assertCreated()
            ->assertJsonPath('data.email_verification_sent', true)
            ->assertJsonPath('data.user.email_verified', false);

        $user = User::query()->where('email', 'aman@example.com')->firstOrFail();
        Notification::assertSentTo($user, VerifyEmailNotification::class);

        $url = URL::temporarySignedRoute('verification.verify', now()->addHour(), [
            'id' => $user->id,
            'hash' => sha1($user->email),
        ]);
        $this->get($url)->assertRedirect('http://localhost:5173/verify-email?status=success');
        $this->assertNotNull($user->fresh()->email_verified_at);
    }

    public function test_unverified_user_is_only_blocked_when_enforcement_is_enabled(): void
    {
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)->getJson('/api/dashboard')->assertOk();

        config(['dinozlink.security.require_email_verification' => true]);
        $this->actingAs($user)->getJson('/api/dashboard')
            ->assertForbidden()
            ->assertJsonPath('code', 'email_verification_required');
        $this->actingAs($user)->getJson('/api/auth/me')->assertOk();
    }

    public function test_forgot_and_reset_password_flow_is_generic_and_changes_password(): void
    {
        Notification::fake();
        $user = User::factory()->create([
            'email' => 'reset@example.com',
            'password' => 'password123',
        ]);

        $this->postJson('/api/auth/forgot-password', ['email' => 'tidakada@example.com'])
            ->assertOk()
            ->assertJsonPath('message', 'Bila email terdaftar, tautan reset kata sandi telah dikirim.');
        Notification::assertNothingSent();

        $this->postJson('/api/auth/forgot-password', ['email' => 'reset@example.com'])->assertOk();
        Notification::assertSentTo($user, ResetPasswordNotification::class);

        $token = Password::broker()->createToken($user);
        $this->postJson('/api/auth/reset-password', [
            'token' => $token,
            'email' => 'reset@example.com',
            'password' => 'PasswordBaru#456',
            'password_confirmation' => 'PasswordBaru#456',
        ])->assertOk();

        $this->postJson('/api/auth/login', [
            'email' => 'reset@example.com',
            'password' => 'password123',
        ])->assertUnprocessable();
        $this->postJson('/api/auth/login', [
            'email' => 'reset@example.com',
            'password' => 'PasswordBaru#456',
        ])->assertOk();
    }

    public function test_admin_two_factor_enrollment_login_challenge_and_recovery_code(): void
    {
        $admin = User::factory()->admin()->create([
            'email' => 'admin2fa@example.com',
            'password' => 'password123',
        ]);

        $enrollment = $this->actingAs($admin)->postJson('/api/auth/two-factor/enroll', [
            'current_password' => 'password123',
        ])->assertOk();
        $secret = $enrollment->json('data.secret');
        $this->assertIsString($secret);
        $this->assertStringStartsWith('otpauth://totp/', $enrollment->json('data.otpauth_url'));

        $totp = app(TotpService::class);
        $code = $totp->codeForCounter($secret, intdiv(time(), 30));
        $confirm = $this->actingAs($admin)->postJson('/api/auth/two-factor/confirm', [
            'code' => $code,
        ])->assertOk()->assertJsonPath('data.user.two_factor_enabled', true);
        $recoveryCodes = $confirm->json('data.recovery_codes');
        $this->assertCount(8, $recoveryCodes);
        $this->assertDatabaseHas('audit_logs', [
            'actor_id' => $admin->id,
            'action' => 'auth.two_factor_enabled',
        ]);

        $this->postJson('/api/auth/logout')->assertOk();
        $this->postJson('/api/auth/login', [
            'email' => 'admin2fa@example.com',
            'password' => 'password123',
        ])->assertAccepted()->assertJsonPath('data.two_factor_required', true);
        $this->getJson('/api/auth/me')->assertUnauthorized();

        $this->postJson('/api/auth/two-factor-challenge', ['code' => '000000'])
            ->assertUnprocessable();
        $this->postJson('/api/auth/two-factor-challenge', [
            'recovery_code' => $recoveryCodes[0],
        ])->assertOk()->assertJsonPath('data.user.email', 'admin2fa@example.com');
        $this->assertCount(7, $admin->fresh()->two_factor_recovery_codes);
    }

    public function test_non_admin_cannot_enroll_two_factor(): void
    {
        $user = User::factory()->create(['password' => 'password123']);

        $this->actingAs($user)->postJson('/api/auth/two-factor/enroll', [
            'current_password' => 'password123',
        ])->assertForbidden();
    }

    public function test_admin_panel_can_require_two_factor_without_blocking_enrollment(): void
    {
        $admin = User::factory()->admin()->create(['password' => 'password123']);
        config(['dinozlink.security.require_admin_two_factor' => true]);

        $this->actingAs($admin)->getJson('/api/admin/overview')
            ->assertForbidden()
            ->assertJsonPath('code', 'admin_two_factor_required');
        $this->actingAs($admin)->postJson('/api/auth/two-factor/enroll', [
            'current_password' => 'password123',
        ])->assertOk();
    }

    public function test_turnstile_is_enforced_only_when_secret_is_configured(): void
    {
        User::factory()->create([
            'email' => 'turnstile@example.com',
            'password' => 'password123',
        ]);

        $this->postJson('/api/auth/login', [
            'email' => 'turnstile@example.com',
            'password' => 'password123',
        ])->assertOk();
        $this->postJson('/api/auth/logout')->assertOk();

        config([
            'services.turnstile.site_key' => 'site-key-test',
            'services.turnstile.secret_key' => 'secret-key-test',
        ]);
        $this->getJson('/api/auth/security-config')
            ->assertOk()
            ->assertJsonPath('data.turnstile_enabled', true)
            ->assertJsonPath('data.turnstile_site_key', 'site-key-test');

        $this->postJson('/api/auth/login', [
            'email' => 'turnstile@example.com',
            'password' => 'password123',
        ])->assertUnprocessable()->assertJsonValidationErrors('turnstile_token');

        Http::fake([
            'challenges.cloudflare.com/*' => Http::response([
                'success' => true,
                'action' => 'login',
            ]),
        ]);
        $this->postJson('/api/auth/login', [
            'email' => 'turnstile@example.com',
            'password' => 'password123',
            'turnstile_token' => 'valid-token',
        ])->assertOk();
    }

    public function test_registration_requires_strong_password_and_city(): void
    {
        // Tanpa huruf kapital dan simbol -> ditolak.
        $this->postJson('/api/auth/register', [
            'name' => 'Publisher Lemah',
            'email' => 'lemah@example.com',
            'city' => 'Kediri',
            'password' => 'password123',
            'password_confirmation' => 'password123',
        ])->assertUnprocessable()->assertJsonValidationErrors('password');

        // Tanpa domisili/kota -> ditolak.
        $this->postJson('/api/auth/register', [
            'name' => 'Publisher Tanpa Kota',
            'email' => 'tanpakota@example.com',
            'password' => 'Password#123',
            'password_confirmation' => 'Password#123',
        ])->assertUnprocessable()->assertJsonValidationErrors('city');
    }

    public function test_google_login_creates_member_with_city_and_links_existing_account(): void
    {
        config(['dinozlink.google.client_id' => 'dinozlink-test.apps.googleusercontent.com']);
        Http::fake([
            'oauth2.googleapis.com/tokeninfo*' => Http::response([
                'aud' => 'dinozlink-test.apps.googleusercontent.com',
                'iss' => 'https://accounts.google.com',
                'sub' => 'google-sub-123',
                'email' => 'googleuser@example.com',
                'email_verified' => 'true',
                'name' => 'Google User',
                'exp' => (string) (now()->timestamp + 3600),
            ]),
        ]);

        $this->postJson('/api/auth/google', [
            'id_token' => 'token-valid',
            'city' => 'Blitar',
        ])->assertOk()
            ->assertJsonPath('data.user.email', 'googleuser@example.com')
            ->assertJsonPath('data.user.city', 'Blitar')
            ->assertJsonPath('data.user.auth_provider', 'google')
            ->assertJsonPath('data.user.email_verified', true);

        $user = User::query()->where('email', 'googleuser@example.com')->firstOrFail();
        $this->assertSame('google-sub-123', $user->google_id);
        $this->assertDatabaseHas('wallets', ['user_id' => $user->id]);

        // Login Google kedua memakai akun yang sama, bukan membuat baru.
        $this->postJson('/api/auth/logout')->assertOk();
        $this->postJson('/api/auth/google', ['id_token' => 'token-valid'])
            ->assertOk()->assertJsonPath('data.user.id', $user->public_id);
        $this->assertSame(1, User::query()->where('email', 'googleuser@example.com')->count());
    }

    public function test_google_login_rejects_token_for_other_audience(): void
    {
        config(['dinozlink.google.client_id' => 'dinozlink-test.apps.googleusercontent.com']);
        Http::fake([
            'oauth2.googleapis.com/tokeninfo*' => Http::response([
                'aud' => 'aplikasi-lain.apps.googleusercontent.com',
                'iss' => 'https://accounts.google.com',
                'sub' => 'google-sub-999',
                'email' => 'penyusup@example.com',
                'email_verified' => 'true',
                'exp' => (string) (now()->timestamp + 3600),
            ]),
        ]);

        $this->postJson('/api/auth/google', ['id_token' => 'token-aplikasi-lain'])
            ->assertUnprocessable()->assertJsonValidationErrors('id_token');
        $this->assertDatabaseMissing('users', ['email' => 'penyusup@example.com']);
    }
}
