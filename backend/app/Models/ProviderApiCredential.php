<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * Kredensial API provider iklan yang disimpan admin untuk adapter masa
 * depan. Menyimpan kunci TIDAK berarti API terhubung: status tetap
 * api_not_connected sampai adapter resmi dibangun, domain/placement
 * dipetakan, dan koneksi terverifikasi dengan kredensial user sendiri.
 * Kunci terenkripsi di database dan tidak pernah dikembalikan API.
 */
class ProviderApiCredential extends Model
{
    public const KNOWN_PLATFORMS = ['monetag', 'hilltopads', 'adsterra'];

    public const LABELS = [
        'monetag' => 'Monetag',
        'hilltopads' => 'HilltopAds',
        'adsterra' => 'Adsterra',
    ];

    protected $fillable = [
        'public_id', 'platform', 'api_key', 'status', 'last_checked_at',
        'created_by', 'updated_by',
    ];

    protected $hidden = ['api_key'];

    protected function casts(): array
    {
        return [
            'api_key' => 'encrypted',
            'last_checked_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (ProviderApiCredential $credential): void {
            $credential->public_id ??= (string) Str::uuid();
            $credential->platform = strtolower(trim((string) $credential->platform));
            $credential->status ??= 'api_not_connected';
        });
    }

    public function hasApiKey(): bool
    {
        return filled($this->api_key);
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
