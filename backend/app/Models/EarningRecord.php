<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class EarningRecord extends Model
{
    // Status: awaiting_reconciliation (kandidat, belum ada kredit wallet),
    // estimated (lolos rekonsiliasi, saldo pending), confirmed (saldo
    // tersedia), reconciliation_rejected (ditolak rekonsiliasi).
    protected $fillable = [
        'public_id', 'user_id', 'shortlink_id', 'shortlink_event_id', 'amount',
        'currency', 'cpm_snapshot', 'status', 'confirmed_at', 'confirmed_by',
        'reconciliation_date', 'revenue_reconciliation_id', 'estimated_amount',
        'provider_revenue_per_click_idr', 'publisher_cap_idr', 'reconciled_at',
        'rejection_reason',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:6',
            'cpm_snapshot' => 'decimal:6',
            'estimated_amount' => 'decimal:6',
            'provider_revenue_per_click_idr' => 'decimal:6',
            'publisher_cap_idr' => 'decimal:6',
            'reconciliation_date' => 'date:Y-m-d',
            'reconciled_at' => 'datetime',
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

    public function event(): BelongsTo
    {
        return $this->belongsTo(ShortlinkEvent::class, 'shortlink_event_id');
    }

    public function revenueReconciliation(): BelongsTo
    {
        return $this->belongsTo(RevenueReconciliation::class);
    }
}
