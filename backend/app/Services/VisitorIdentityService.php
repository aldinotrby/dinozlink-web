<?php

namespace App\Services;

use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Cookie;

/**
 * Identitas pengunjung berlapis untuk anti-fraud klik.
 *
 * Satu sinyal saja mudah diakali: IP diganti VPN, cookie dihapus,
 * User-Agent diganti. Karena itu deduplikasi memakai gabungan IP,
 * subnet, cookie perangkat, dan fingerprint browser — cocok salah
 * satu saja sudah dianggap pengunjung yang sama. Semua disimpan
 * sebagai hash HMAC dengan kunci server, tidak ada IP mentah.
 */
class VisitorIdentityService
{
    public const COOKIE_NAME = 'dinozlink_visitor';

    /**
     * @return array{visitor_hash: string, ip_hash: string, ip_prefix_hash: string, device_hash: ?string, fingerprint_hash: ?string}
     */
    public function identity(Request $request, ?string $fingerprint = null): array
    {
        $ip = (string) $request->ip();

        return [
            // Hash lama (IP + User-Agent + bulan) dipertahankan agar
            // event lama tetap ikut terdeteksi sebagai duplikat.
            'visitor_hash' => $this->hash('visitor|'.$ip.'|'.(string) $request->userAgent().'|'.now()->format('Y-m')),
            'ip_hash' => $this->hash('ip|'.$ip),
            'ip_prefix_hash' => $this->hash('prefix|'.$this->ipPrefix($ip)),
            'device_hash' => $this->deviceHash($request),
            'fingerprint_hash' => filled($fingerprint)
                ? $this->hash('fingerprint|'.trim((string) $fingerprint))
                : null,
        ];
    }

    public function deviceHash(Request $request): ?string
    {
        $value = $request->cookie(self::COOKIE_NAME);

        return is_string($value) && strlen($value) >= 32
            ? $this->hash('device|'.$value)
            : null;
    }

    /**
     * Cookie perangkat acak 1 tahun. Nilainya tidak berisi data pribadi;
     * yang disimpan server hanya hash-nya. Cookie ini dikecualikan dari
     * enkripsi cookie Laravel agar tetap terbaca lintas subdomain
     * landing/shortlink.
     */
    public function deviceCookie(Request $request): ?Cookie
    {
        if ($this->deviceHash($request) !== null) {
            return null;
        }

        return cookie(
            self::COOKIE_NAME,
            Str::random(48),
            60 * 24 * 365,
            '/',
            null,
            $request->isSecure(),
            true,
            false,
            'lax',
        );
    }

    public function hash(string $material): string
    {
        return hash_hmac('sha256', $material, (string) config('dinozlink.visitor_hash_key'));
    }

    /**
     * Subnet pengunjung: IPv4 /24, IPv6 /64. Rotasi alamat IPv6 dalam
     * satu jaringan rumah (satu /64) menghasilkan prefix yang sama.
     */
    private function ipPrefix(string $ip): string
    {
        $packed = @inet_pton($ip);
        if ($packed === false) {
            return $ip;
        }

        if (strlen($packed) === 4) {
            return inet_ntop(substr($packed, 0, 3)."\0").'/24';
        }

        return inet_ntop(substr($packed, 0, 8).str_repeat("\0", 8)).'/64';
    }
}
