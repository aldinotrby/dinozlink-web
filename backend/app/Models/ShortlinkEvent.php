<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ShortlinkEvent extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'shortlink_id', 'user_id', 'monetization_session_id', 'status', 'reason',
        'visitor_hash', 'ip_hash', 'ip_prefix_hash', 'device_hash', 'fingerprint_hash',
        'referrer_domain', 'device_type', 'browser',
        'operating_system', 'country_code',
    ];

    protected function casts(): array
    {
        return ['created_at' => 'datetime'];
    }

    public function shortlink(): BelongsTo
    {
        return $this->belongsTo(Shortlink::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
