<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class AbuseReport extends Model
{
    protected $fillable = [
        'public_id', 'shortlink_id', 'reported_code', 'reported_url', 'category',
        'reporter_email', 'description', 'status', 'admin_notes',
    ];

    protected static function booted(): void
    {
        static::creating(function (AbuseReport $report): void {
            $report->public_id ??= (string) Str::uuid();
        });
    }

    public function shortlink(): BelongsTo
    {
        return $this->belongsTo(Shortlink::class);
    }
}
