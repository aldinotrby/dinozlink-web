<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class AdSlot extends Model
{
    public const PLACEMENTS = ['landing', 'article_1', 'article_2', 'article_3', 'final'];

    public const POSITIONS = ['top', 'middle', 'bottom', 'sticky_bottom', 'sidebar'];

    public const AD_TYPES = [
        'banner', 'native', 'social_bar', 'vignette', 'in_page_push',
        'interstitial', 'popunder', 'direct_link', 'iframe', 'script',
        'html_sponsor',
    ];

    /** Kode placeholder slot preset: belum ada script asli penyedia. */
    public const PLACEHOLDER_CODE = '<!-- PRESET DINOZLINK: tempel script asli penyedia iklan di sini, ganti seluruh baris ini. -->';

    public function isPlaceholder(): bool
    {
        return self::isPlaceholderCode((string) $this->code);
    }

    public static function isPlaceholderCode(string $code): bool
    {
        $trimmed = trim($code);

        return $trimmed === '' || str_contains($trimmed, 'PRESET DINOZLINK');
    }

    public const RENDER_MODES = ['page_script', 'iframe'];

    /** Maksimum slot AKTIF per placement, ditegakkan di controller admin. */
    public const MAX_ACTIVE_PER_PLACEMENT = 3;

    protected $fillable = [
        'public_id', 'placement', 'name', 'platform', 'ad_type', 'position',
        'render_mode', 'code', 'is_active', 'sort_order', 'notes',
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
        static::creating(function (AdSlot $slot): void {
            $slot->public_id ??= (string) Str::uuid();
        });
    }

    public function scopeActiveForPlacement(Builder $query, string $placement): Builder
    {
        return $query->where('placement', $placement)
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderBy('id');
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
