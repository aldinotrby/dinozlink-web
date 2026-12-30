<?php

namespace App\Services;

use App\Models\EmailVerificationOtp;
use App\Models\User;
use App\Notifications\EmailOtpNotification;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Verifikasi email memakai kode OTP 6 digit yang dikirim ke email akun.
 *
 * Aturan: kode acak aman, hanya hash HMAC yang disimpan, berlaku
 * 10 menit, sekali pakai, maksimal 5 percobaan salah, dan kirim ulang
 * dibatasi cooldown 60 detik. Kode baru membatalkan kode lama.
 */
class EmailVerificationOtpService
{
    public const EXPIRES_MINUTES = 10;

    public const MAX_ATTEMPTS = 5;

    public const RESEND_COOLDOWN_SECONDS = 60;

    /**
     * Kirim OTP baru ke email user.
     *
     * @return array{sent: bool, retry_after_seconds: int, expires_in_minutes: int}
     */
    public function send(User $user, bool $bypassCooldown = false): array
    {
        $result = DB::transaction(function () use ($user, $bypassCooldown): array {
            // Kunci baris user agar dua permintaan kirim bersamaan tidak
            // sama-sama lolos cooldown dan membuat dua kode aktif.
            $locked = User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();

            $latest = EmailVerificationOtp::query()
                ->where('user_id', $locked->id)
                ->latest('id')
                ->first();

            if (! $bypassCooldown && $latest) {
                $elapsed = (int) $latest->created_at->diffInSeconds(now());
                if ($elapsed < self::RESEND_COOLDOWN_SECONDS) {
                    return [
                        'sent' => false,
                        'cooldown' => true,
                        'retry_after_seconds' => self::RESEND_COOLDOWN_SECONDS - $elapsed,
                        'otp' => null,
                        'code' => null,
                    ];
                }
            }

            $code = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);

            // Kode lama yang belum dipakai tidak berlaku lagi.
            EmailVerificationOtp::query()
                ->where('user_id', $locked->id)
                ->whereNull('consumed_at')
                ->update(['consumed_at' => now()]);

            $otp = EmailVerificationOtp::query()->create([
                'user_id' => $locked->id,
                'email' => strtolower($locked->email),
                'code_hash' => $this->hash($locked, $code),
                'attempts' => 0,
                'expires_at' => now()->addMinutes(self::EXPIRES_MINUTES),
            ]);

            return [
                'sent' => false,
                'cooldown' => false,
                'retry_after_seconds' => self::RESEND_COOLDOWN_SECONDS,
                'otp' => $otp,
                'code' => $code,
            ];
        });

        if ($result['cooldown']) {
            return [
                'sent' => false,
                'retry_after_seconds' => $result['retry_after_seconds'],
                'expires_in_minutes' => self::EXPIRES_MINUTES,
            ];
        }

        try {
            $user->notify(new EmailOtpNotification($result['code'], self::EXPIRES_MINUTES));
        } catch (Throwable $exception) {
            // Pengiriman gagal: hapus OTP agar user dapat langsung mencoba
            // lagi tanpa menunggu cooldown untuk kode yang tidak pernah sampai.
            $result['otp']->delete();
            Log::warning('Email OTP could not be sent.', [
                'user_id' => $user->id,
                'error' => $exception->getMessage(),
            ]);

            return [
                'sent' => false,
                'retry_after_seconds' => 0,
                'expires_in_minutes' => self::EXPIRES_MINUTES,
            ];
        }

        return [
            'sent' => true,
            'retry_after_seconds' => self::RESEND_COOLDOWN_SECONDS,
            'expires_in_minutes' => self::EXPIRES_MINUTES,
        ];
    }

    /**
     * Periksa kode OTP dan tandai email terverifikasi bila benar.
     *
     * @throws ValidationException
     */
    public function verify(User $user, string $code): void
    {
        $code = preg_replace('/\D/', '', $code) ?? '';

        // Error dikembalikan sebagai string, bukan dilempar di dalam
        // transaksi: melempar ValidationException di dalam transaksi
        // akan me-rollback kenaikan attempts sehingga batas percobaan
        // tidak pernah tercapai.
        $error = DB::transaction(function () use ($user, $code): ?string {
            $locked = User::query()->whereKey($user->id)->lockForUpdate()->firstOrFail();

            if ($locked->hasVerifiedEmail()) {
                return null;
            }

            $otp = EmailVerificationOtp::query()
                ->where('user_id', $locked->id)
                ->where('email', strtolower($locked->email))
                ->whereNull('consumed_at')
                ->latest('id')
                ->lockForUpdate()
                ->first();

            if (! $otp) {
                return 'Belum ada kode OTP aktif. Klik Kirim kode terlebih dahulu.';
            }

            if ($otp->expires_at->isPast()) {
                $otp->forceFill(['consumed_at' => now()])->save();

                return 'Kode OTP sudah kedaluwarsa. Klik Kirim ulang untuk mendapatkan kode baru.';
            }

            if ($otp->attempts >= self::MAX_ATTEMPTS) {
                $otp->forceFill(['consumed_at' => now()])->save();

                return 'Percobaan kode OTP sudah habis. Klik Kirim ulang untuk mendapatkan kode baru.';
            }

            if (! hash_equals($otp->code_hash, $this->hash($locked, $code))) {
                $otp->increment('attempts');
                $remaining = self::MAX_ATTEMPTS - $otp->attempts;
                if ($remaining <= 0) {
                    $otp->forceFill(['consumed_at' => now()])->save();

                    return 'Kode OTP salah dan percobaan sudah habis. Klik Kirim ulang untuk mendapatkan kode baru.';
                }

                return "Kode OTP salah. Sisa percobaan: {$remaining} kali.";
            }

            $otp->forceFill(['consumed_at' => now()])->save();
            $locked->markEmailAsVerified();

            return null;
        });

        if ($error !== null) {
            throw ValidationException::withMessages(['code' => $error]);
        }

        $user->refresh();
    }

    /** Batalkan semua OTP aktif, mis. setelah email diganti atau diverifikasi manual. */
    public function invalidateAll(User $user): void
    {
        EmailVerificationOtp::query()
            ->where('user_id', $user->id)
            ->whereNull('consumed_at')
            ->update(['consumed_at' => now()]);
    }

    private function hash(User $user, string $code): string
    {
        $key = (string) config('app.key');

        return hash_hmac('sha256', $user->id.'|'.strtolower($user->email).'|'.$code, $key);
    }
}
