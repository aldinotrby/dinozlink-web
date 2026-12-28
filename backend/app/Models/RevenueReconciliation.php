<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Str;

class RevenueReconciliation extends Model
{
    public const STATUSES = [
        'awaiting_reports', 'held', 'approved', 'rejected', 'reversed',
    ];

    protected $fillable = [
        'public_id', 'reconciliation_date', 'status', 'candidate_count',
        'approved_count', 'rejected_count', 'held_count', 'reports_count',
        'pool_revenue_idr', 'average_revenue_per_click_idr',
        'publisher_cap_idr', 'credit_per_click_idr', 'valid_threshold_idr',
        'reject_threshold_idr', 'publisher_revenue_share_percent',
        'include_landing', 'manual_decision', 'processed_by', 'processed_at',
        'reversed_by', 'reversed_at',
    ];

    protected function casts(): array
    {
        return [
            'reconciliation_date' => 'date:Y-m-d',
            'candidate_count' => 'integer',
            'approved_count' => 'integer',
            'rejected_count' => 'integer',
            'held_count' => 'integer',
            'reports_count' => 'integer',
            'pool_revenue_idr' => 'decimal:6',
            'average_revenue_per_click_idr' => 'decimal:6',
            'publisher_cap_idr' => 'decimal:6',
            'credit_per_click_idr' => 'decimal:6',
            'valid_threshold_idr' => 'decimal:6',
            'reject_threshold_idr' => 'decimal:6',
            'publisher_revenue_share_percent' => 'decimal:4',
            'include_landing' => 'boolean',
            'processed_at' => 'datetime',
            'reversed_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (RevenueReconciliation $reconciliation): void {
            $reconciliation->public_id ??= (string) Str::uuid();
        });
    }

    public function earnings(): HasMany
    {
        return $this->hasMany(EarningRecord::class);
    }

    public function processor(): BelongsTo
    {
        return $this->belongsTo(User::class, 'processed_by');
    }

    public function reverser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reversed_by');
    }
}
