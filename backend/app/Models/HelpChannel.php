<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * Kanal bantuan yang dikelola admin dari panel: WhatsApp admin, grup
 * WhatsApp, channel WhatsApp, email, Telegram, atau tautan khusus.
 * Barisnya dinamis — admin menambah sebanyak yang dibutuhkan.
 */
class HelpChannel extends Model
{
    public const TYPES = [
        'whatsapp_admin',
        'whatsapp_group',
        'whatsapp_channel',
        'email',
        'telegram',
        'custom_link',
    ];

    protected $fillable = [
        'public_id', 'type', 'label', 'value', 'url', 'description',
        'button_text', 'prefilled_message', 'sort_order', 'is_active',
        'created_by', 'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (HelpChannel $channel): void {
            $channel->public_id ??= (string) Str::uuid();
        });
    }

    public function scopeActiveOrdered(Builder $query): Builder
    {
        return $query->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id');
    }

    public function scopeOrdered(Builder $query): Builder
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    /**
     * Normalisasi nomor WhatsApp ke format internasional digit saja:
     * 0812... → 62812..., +62 812... → 62812..., 812... → 62812...
     * Mengembalikan null bila nomor tidak masuk akal.
     */
    public static function normalizeWhatsappNumber(?string $raw): ?string
    {
        $digits = preg_replace('/\D+/', '', (string) $raw) ?? '';
        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '62'.$digits;
        }
        // Nomor internasional: 9–15 digit (batas E.164), dan untuk
        // Indonesia harus diawali 628 (seluler).
        if (! preg_match('/^\d{9,15}$/', $digits)) {
            return null;
        }
        if (str_starts_with($digits, '62') && ! str_starts_with($digits, '628')) {
            return null;
        }

        return $digits;
    }

    /** URL aksi yang dibuka tombol di halaman Bantuan member. */
    public function actionUrl(): ?string
    {
        return match ($this->type) {
            'whatsapp_admin' => $this->whatsappChatUrl(),
            'whatsapp_group', 'whatsapp_channel', 'custom_link' => $this->url,
            'email' => $this->emailUrl(),
            'telegram' => $this->telegramUrl(),
            default => null,
        };
    }

    /** Nilai yang ditampilkan ke member di bawah label kanal. */
    public function displayValue(): ?string
    {
        return match ($this->type) {
            'whatsapp_admin' => $this->value ? '+'.$this->value : null,
            'email' => $this->value,
            'telegram' => $this->value ? '@'.$this->value : $this->url,
            default => null,
        };
    }

    private function whatsappChatUrl(): ?string
    {
        $number = self::normalizeWhatsappNumber($this->value);
        if (! $number) {
            return null;
        }
        $url = 'https://wa.me/'.$number;
        if (filled($this->prefilled_message)) {
            $url .= '?text='.rawurlencode((string) $this->prefilled_message);
        }

        return $url;
    }

    private function emailUrl(): ?string
    {
        if (! filled($this->value)) {
            return null;
        }
        $url = 'mailto:'.$this->value;
        $params = ['subject' => 'Bantuan DinozLink'];
        if (filled($this->prefilled_message)) {
            $params['body'] = (string) $this->prefilled_message;
        }

        return $url.'?'.http_build_query($params, '', '&', PHP_QUERY_RFC3986);
    }

    private function telegramUrl(): ?string
    {
        if (filled($this->value)) {
            return 'https://t.me/'.ltrim((string) $this->value, '@');
        }

        return $this->url;
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function updater(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
