<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * Payout yang benar-benar sudah diterima pemilik dari penyedia iklan.
 *
 * Ini berbeda dari AdRevenueReport: laporan adalah pendapatan yang
 * dilaporkan penyedia (masih bisa tertahan/hold), sedangkan payout
 * adalah kas nyata yang sudah cair ke pemilik.
 */
class ProviderPayout extends Model
{
    protected $fillable = [
        'public_id', 'platform', 'received_date', 'currency', 'amount',
        'exchange_rate_idr', 'amount_idr', 'method', 'period_start',
        'period_end', 'notes', 'created_by', 'updated_by',
    ];

    protected function casts(): array
    {
        return [
            'received_date' => 'date:Y-m-d',
            'period_start' => 'date:Y-m-d',
            'period_end' => 'date:Y-m-d',
            'amount' => 'decimal:6',
            'exchange_rate_idr' => 'decimal:6',
            'amount_idr' => 'decimal:6',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (ProviderPayout $payout): void {
            $payout->public_id ??= (string) Str::uuid();
        });

        static::saving(function (ProviderPayout $payout): void {
            $payout->platform = strtolower(trim((string) $payout->platform));
            $payout->currency = strtoupper(trim((string) ($payout->currency ?: 'IDR')));
            if ($payout->currency === 'IDR' && ! is_numeric($payout->exchange_rate_idr)) {
                $payout->exchange_rate_idr = '1';
            }
            $payout->amount_idr = AdRevenueReport::revenueIdr(
                (string) $payout->amount,
                (string) $payout->exchange_rate_idr,
            );
        });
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
