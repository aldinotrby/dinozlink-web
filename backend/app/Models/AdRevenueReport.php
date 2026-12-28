<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * Laporan pendapatan agregat dari jaringan iklan untuk satu tanggal dan
 * placement. Provider melaporkan total (sering terlambat), bukan
 * pendapatan per klik publisher, jadi laporan ini adalah bahan pool
 * rekonsiliasi, bukan bukti klik tertentu menghasilkan uang tertentu.
 */
class AdRevenueReport extends Model
{
    public const PLACEMENTS = [
        'landing', 'article_1', 'article_2', 'article_3', 'final', 'flow_total',
    ];

    /** Placement yang masuk pool rekonsiliasi secara bawaan. */
    public const POOL_PLACEMENTS = [
        'article_1', 'article_2', 'article_3', 'final', 'flow_total',
    ];

    protected $fillable = [
        'public_id', 'platform', 'report_date', 'placement', 'impressions',
        'provider_clicks', 'currency', 'revenue_amount', 'exchange_rate_idr',
        'revenue_idr', 'notes', 'source', 'status', 'fingerprint', 'created_by',
    ];

    protected function casts(): array
    {
        return [
            'report_date' => 'date:Y-m-d',
            'impressions' => 'integer',
            'provider_clicks' => 'integer',
            'revenue_amount' => 'decimal:6',
            'exchange_rate_idr' => 'decimal:6',
            'revenue_idr' => 'decimal:6',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (AdRevenueReport $report): void {
            $report->public_id ??= (string) Str::uuid();
            $report->platform = strtolower(trim((string) $report->platform));
            $report->currency = strtoupper(trim((string) ($report->currency ?: 'IDR')));
            if ($report->currency === 'IDR' && ! is_numeric($report->exchange_rate_idr)) {
                $report->exchange_rate_idr = '1';
            }
            $report->revenue_idr = self::revenueIdr(
                (string) $report->revenue_amount,
                (string) $report->exchange_rate_idr,
            );
            $report->fingerprint ??= self::fingerprintFor($report->getAttributes());
        });
    }

    public static function revenueIdr(string $revenueAmount, string $exchangeRateIdr): string
    {
        return bcmul(
            number_format((float) $revenueAmount, 6, '.', ''),
            number_format((float) $exchangeRateIdr, 6, '.', ''),
            6
        );
    }

    /**
     * Sidik jari isi laporan (tanpa notes/source): laporan yang sama
     * persis dari input manual maupun CSV dianggap duplikat.
     */
    public static function fingerprintFor(array $attributes): string
    {
        $date = $attributes['report_date'] ?? '';
        if ($date instanceof \DateTimeInterface) {
            $date = $date->format('Y-m-d');
        }

        $parts = [
            strtolower(trim((string) ($attributes['platform'] ?? ''))),
            substr((string) $date, 0, 10),
            (string) ($attributes['placement'] ?? ''),
            (string) (int) ($attributes['impressions'] ?? 0),
            (string) (int) ($attributes['provider_clicks'] ?? 0),
            strtoupper(trim((string) ($attributes['currency'] ?? 'IDR'))),
            number_format((float) ($attributes['revenue_amount'] ?? 0), 6, '.', ''),
            number_format((float) ($attributes['exchange_rate_idr'] ?? 1), 6, '.', ''),
        ];

        return hash('sha256', implode('|', $parts));
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
