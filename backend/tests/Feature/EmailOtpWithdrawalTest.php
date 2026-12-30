<?php

namespace Tests\Feature;

use App\Models\EmailVerificationOtp;
use App\Models\Setting;
use App\Models\User;
use App\Models\Wallet;
use App\Models\Withdrawal;
use App\Notifications\EmailOtpNotification;
use App\Services\WalletService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Notification;
use ReflectionProperty;
use Tests\TestCase;

class EmailOtpWithdrawalTest extends TestCase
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
            'sanctum.stateful' => ['localhost:5173'],
        ]);
        $this->withHeaders(['Referer' => 'http://localhost:5173/login']);
        $this->setSetting('minimum_withdrawal_idr', '20000');
        $this->setSetting('withdrawal_fee_idr', '0');
    }

    public function test_register_sends_otp_and_correct_code_verifies_email_once(): void
    {
        Notification::fake();

        $this->postJson('/api/auth/register', [
            'name' => 'Publisher OTP',
            'email' => 'otp@example.com',
            'city' => 'Malang',
            'password' => 'Password#123',
            'password_confirmation' => 'Password#123',
        ])->assertCreated()
            ->assertJsonPath('data.email_verification_sent', true)
            ->assertJsonPath('data.user.email_verified', false);

        $user = User::query()->where('email', 'otp@example.com')->firstOrFail();
        $code = $this->sentOtpCode($user);
        $this->assertMatchesRegularExpression('/^\d{6}$/', $code);
        // Database hanya menyimpan hash, bukan kode plaintext.
        $otp = EmailVerificationOtp::query()->where('user_id', $user->id)->firstOrFail();
        $this->assertNotSame($code, $otp->code_hash);
        $this->assertSame(64, strlen($otp->code_hash));

        $this->postJson('/api/auth/email/verify-otp', ['code' => $code])
            ->assertOk()
            ->assertJsonPath('data.user.email_verified', true);
        $this->assertNotNull($user->fresh()->email_verified_at);
        $this->assertNotNull($otp->fresh()->consumed_at);
    }

    public function test_wrong_expired_and_exhausted_otp_are_rejected(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create(['email' => 'salah@example.com']);

        $this->actingAs($user)->postJson('/api/auth/email/verification-notification')
            ->assertOk()
            ->assertJsonPath('data.otp_retry_after_seconds', 60);
        $code = $this->sentOtpCode($user);
        $wrong = $code === '000000' ? '111111' : '000000';

        // Cooldown kirim ulang 60 detik.
        $this->actingAs($user)->postJson('/api/auth/email/verification-notification')
            ->assertStatus(429)
            ->assertJsonPath('code', 'otp_cooldown');

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->actingAs($user)->postJson('/api/auth/email/verify-otp', ['code' => $wrong])
                ->assertUnprocessable()
                ->assertJsonValidationErrors('code');
        }
        // Percobaan habis: kode yang benar pun tidak berlaku lagi.
        $this->actingAs($user)->postJson('/api/auth/email/verify-otp', ['code' => $code])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('code');
        $this->assertNull($user->fresh()->email_verified_at);

        // Kode kedaluwarsa ditolak.
        $expiredUser = User::factory()->unverified()->create(['email' => 'kedaluwarsa@example.com']);
        $this->actingAs($expiredUser)->postJson('/api/auth/email/verification-notification')->assertOk();
        $expiredCode = $this->sentOtpCode($expiredUser);
        EmailVerificationOtp::query()->where('user_id', $expiredUser->id)
            ->update(['expires_at' => now()->subMinute()]);
        $this->actingAs($expiredUser)->postJson('/api/auth/email/verify-otp', ['code' => $expiredCode])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('code');
        $this->assertNull($expiredUser->fresh()->email_verified_at);
    }

    public function test_unverified_member_cannot_withdraw_and_balance_is_not_reserved(): void
    {
        $user = User::factory()->unverified()->create();
        $this->fundWallet($user, '50000.000000');

        $this->actingAs($user)->postJson('/api/withdrawals', $this->withdrawalPayload())
            ->assertForbidden()
            ->assertJsonPath('code', 'email_verification_required')
            ->assertJsonPath('message', 'Verifikasi email dulu sebelum withdrawal. Buka Pengaturan → Keamanan akun, kirim kode OTP ke email Anda, lalu masukkan kodenya.');

        $this->assertSame(0, Withdrawal::query()->count());
        $this->assertDatabaseHas('wallets', [
            'user_id' => $user->id,
            'available_balance' => '50000.000000',
            'reserved_balance' => '0.000000',
        ]);
        $this->assertDatabaseCount('wallet_transactions', 0);
    }

    public function test_member_can_withdraw_after_otp_verification(): void
    {
        Notification::fake();
        $user = User::factory()->unverified()->create(['email' => 'cair@example.com']);
        $this->fundWallet($user, '50000.000000');

        $this->actingAs($user)->postJson('/api/auth/email/verification-notification')->assertOk();
        $this->actingAs($user)->postJson('/api/auth/email/verify-otp', [
            'code' => $this->sentOtpCode($user),
        ])->assertOk();

        $this->actingAs($user)->postJson('/api/withdrawals', $this->withdrawalPayload())
            ->assertCreated()
            ->assertJsonPath('data.status', 'pending');
        $this->assertDatabaseHas('wallets', [
            'user_id' => $user->id,
            'available_balance' => '30000.000000',
            'reserved_balance' => '20000.000000',
        ]);
    }

    public function test_google_and_admin_manual_verification_unlock_withdrawal(): void
    {
        // Verifikasi manual admin.
        $member = User::factory()->unverified()->create(['email' => 'manual@example.com']);
        $admin = User::factory()->admin()->create();
        $this->fundWallet($member, '50000.000000');

        $this->actingAs($admin)
            ->postJson('/api/admin/users/'.$member->public_id.'/verify-email')
            ->assertOk();
        $this->assertNotNull($member->fresh()->email_verified_at);
        $this->assertDatabaseHas('audit_logs', ['action' => 'user.email_verified_by_admin']);
        $this->actingAs($member)->postJson('/api/withdrawals', $this->withdrawalPayload())
            ->assertCreated();

        // Login Google dengan email terverifikasi Google.
        config(['dinozlink.google.client_id' => 'dinozlink-test.apps.googleusercontent.com']);
        Http::fake([
            'oauth2.googleapis.com/tokeninfo*' => Http::response([
                'aud' => 'dinozlink-test.apps.googleusercontent.com',
                'iss' => 'https://accounts.google.com',
                'sub' => 'google-sub-otp',
                'email' => 'google-otp@example.com',
                'email_verified' => 'true',
                'name' => 'Google OTP',
                'exp' => (string) (now()->timestamp + 3600),
            ]),
        ]);
        $this->postJson('/api/auth/google', ['id_token' => 'token-valid', 'city' => 'Blitar'])
            ->assertOk()
            ->assertJsonPath('data.user.email_verified', true);
        $googleUser = User::query()->where('email', 'google-otp@example.com')->firstOrFail();
        $this->fundWallet($googleUser, '50000.000000');
        $this->actingAs($googleUser)->postJson('/api/withdrawals', $this->withdrawalPayload('wd-google'))
            ->assertCreated();
    }

    public function test_changing_email_resets_verification_and_sends_new_otp(): void
    {
        Notification::fake();
        $user = User::factory()->create([
            'email' => 'lama@example.com',
            'password' => 'Password#123',
        ]);
        $this->fundWallet($user, '50000.000000');

        // Tanpa kata sandi saat ini yang benar, email tidak berubah.
        $this->actingAs($user)->patchJson('/api/auth/profile', [
            'email' => 'baru@example.com',
        ])->assertUnprocessable()->assertJsonValidationErrors('current_password');
        $this->assertSame('lama@example.com', $user->fresh()->email);

        $this->actingAs($user)->patchJson('/api/auth/profile', [
            'email' => 'baru@example.com',
            'current_password' => 'Password#123',
        ])->assertOk()
            ->assertJsonPath('data.user.email', 'baru@example.com')
            ->assertJsonPath('data.user.email_verified', false)
            ->assertJsonPath('data.email_verification_sent', true);

        $user->refresh();
        Notification::assertSentTo($user, EmailOtpNotification::class);
        // Withdrawal terkunci lagi sampai OTP alamat baru terverifikasi.
        $this->actingAs($user)->postJson('/api/withdrawals', $this->withdrawalPayload())
            ->assertForbidden()
            ->assertJsonPath('code', 'email_verification_required');

        $this->actingAs($user)->postJson('/api/auth/email/verify-otp', [
            'code' => $this->sentOtpCode($user),
        ])->assertOk()->assertJsonPath('data.user.email_verified', true);
        $this->actingAs($user)->postJson('/api/withdrawals', $this->withdrawalPayload())
            ->assertCreated();
    }

    private function sentOtpCode(User $user): string
    {
        $code = null;
        Notification::assertSentTo(
            $user,
            EmailOtpNotification::class,
            function (EmailOtpNotification $notification) use (&$code): bool {
                $property = new ReflectionProperty($notification, 'code');
                $code = $property->getValue($notification);

                return true;
            }
        );
        $this->assertIsString($code);

        return $code;
    }

    private function fundWallet(User $user, string $amount): void
    {
        $wallet = app(WalletService::class)->ensureWallet($user);
        Wallet::query()->whereKey($wallet->id)->update(['available_balance' => $amount]);
    }

    /** @return array<string, mixed> */
    private function withdrawalPayload(string $key = 'wd-otp-1'): array
    {
        return [
            'amount' => 20000,
            'method' => 'ewallet',
            'provider' => 'DANA',
            'account_name' => 'Publisher OTP',
            'account_number' => '081234567890',
            'idempotency_key' => $key,
        ];
    }

    private function setSetting(string $key, string $value): void
    {
        Setting::query()->updateOrCreate(['key' => $key], ['value' => $value]);
    }
}
