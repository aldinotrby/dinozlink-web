<?php

namespace App\Services;

use App\Models\HelpChannel;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Validasi + normalisasi kanal bantuan. Setiap jenis kanal punya aturan
 * nilai/URL sendiri; skema berbahaya (javascript:, data:, dll) selalu
 * ditolak karena hanya http/https/mailto hasil bentukan sistem yang
 * boleh menjadi URL aksi.
 */
class HelpChannelService
{
    /**
     * Validasi payload kanal (penuh untuk store, sebagian untuk update
     * yang digabung dulu dengan data lama oleh controller) lalu
     * kembalikan field ternormalisasi siap simpan.
     */
    public function validateAndNormalize(array $merged): array
    {
        Validator::make($merged, [
            'type' => ['required', Rule::in(HelpChannel::TYPES)],
            'label' => ['required', 'string', 'max:120'],
            'value' => ['nullable', 'string', 'max:255'],
            'url' => ['nullable', 'string', 'max:2048'],
            'description' => ['nullable', 'string', 'max:500'],
            'button_text' => ['nullable', 'string', 'max:80'],
            'prefilled_message' => ['nullable', 'string', 'max:1000'],
            'sort_order' => ['sometimes', 'integer', 'min:0', 'max:9999'],
            'is_active' => ['sometimes', 'boolean'],
        ])->validate();

        $type = $merged['type'];
        $value = isset($merged['value']) ? trim((string) $merged['value']) : null;
        $url = isset($merged['url']) ? trim((string) $merged['url']) : null;
        $value = $value === '' ? null : $value;
        $url = $url === '' ? null : $url;

        switch ($type) {
            case 'whatsapp_admin':
                $number = HelpChannel::normalizeWhatsappNumber($value);
                if (! $number) {
                    throw ValidationException::withMessages([
                        'value' => 'Nomor WhatsApp tidak valid. Contoh: 081234567890 atau +62 812-3456-7890.',
                    ]);
                }
                $value = $number;
                $url = null;
                break;

            case 'whatsapp_group':
                $url = $this->requireHttpsUrl($url, ['chat.whatsapp.com'], 'Link grup WhatsApp harus berupa https://chat.whatsapp.com/...');
                if (trim((string) parse_url($url, PHP_URL_PATH), '/') === '') {
                    throw ValidationException::withMessages([
                        'url' => 'Link grup WhatsApp belum lengkap. Salin link undangan grup dari WhatsApp.',
                    ]);
                }
                $value = null;
                break;

            case 'whatsapp_channel':
                $url = $this->requireHttpsUrl($url, ['whatsapp.com', 'www.whatsapp.com'], 'Link channel WhatsApp harus berupa https://whatsapp.com/channel/...');
                if (! str_starts_with((string) parse_url($url, PHP_URL_PATH), '/channel/')) {
                    throw ValidationException::withMessages([
                        'url' => 'Link channel WhatsApp harus diawali https://whatsapp.com/channel/...',
                    ]);
                }
                $value = null;
                break;

            case 'email':
                if (! $value || ! filter_var($value, FILTER_VALIDATE_EMAIL)) {
                    throw ValidationException::withMessages([
                        'value' => 'Alamat email bantuan tidak valid.',
                    ]);
                }
                $value = strtolower($value);
                $url = null;
                break;

            case 'telegram':
                [$value, $url] = $this->normalizeTelegram($value, $url);
                break;

            case 'custom_link':
                if (! $url) {
                    throw ValidationException::withMessages([
                        'url' => 'URL tautan bantuan wajib diisi.',
                    ]);
                }
                $url = $this->requirePublicHttpUrl($url);
                $value = null;
                break;
        }

        return [
            'type' => $type,
            'label' => trim((string) $merged['label']),
            'value' => $value,
            'url' => $url,
            'description' => $this->nullableTrim($merged['description'] ?? null),
            'button_text' => $this->nullableTrim($merged['button_text'] ?? null),
            'prefilled_message' => $this->nullableTrim($merged['prefilled_message'] ?? null),
            'sort_order' => (int) ($merged['sort_order'] ?? 0),
            'is_active' => (bool) ($merged['is_active'] ?? false),
        ];
    }

    /**
     * Tautan khusus bantuan: hanya http/https publik, tanpa kredensial,
     * tanpa host lokal/IP privat. Skema lain (javascript:, data:, file:)
     * selalu ditolak.
     */
    private function requirePublicHttpUrl(string $url): string
    {
        $parts = parse_url($url);
        $scheme = is_array($parts) ? strtolower((string) ($parts['scheme'] ?? '')) : '';
        $host = is_array($parts) ? strtolower(trim((string) ($parts['host'] ?? ''), '[]')) : '';
        $invalid = ! in_array($scheme, ['http', 'https'], true)
            || $host === ''
            || isset($parts['user']) || isset($parts['pass'])
            || $host === 'localhost' || str_ends_with($host, '.localhost') || str_ends_with($host, '.local')
            || (filter_var($host, FILTER_VALIDATE_IP) && ! filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE));
        if ($invalid) {
            throw ValidationException::withMessages([
                'url' => 'URL tautan bantuan harus http/https publik yang valid, tanpa username/password.',
            ]);
        }

        return $url;
    }

    private function requireHttpsUrl(?string $url, array $allowedHosts, string $message): string
    {
        $parts = $url ? parse_url($url) : false;
        $scheme = is_array($parts) ? strtolower((string) ($parts['scheme'] ?? '')) : '';
        $host = is_array($parts) ? strtolower((string) ($parts['host'] ?? '')) : '';
        if (! $url || $scheme !== 'https' || ! in_array($host, $allowedHosts, true) || isset($parts['user']) || isset($parts['pass'])) {
            throw ValidationException::withMessages(['url' => $message]);
        }

        return $url;
    }

    /** Telegram diterima sebagai username (@nama/nama) atau URL t.me. */
    private function normalizeTelegram(?string $value, ?string $url): array
    {
        if ($url) {
            $url = $this->requireHttpsUrl($url, ['t.me', 'telegram.me', 'www.t.me'], 'Link Telegram harus berupa https://t.me/username.');
            $username = trim((string) parse_url($url, PHP_URL_PATH), '/');
            if (! preg_match('/^[A-Za-z0-9_]{5,32}$/', $username)) {
                throw ValidationException::withMessages([
                    'url' => 'Link Telegram harus berupa https://t.me/username.',
                ]);
            }

            return [$username, null];
        }

        $username = ltrim((string) $value, '@');
        if (! preg_match('/^[A-Za-z0-9_]{5,32}$/', $username)) {
            throw ValidationException::withMessages([
                'value' => 'Username Telegram tidak valid. Contoh: @dinozlink atau https://t.me/dinozlink.',
            ]);
        }

        return [$username, null];
    }

    private function nullableTrim(mixed $value): ?string
    {
        $text = trim((string) ($value ?? ''));

        return $text === '' ? null : $text;
    }
}
