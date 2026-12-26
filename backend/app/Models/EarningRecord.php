<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class EarningRecord extends Model
{
    protected $fillable = [
        'public_id', 'user_id', 'shortlink_id', 'shortlink_event_id', 'amount',
        'currency', 'cpm_snapshot', 'status', 'confirmed_at', 'confirmed_by',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:6',
            'cpm_snapshot' => 'decimal:6',
            'confirmed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (EarningRecord $earning): void {
            $earning->public_id ??= (string) Str::uuid();
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function shortlink(): BelongsTo
    {
        return $this->belongsTo(Shortlink::class);
    }
}
