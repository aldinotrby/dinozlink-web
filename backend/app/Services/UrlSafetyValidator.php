<?php

namespace App\Services;

use Illuminate\Validation\ValidationException;

class UrlSafetyValidator
{
    public function validate(string $url, string $field = 'destination_url'): string
    {
        $url = trim($url);
        $parts = parse_url($url);

        if ($parts === false || ! isset($parts['scheme'], $parts['host'])) {
            throw ValidationException::withMessages([$field => 'URL tujuan tidak valid.']);
        }

        $scheme = strtolower((string) $parts['scheme']);
        if (! in_array($scheme, ['http', 'https'], true)) {
            throw ValidationException::withMessages([$field => 'URL tujuan hanya boleh memakai http atau https.']);
        }

        if (isset($parts['user']) || isset($parts['pass'])) {
            throw ValidationException::withMessages([$field => 'URL tujuan tidak boleh berisi username atau password.']);
        }

        $host = strtolower(trim((string) $parts['host'], "[] \t\n\r\0\x0B."));
        if ($host === '' || $host === 'localhost' || str_ends_with($host, '.localhost') || str_ends_with($host, '.local')) {
            throw ValidationException::withMessages([$field => 'Host lokal tidak boleh dijadikan URL tujuan.']);
        }

        if ($this->isOwnHost($host)) {
            throw ValidationException::withMessages([$field => 'URL tujuan tidak boleh mengarah kembali ke DinozLink.']);
        }

        foreach ((array) config('dinozlink.blocked_domains', []) as $blocked) {
            $blocked = strtolower(trim((string) $blocked, '.'));
            if ($blocked !== '' && ($host === $blocked || str_ends_with($host, '.'.$blocked))) {
                throw ValidationException::withMessages([$field => 'Domain tujuan diblokir oleh kebijakan DinozLink.']);
            }
        }

        if (filter_var($host, FILTER_VALIDATE_IP)) {
            if (! $this->isPublicIp($host)) {
                throw ValidationException::withMessages([$field => 'IP privat, loopback, metadata, atau reserved tidak boleh dijadikan URL tujuan.']);
            }

            return $url;
        }

        // Resolve when DNS is available. A temporary DNS failure is not treated
        // as proof of safety, but also does not block otherwise valid public
        // hostnames in local development. Redirect-time validation repeats it.
        foreach ($this->resolveHost($host) as $ip) {
            if (! $this->isPublicIp($ip)) {
                throw ValidationException::withMessages([$field => 'Domain tujuan mengarah ke jaringan privat atau reserved.']);
            }
        }

        return $url;
    }

    public function isReservedSlug(string $slug): bool
    {
        $slug = strtolower($slug);
        if (in_array($slug, array_map('strtolower', (array) config('dinozlink.reserved_slugs', [])), true)) {
            return true;
        }

        return \App\Models\ReservedSlug::query()->where('slug', $slug)->exists();
    }

    private function isOwnHost(string $host): bool
    {
        $urls = [
            config('app.url'),
            config('dinozlink.shortlink_base_url'),
            config('dinozlink.frontend_url'),
        ];

        foreach ($urls as $url) {
            $ownHost = parse_url((string) $url, PHP_URL_HOST);
            if (is_string($ownHost) && strtolower($ownHost) === $host) {
                return true;
            }
        }

        return false;
    }

    /** @return string[] */
    private function resolveHost(string $host): array
    {
        $ips = [];
        $records = @dns_get_record($host, DNS_A + DNS_AAAA);
        if (is_array($records)) {
            foreach ($records as $record) {
                if (isset($record['ip'])) {
                    $ips[] = (string) $record['ip'];
                }
                if (isset($record['ipv6'])) {
                    $ips[] = (string) $record['ipv6'];
                }
            }
        }

        if ($ips === []) {
            $fallback = @gethostbynamel($host);
            if (is_array($fallback)) {
                $ips = $fallback;
            }
        }

        return array_values(array_unique($ips));
    }

    private function isPublicIp(string $ip): bool
    {
        if (str_contains($ip, ':')) {
            return $this->isPublicIpv6($ip);
        }

        $long = ip2long($ip);
        if ($long === false) {
            return false;
        }
        $unsigned = sprintf('%u', $long);

        $blocked = [
            ['0.0.0.0', 8], ['10.0.0.0', 8], ['100.64.0.0', 10],
            ['127.0.0.0', 8], ['169.254.0.0', 16], ['172.16.0.0', 12],
            ['192.168.0.0', 16],
            ['224.0.0.0', 4], ['240.0.0.0', 4],
        ];

        foreach ($blocked as [$network, $prefix]) {
            $networkLong = sprintf('%u', ip2long($network));
            $mask = $prefix === 0 ? 0 : (0xFFFFFFFF << (32 - $prefix)) & 0xFFFFFFFF;
            if (((int) $unsigned & $mask) === ((int) $networkLong & $mask)) {
                return false;
            }
        }

        return true;
    }

    private function isPublicIpv6(string $ip): bool
    {
        $packed = @inet_pton(AF_INET6, $ip);
        if ($packed === false) {
            return false;
        }

        $first = ord($packed[0]);
        $second = ord($packed[1]);

        // Loopback/unspecified, unique-local fc00::/7, link-local fe80::/10,
        // multicast ff00::/8, documentation 2001:db8::/32.
        if ($packed === inet_pton(AF_INET6, '::1') || $packed === inet_pton(AF_INET6, '::')) {
            return false;
        }
        if (($first & 0xFE) === 0xFC || ($first === 0xFE && ($second & 0xC0) === 0x80) || $first === 0xFF) {
            return false;
        }
        if (str_starts_with(strtolower($ip), '2001:db8:') || strtolower($ip) === '2001:db8::') {
            return false;
        }

        return true;
    }
}
