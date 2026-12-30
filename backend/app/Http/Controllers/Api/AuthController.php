<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\EmailVerificationOtpService;
use App\Services\Presenter;
use App\Services\SecurityAuditLogger;
use App\Services\TotpService;
use App\Services\TurnstileService;
use App\Services\VisitorIdentityService;
use App\Services\WalletService;
use Illuminate\Auth\Events\PasswordReset;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password as PasswordRule;
use Illuminate\Validation\ValidationException;
use Throwable;

class AuthController extends Controller
{
    public function __construct(
        private readonly WalletService $wallets,
        private readonly TurnstileService $turnstile,
        private readonly TotpService $totp,
        private readonly SecurityAuditLogger $audit,
        private readonly VisitorIdentityService $identity,
        private readonly EmailVerificationOtpService $emailOtp,
    ) {}

    public function securityConfig(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => [
                'require_email_verification' => (bool) config('dinozlink.security.require_email_verification'),
                'require_admin_two_factor' => (bool) config('dinozlink.security.require_admin_two_factor'),
                'turnstile_enabled' => $this->turnstile->enabled(),
                'turnstile_site_key' => $this->turnstile->enabled() ? $this->turnstile->siteKey() : null,
                'google_enabled' => filled(config('dinozlink.google.client_id')),
                'google_client_id' => config('dinozlink.google.client_id') ?: null,
            ],
        ]);
    }

    public function register(Request $request): JsonResponse
    {
        $this->turnstile->validate($request, 'register');
        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'email' => ['required', 'email', 'max:255', 'unique:users,email'],
            'city' => ['required', 'string', 'min:2', 'max:100'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)->mixedCase()->numbers()->symbols()],
        ]);

        $user = User::query()->create([
            'name' => $data['name'],
            'email' => strtolower($data['email']),
            'city' => trim($data['city']),
            'password' => $data['password'],
            'role' => 'user',
            'status' => 'active',
        ]);
        $this->wallets->ensureWallet($user);
        $otp = $this->emailOtp->send($user);
        $verificationSent = $otp['sent'];
        $this->audit->log($request, 'auth.registered', $user, [
            'email_verification_sent' => $verificationSent,
        ]);

        Auth::guard('web')->login($user);
        $request->session()->regenerate();

        $response = response()->json([
            'success' => true,
            'data' => [
                'user' => Presenter::user($user),
                'email_verification_sent' => $verificationSent,
                'email_verification_required' => (bool) config('dinozlink.security.require_email_verification'),
                'otp_retry_after_seconds' => $otp['retry_after_seconds'],
                'otp_expires_in_minutes' => $otp['expires_in_minutes'],
            ],
            'message' => $verificationSent
                ? 'Akun berhasil dibuat. Kode OTP verifikasi telah dikirim ke email Anda.'
                : 'Akun berhasil dibuat. Kode OTP belum dapat dikirim; coba kirim ulang dari Pengaturan.',
        ], 201);

        return $this->withDeviceCookie($request, $user, $response);
    }

    public function login(Request $request): JsonResponse
    {
        $this->turnstile->validate($request, 'login');
        $data = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required', 'string'],
            'remember' => ['sometimes', 'boolean'],
        ]);

        $user = User::query()->where('email', strtolower($data['email']))->first();
        if (! $user || ! Hash::check($data['password'], $user->password)) {
            throw ValidationException::withMessages([
                'email' => 'Email atau kata sandi tidak cocok.',
            ]);
        }
        if (! $user->isActive()) {
            throw ValidationException::withMessages([
                'email' => 'Akun Anda sedang ditangguhkan.',
            ]);
        }

        if ($user->isAdmin() && $user->hasConfirmedTwoFactor()) {
            $request->session()->regenerate();
            $request->session()->put([
                'two_factor_user_id' => $user->id,
                'two_factor_remember' => $request->boolean('remember'),
                'two_factor_expires_at' => now()->addMinutes(
                    max(1, (int) config('dinozlink.security.two_factor_challenge_expire_minutes', 5))
                )->timestamp,
            ]);

            return response()->json([
                'success' => true,
                'data' => [
                    'two_factor_required' => true,
                    'user' => null,
                ],
                'message' => 'Masukkan kode autentikator atau recovery code.',
            ], 202);
        }

        return $this->completeLogin($request, $user, $request->boolean('remember'));
    }


    /**
     * Login / daftar langsung dengan akun Google.
     *
     * Frontend memakai Google Identity Services dan mengirim ID token
     * (credential) ke sini. Token diverifikasi ke endpoint tokeninfo
     * Google dan audience-nya wajib sama dengan GOOGLE_CLIENT_ID kita,
     * jadi token untuk aplikasi lain ditolak. Akun baru dibuat otomatis
     * (email dianggap terverifikasi oleh Google); akun lama dengan email
     * yang sama dihubungkan ke google_id-nya.
     */
    public function googleLogin(Request $request): JsonResponse
    {
        $clientId = (string) config('dinozlink.google.client_id');
        if ($clientId === '') {
            throw ValidationException::withMessages([
                'id_token' => 'Login Google belum diaktifkan. Hubungi admin DinozLink.',
            ]);
        }

        $data = $request->validate([
            'id_token' => ['required', 'string', 'max:4096'],
            'city' => ['nullable', 'string', 'min:2', 'max:100'],
        ]);

        try {
            $response = Http::timeout(10)->acceptJson()->get('https://oauth2.googleapis.com/tokeninfo', [
                'id_token' => $data['id_token'],
            ]);
        } catch (Throwable) {
            throw ValidationException::withMessages([
                'id_token' => 'Verifikasi Google gagal dihubungi. Coba lagi sebentar.',
            ]);
        }

        $claims = $response->successful() ? (array) $response->json() : [];
        $emailVerified = filter_var($claims['email_verified'] ?? false, FILTER_VALIDATE_BOOLEAN);
        $valid = $response->successful()
            && ($claims['aud'] ?? null) === $clientId
            && in_array($claims['iss'] ?? null, ['accounts.google.com', 'https://accounts.google.com'], true)
            && filled($claims['sub'] ?? null)
            && filled($claims['email'] ?? null)
            && $emailVerified
            && (int) ($claims['exp'] ?? 0) > now()->timestamp;

        if (! $valid) {
            throw ValidationException::withMessages([
                'id_token' => 'Token Google tidak valid atau sudah kedaluwarsa. Coba login lagi.',
            ]);
        }

        $email = strtolower((string) $claims['email']);
        $user = User::query()->where('google_id', (string) $claims['sub'])->first()
            ?? User::query()->where('email', $email)->first();

        if (! $user) {
            $user = User::query()->create([
                'name' => (string) ($claims['name'] ?? Str::before($email, '@')),
                'email' => $email,
                'city' => filled($data['city'] ?? null) ? trim((string) $data['city']) : null,
                'google_id' => (string) $claims['sub'],
                // Akun Google tidak punya kata sandi lokal; isi acak agar
                // tidak ada kata sandi yang bisa ditebak. Pengguna dapat
                // membuat kata sandi lewat lupa kata sandi bila mau.
                'password' => Str::random(64),
                'role' => 'user',
                'status' => 'active',
            ]);
            $user->forceFill(['email_verified_at' => now()])->save();
            $this->emailOtp->invalidateAll($user);
            $this->wallets->ensureWallet($user);
            $this->audit->log($request, 'auth.registered_google', $user);
        } else {
            $updates = [];
            if (! $user->google_id) {
                $updates['google_id'] = (string) $claims['sub'];
            }
            if (! $user->city && filled($data['city'] ?? null)) {
                $updates['city'] = trim((string) $data['city']);
            }
            if (! $user->hasVerifiedEmail()) {
                $updates['email_verified_at'] = now();
            }
            if ($updates !== []) {
                $user->forceFill($updates)->save();
                if (isset($updates['email_verified_at'])) {
                    $this->emailOtp->invalidateAll($user);
                }
            }
        }

        if (! $user->isActive()) {
            throw ValidationException::withMessages([
                'id_token' => 'Akun Anda sedang ditangguhkan.',
            ]);
        }

        if ($user->isAdmin() && $user->hasConfirmedTwoFactor()) {
            $request->session()->regenerate();
            $request->session()->put([
                'two_factor_user_id' => $user->id,
                'two_factor_remember' => false,
                'two_factor_expires_at' => now()->addMinutes(
                    max(1, (int) config('dinozlink.security.two_factor_challenge_expire_minutes', 5))
                )->timestamp,
            ]);

            return response()->json([
                'success' => true,
                'data' => [
                    'two_factor_required' => true,
                    'user' => null,
                ],
                'message' => 'Masukkan kode autentikator atau recovery code.',
            ], 202);
        }

        $this->audit->log($request, 'auth.login_google', $user);

        return $this->completeLogin($request, $user, false);
    }

    public function twoFactorChallenge(Request $request): JsonResponse
    {
        $data = $request->validate([
            'code' => ['nullable', 'string', 'max:32'],
            'recovery_code' => ['nullable', 'string', 'max:64'],
        ]);

        $userId = $request->session()->get('two_factor_user_id');
        $expiresAt = (int) $request->session()->get('two_factor_expires_at', 0);
        if (! $userId || $expiresAt < now()->timestamp) {
            $this->clearTwoFactorChallenge($request);
            throw ValidationException::withMessages([
                'code' => 'Sesi verifikasi 2FA sudah kedaluwarsa. Login kembali.',
            ]);
        }

        $user = User::query()->find($userId);
        if (! $user || ! $user->isActive() || ! $user->hasConfirmedTwoFactor()) {
            $this->clearTwoFactorChallenge($request);
            throw ValidationException::withMessages([
                'code' => 'Verifikasi 2FA tidak dapat dilanjutkan. Login kembali.',
            ]);
        }

        $valid = false;
        $usedRecovery = false;
        if (filled($data['code'] ?? null)) {
            $valid = $this->totp->verify((string) $user->two_factor_secret, (string) $data['code']);
        } elseif (filled($data['recovery_code'] ?? null)) {
            $valid = $this->consumeRecoveryCode($user, (string) $data['recovery_code']);
            $usedRecovery = $valid;
        }

        if (! $valid) {
            throw ValidationException::withMessages([
                'code' => 'Kode autentikator atau recovery code tidak valid.',
            ]);
        }

        $remember = (bool) $request->session()->get('two_factor_remember', false);
        $this->clearTwoFactorChallenge($request);
        $this->audit->log($request, 'auth.two_factor_challenge_passed', $user, [
            'used_recovery_code' => $usedRecovery,
        ]);

        return $this->completeLogin($request, $user, $remember);
    }

    public function forgotPassword(Request $request): JsonResponse
    {
        $this->turnstile->validate($request, 'forgot_password');
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
        ]);

        try {
            Password::sendResetLink(['email' => strtolower($data['email'])]);
        } catch (Throwable $exception) {
            // Keep the response generic to avoid account enumeration. The
            // operator can diagnose SMTP failures from the application log.
            Log::warning('Password reset email could not be sent.', [
                'error' => $exception->getMessage(),
            ]);
        }

        return response()->json([
            'success' => true,
            'data' => null,
            'message' => 'Bila email terdaftar, tautan reset kata sandi telah dikirim.',
        ]);
    }

    public function resetPassword(Request $request): JsonResponse
    {
        $data = $request->validate([
            'token' => ['required', 'string'],
            'email' => ['required', 'email', 'max:255'],
            'password' => ['required', 'confirmed', PasswordRule::min(8)->mixedCase()->numbers()->symbols()],
            'password_confirmation' => ['required', 'string'],
        ]);

        $status = Password::reset(
            [
                'email' => strtolower($data['email']),
                'password' => $data['password'],
                'password_confirmation' => $data['password_confirmation'],
                'token' => $data['token'],
            ],
            function (User $user, string $password) use ($request): void {
                $user->forceFill([
                    'password' => $password,
                    'remember_token' => Str::random(60),
                ])->save();
                DB::table('sessions')->where('user_id', $user->id)->delete();
                event(new PasswordReset($user));
                $this->audit->log($request, 'auth.password_reset', $user);
            }
        );

        if ($status !== Password::PASSWORD_RESET) {
            throw ValidationException::withMessages([
                'email' => 'Tautan reset tidak valid atau sudah kedaluwarsa.',
            ]);
        }

        return response()->json([
            'success' => true,
            'data' => null,
            'message' => 'Kata sandi berhasil direset. Silakan login kembali.',
        ]);
    }

    public function verifyEmail(Request $request, int $id, string $hash): RedirectResponse
    {
        $user = User::query()->find($id);
        $frontendUrl = rtrim((string) config('dinozlink.frontend_url'), '/');

        if (! $user || ! hash_equals(sha1($user->getEmailForVerification()), $hash)) {
            return redirect()->away($frontendUrl.'/verify-email?status=invalid');
        }

        if (! $user->hasVerifiedEmail()) {
            $user->markEmailAsVerified();
            $this->emailOtp->invalidateAll($user);
            $this->audit->log($request, 'auth.email_verified', $user, ['method' => 'signed_link']);
        }

        return redirect()->away($frontendUrl.'/verify-email?status=success');
    }

    public function resendVerification(Request $request): JsonResponse
    {
        $user = $request->user();
        if ($user->hasVerifiedEmail()) {
            return response()->json([
                'success' => true,
                'data' => ['user' => Presenter::user($user)],
                'message' => 'Email Anda sudah terverifikasi.',
            ]);
        }

        $otp = $this->emailOtp->send($user);
        if (! $otp['sent'] && $otp['retry_after_seconds'] > 0) {
            return response()->json([
                'success' => false,
                'code' => 'otp_cooldown',
                'data' => [
                    'user' => Presenter::user($user),
                    'otp_retry_after_seconds' => $otp['retry_after_seconds'],
                ],
                'message' => "Tunggu {$otp['retry_after_seconds']} detik sebelum meminta kode OTP baru.",
            ], 429);
        }
        if (! $otp['sent']) {
            throw ValidationException::withMessages([
                'email' => 'Kode OTP belum dapat dikirim. Periksa konfigurasi email/SMTP server.',
            ]);
        }

        $this->audit->log($request, 'auth.email_otp_sent', $user);

        return response()->json([
            'success' => true,
            'data' => [
                'user' => Presenter::user($user),
                'otp_retry_after_seconds' => $otp['retry_after_seconds'],
                'otp_expires_in_minutes' => $otp['expires_in_minutes'],
            ],
            'message' => 'Kode OTP verifikasi telah dikirim ke email Anda. Kode berlaku 10 menit.',
        ]);
    }

    public function verifyEmailOtp(Request $request): JsonResponse
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'regex:/^\d{6}$/'],
        ], [
            'code.regex' => 'Kode OTP harus 6 digit angka.',
        ]);

        $user = $request->user();
        if ($user->hasVerifiedEmail()) {
            return response()->json([
                'success' => true,
                'data' => ['user' => Presenter::user($user)],
                'message' => 'Email Anda sudah terverifikasi.',
            ]);
        }

        $this->emailOtp->verify($user, $data['code']);
        $this->audit->log($request, 'auth.email_verified', $user, ['method' => 'otp']);

        return response()->json([
            'success' => true,
            'data' => ['user' => Presenter::user($user->fresh())],
            'message' => 'Email berhasil diverifikasi. Anda sekarang dapat mengajukan withdrawal.',
        ]);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => ['user' => Presenter::user($request->user())],
        ]);
    }

    public function updateProfile(Request $request): JsonResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'min:2', 'max:100'],
            'email' => ['sometimes', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'city' => ['sometimes', 'nullable', 'string', 'min:2', 'max:100'],
            'timezone' => ['sometimes', 'string', 'max:64'],
            'locale' => ['sometimes', 'in:id,en'],
            'current_password' => ['required_with:password', 'string'],
            'password' => ['sometimes', 'confirmed', PasswordRule::min(8)->mixedCase()->numbers()->symbols()],
        ]);

        $newEmail = isset($data['email']) ? strtolower(trim($data['email'])) : null;
        $emailChanged = $newEmail !== null && $newEmail !== strtolower($user->email);

        // Ganti email dan ganti kata sandi sama-sama wajib membuktikan
        // kata sandi saat ini, agar sesi yang dicuri tidak dapat
        // mengalihkan akun ke email penyerang.
        if (isset($data['password']) || $emailChanged) {
            if (! Hash::check($data['current_password'] ?? '', $user->password)) {
                throw ValidationException::withMessages([
                    'current_password' => $emailChanged && ! isset($data['password'])
                        ? 'Masukkan kata sandi saat ini yang benar untuk mengganti email.'
                        : 'Kata sandi saat ini tidak cocok.',
                ]);
            }
        }
        if (isset($data['password'])) {
            $user->password = $data['password'];
            $user->remember_token = Str::random(60);
        }
        foreach (['name', 'city', 'timezone', 'locale'] as $field) {
            if (array_key_exists($field, $data)) {
                $user->{$field} = $data[$field];
            }
        }
        if ($emailChanged) {
            $user->email = $newEmail;
            // Alamat baru belum terbukti milik user: status verifikasi
            // direset dan tautan Google lama dilepas, lalu OTP baru
            // dikirim ke alamat baru. Withdrawal terkunci sampai OTP
            // alamat baru terverifikasi.
            $user->email_verified_at = null;
            $user->google_id = null;
        }
        $user->save();

        $otpSent = null;
        if ($emailChanged) {
            $this->emailOtp->invalidateAll($user);
            $otpSent = $this->emailOtp->send($user, bypassCooldown: true)['sent'];
            $this->audit->log($request, 'auth.email_changed', $user, [
                'email_otp_sent' => $otpSent,
            ]);
        }

        if (isset($data['password'])) {
            DB::table('sessions')
                ->where('user_id', $user->id)
                ->where('id', '!=', $request->session()->getId())
                ->delete();
            $this->audit->log($request, 'auth.password_changed', $user);
        }

        return response()->json([
            'success' => true,
            'data' => [
                'user' => Presenter::user($user->fresh()),
                'email_verification_sent' => $otpSent,
            ],
            'message' => $emailChanged
                ? ($otpSent
                    ? 'Email diganti. Kode OTP verifikasi telah dikirim ke alamat baru; verifikasi email untuk membuka withdrawal.'
                    : 'Email diganti, tetapi kode OTP belum dapat dikirim. Coba kirim ulang dari Keamanan akun.')
                : 'Profil diperbarui.',
        ]);
    }

    public function enrollTwoFactor(Request $request): JsonResponse
    {
        $user = $this->requireAdmin($request);
        $this->validateCurrentPassword($request, $user);

        if ($user->hasConfirmedTwoFactor()) {
            throw ValidationException::withMessages([
                'code' => '2FA sudah aktif. Nonaktifkan terlebih dahulu bila ingin mengganti autentikator.',
            ]);
        }

        $secret = $this->totp->generateSecret();
        $user->forceFill([
            'two_factor_secret' => $secret,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();
        $this->audit->log($request, 'auth.two_factor_enrollment_started', $user);

        return response()->json([
            'success' => true,
            'data' => [
                'secret' => $secret,
                'otpauth_url' => $this->totp->provisioningUri($secret, $user->email),
            ],
            'message' => 'Pindai QR atau masukkan secret ke aplikasi autentikator, lalu konfirmasi kodenya.',
        ]);
    }

    public function confirmTwoFactor(Request $request): JsonResponse
    {
        $user = $this->requireAdmin($request);
        $data = $request->validate([
            'code' => ['required', 'string', 'max:32'],
        ]);

        if (! filled($user->two_factor_secret) || $user->hasConfirmedTwoFactor()) {
            throw ValidationException::withMessages([
                'code' => 'Mulai pendaftaran 2FA terlebih dahulu.',
            ]);
        }
        if (! $this->totp->verify((string) $user->two_factor_secret, $data['code'])) {
            throw ValidationException::withMessages([
                'code' => 'Kode autentikator tidak valid.',
            ]);
        }

        $recoveryCodes = $this->totp->generateRecoveryCodes();
        $user->forceFill([
            'two_factor_recovery_codes' => array_map(
                fn (string $code): string => Hash::make($this->normalizeRecoveryCode($code)),
                $recoveryCodes
            ),
            'two_factor_confirmed_at' => now(),
        ])->save();
        $this->audit->log($request, 'auth.two_factor_enabled', $user);

        return response()->json([
            'success' => true,
            'data' => [
                'user' => Presenter::user($user->fresh()),
                'recovery_codes' => $recoveryCodes,
            ],
            'message' => '2FA aktif. Simpan recovery code di tempat aman; kode hanya ditampilkan sekali.',
        ]);
    }

    public function regenerateRecoveryCodes(Request $request): JsonResponse
    {
        $user = $this->requireAdmin($request);
        $this->validateCurrentPassword($request, $user);
        $data = $request->validate([
            'code' => ['required', 'string', 'max:32'],
        ]);

        if (! $user->hasConfirmedTwoFactor() || ! $this->totp->verify((string) $user->two_factor_secret, $data['code'])) {
            throw ValidationException::withMessages([
                'code' => 'Kode autentikator tidak valid.',
            ]);
        }

        $recoveryCodes = $this->totp->generateRecoveryCodes();
        $user->forceFill([
            'two_factor_recovery_codes' => array_map(
                fn (string $code): string => Hash::make($this->normalizeRecoveryCode($code)),
                $recoveryCodes
            ),
        ])->save();
        $this->audit->log($request, 'auth.two_factor_recovery_codes_regenerated', $user);

        return response()->json([
            'success' => true,
            'data' => ['recovery_codes' => $recoveryCodes],
            'message' => 'Recovery code baru dibuat. Kode lama tidak berlaku lagi.',
        ]);
    }

    public function disableTwoFactor(Request $request): JsonResponse
    {
        $user = $this->requireAdmin($request);
        $this->validateCurrentPassword($request, $user);
        $data = $request->validate([
            'code' => ['nullable', 'string', 'max:32'],
            'recovery_code' => ['nullable', 'string', 'max:64'],
        ]);

        if (! $user->hasConfirmedTwoFactor()) {
            throw ValidationException::withMessages([
                'code' => '2FA belum aktif.',
            ]);
        }

        $valid = filled($data['code'] ?? null)
            ? $this->totp->verify((string) $user->two_factor_secret, (string) $data['code'])
            : (filled($data['recovery_code'] ?? null) && $this->recoveryCodeMatches($user, (string) $data['recovery_code']));

        if (! $valid) {
            throw ValidationException::withMessages([
                'code' => 'Kode autentikator atau recovery code tidak valid.',
            ]);
        }

        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ])->save();
        $this->audit->log($request, 'auth.two_factor_disabled', $user);

        return response()->json([
            'success' => true,
            'data' => ['user' => Presenter::user($user->fresh())],
            'message' => '2FA berhasil dinonaktifkan.',
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        Auth::guard('web')->logout();
        Auth::forgetGuards();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return response()->json([
            'success' => true,
            'data' => null,
            'message' => 'Berhasil keluar.',
        ]);
    }

    private function completeLogin(Request $request, User $user, bool $remember): JsonResponse
    {
        Auth::guard('web')->login($user, $remember);
        $request->session()->regenerate();
        $this->wallets->ensureWallet($user);

        $response = response()->json([
            'success' => true,
            'data' => ['user' => Presenter::user($user)],
            'message' => 'Berhasil masuk.',
        ]);

        return $this->withDeviceCookie($request, $user, $response);
    }

    /**
     * Tanam cookie perangkat bila belum ada dan catat hash perangkat
     * terakhir pemilik akun login. Dipakai anti-fraud untuk menolak
     * self-click dari perangkat pemilik walau ia sudah logout.
     */
    private function withDeviceCookie(Request $request, User $user, JsonResponse $response): JsonResponse
    {
        $cookie = $this->identity->deviceCookie($request);
        $deviceHash = $cookie
            ? $this->identity->hash('device|'.$cookie->getValue())
            : $this->identity->deviceHash($request);

        if ($deviceHash && $user->last_login_device_hash !== $deviceHash) {
            $user->forceFill(['last_login_device_hash' => $deviceHash])->save();
        }
        if ($cookie) {
            $response->headers->setCookie($cookie);
        }

        return $response;
    }

    private function requireAdmin(Request $request): User
    {
        $user = $request->user()?->fresh();
        if (! $user || ! $user->isAdmin() || ! $user->isActive()) {
            abort(403, '2FA hanya tersedia untuk akun admin aktif.');
        }

        return $user;
    }

    private function validateCurrentPassword(Request $request, User $user): void
    {
        $data = $request->validate([
            'current_password' => ['required', 'string'],
        ]);
        if (! Hash::check($data['current_password'], $user->password)) {
            throw ValidationException::withMessages([
                'current_password' => 'Kata sandi saat ini tidak cocok.',
            ]);
        }
    }

    private function recoveryCodeMatches(User $user, string $code): bool
    {
        foreach ((array) $user->two_factor_recovery_codes as $hash) {
            if (is_string($hash) && Hash::check($this->normalizeRecoveryCode($code), $hash)) {
                return true;
            }
        }

        return false;
    }

    private function consumeRecoveryCode(User $user, string $code): bool
    {
        $hashes = array_values((array) $user->two_factor_recovery_codes);
        foreach ($hashes as $index => $hash) {
            if (is_string($hash) && Hash::check($this->normalizeRecoveryCode($code), $hash)) {
                unset($hashes[$index]);
                $user->forceFill([
                    'two_factor_recovery_codes' => array_values($hashes),
                ])->save();

                return true;
            }
        }

        return false;
    }

    private function normalizeRecoveryCode(string $code): string
    {
        return strtoupper(preg_replace('/[^A-Za-z0-9]/', '', $code) ?? '');
    }

    private function clearTwoFactorChallenge(Request $request): void
    {
        $request->session()->forget([
            'two_factor_user_id',
            'two_factor_remember',
            'two_factor_expires_at',
        ]);
    }
}
