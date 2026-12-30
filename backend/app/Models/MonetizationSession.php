<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class MonetizationSession extends Model
{
    protected $fillable = [
        'public_id', 'shortlink_id', 'token_hash', 'nonce', 'visitor_hash',
        'ip_hash', 'ip_prefix_hash', 'device_hash', 'fingerprint_hash',
        'status', 'invalid_reason', 'issued_at', 'min_wait_until', 'expires_at',
        'completed_at', 'current_stage', 'total_stages', 'stage_started_at',
    ];

    protected function casts(): array
    {
        return [
            'issued_at' => 'datetime',
            'min_wait_until' => 'datetime',
            'expires_at' => 'datetime',
            'completed_at' => 'datetime',
            'current_stage' => 'integer',
            'total_stages' => 'integer',
            'stage_started_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (MonetizationSession $session): void {
            $session->public_id ??= (string) Str::uuid();
        });
    }

    public function shortlink(): BelongsTo
    {
        return $this->belongsTo(Shortlink::class);
    }
}
