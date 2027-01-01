<?php

namespace App\Services;

use App\Models\AdRevenueReport;
use App\Models\EarningRecord;
use App\Models\RevenueReconciliation;
use App\Models\Shortlink;
use App\Models\ShortlinkEvent;
use App\Models\User;
use App\Models\WalletTransaction;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Rekonsiliasi pendapatan iklan agregat.
 *
 * Jaringan iklan melaporkan pendapatan total per tanggal/placement
 * (sering terlambat), bukan pendapatan per klik publisher. Karena itu
 * klik yang lolos anti-fraud hanya kandidat; keputusan bayar/tidak
 * diambil per tanggal dari total pool laporan provider:
 *
 *   rata-rata > Rp35/klik kandidat -> semua kandidat disetujui
 *   pool > 0 tetapi rata-rata <= Rp35 -> kuota floor(pool / Rp70),
 *       minimal 1 klik, dibagi proporsional per member; sisanya ditolak
 *   pool = 0 -> kuota 0, tidak ada klik yang dapat disetujui
 *   belum ada laporan -> awaiting_reports
 *
 * Tarif bawaan member tetap Rp35 untuk setiap klik yang disetujui,
 * termasuk saat rata-rata pool berada di antara Rp35 dan Rp60.
 */
class RevenueReconciliationService
{
    public const CSV_COLUMNS = [
        'platform', 'report_date', 'placement', 'impressions',
        'provider_clicks', 'currency', 'revenue_amount',
        'exchange_rate_idr', 'notes',
    ];

    public function __construct(
        private readonly SettingsService $settings,
        private readonly WalletService $wallets,
    ) {}

    public function settingsSnapshot(): array
    {
        return [
            'publisher_cpm_idr' => $this->settings->decimal('publisher_cpm_idr', '35000'),
            'article_1_seconds' => $this->settings->integer('article_1_seconds', 25),
            'article_2_seconds' => $this->settings->integer('article_2_seconds', 15),
            'article_3_seconds' => $this->settings->integer('article_3_seconds', 15),
            'final_countdown_seconds' => $this->settings->integer('final_countdown_seconds', 5),
            'reconciliation_valid_threshold_idr' => $this->settings->decimal('reconciliation_valid_threshold_idr', '35'),
            'reconciliation_full_approval_threshold_idr' => $this->settings->decimal('reconciliation_valid_threshold_idr', '35'),
            'reconciliation_partial_divisor_idr' => $this->settings->decimal('reconciliation_partial_divisor_idr', '70'),
            'publisher_revenue_share_percent' => $this->settings->decimal('publisher_revenue_share_percent', '70'),
            'reconciliation_include_landing' => $this->settings->get('reconciliation_include_landing', '0') === '1',
        ];
    }

    /**
     * Pratinjau satu tanggal tanpa mengubah data apa pun.
     */
    public function preview(string $date, ?bool $includeLanding = null, ?string $decision = null): array
    {
        // Keputusan manual lama tidak lagi dipakai: pool positif selalu
        // menghasilkan kuota proporsional dan tidak menolak semua klik.
        unset($decision);
        $date = $this->normalizeDate($date);
        $includeLanding ??= $this->settings->get('reconciliation_include_landing', '0') === '1';

        $awaitingEarnings = EarningRecord::query()
            ->with(['user', 'event'])
            ->whereDate('reconciliation_date', $date)
            ->where('status', 'awaiting_reconciliation')
            ->orderBy('id')
            ->get();
        $awaitingCount = $awaitingEarnings->count();
        $awaitingAmount = $this->money($awaitingEarnings->sum('amount'));

        $existing = RevenueReconciliation::query()
            ->whereDate('reconciliation_date', $date)->first();

        if ($existing && $awaitingCount === 0
            && in_array($existing->status, ['approved', 'partially_approved', 'rejected'], true)) {
            $processedEarnings = EarningRecord::query()
                ->with(['user', 'event'])
                ->where('revenue_reconciliation_id', $existing->id)
                ->orderBy('id')
                ->get();
            $approvedIds = $processedEarnings
                ->whereIn('status', ['estimated', 'confirmed'])
                ->pluck('id')->all();
            $allocation = $this->allocationBreakdown(
                $processedEarnings,
                $approvedIds,
                $this->money($existing->publisher_cap_idr),
            );

            return $this->previewArray(
                date: $date,
                status: $existing->status,
                candidateCount: (int) $existing->candidate_count,
                awaitingCount: 0,
                awaitingAmount: '0.000000',
                reportsCount: (int) $existing->reports_count,
                pool: $this->money($existing->pool_revenue_idr),
                average: $this->money($existing->average_revenue_per_click_idr),
                cap: $this->money($existing->publisher_cap_idr),
                credit: $this->money($existing->credit_per_click_idr),
                includeLanding: (bool) $existing->include_landing,
                reconciliation: $existing,
                validThreshold: $this->money($existing->valid_threshold_idr),
                sharePercent: $this->money($existing->publisher_revenue_share_percent),
                approvedQuota: (int) $existing->approved_count,
                memberBreakdown: $allocation['members'],
                totalCredit: $allocation['total_credit_idr'],
            );
        }

        [$reportsCount, $pool] = $this->poolFor($date, $includeLanding);
        $average = $awaitingCount > 0 ? bcdiv($pool, (string) $awaitingCount, 6) : '0.000000';
        $target = $this->targetRevenuePerClick();
        $share = $this->settings->decimal('publisher_revenue_share_percent', '70');
        $quota = $this->approvedQuota($reportsCount, $awaitingCount, $pool, $target, $this->partialDivisor());
        $cap = $this->publisherCap($target, $share, $pool, $quota);
        $allocation = $this->proportionalAllocation($awaitingEarnings, $quota, $cap);
        $credit = $quota > 0
            ? bcdiv($allocation['total_credit_idr'], (string) $quota, 6)
            : $this->previewCreditPerClick($cap);

        $previewStatus = $this->decideStatus($reportsCount, $awaitingCount, $pool, $quota);

        return $this->previewArray(
            date: $date,
            status: $previewStatus === 'awaiting_reports' ? $previewStatus : 'awaiting_process',
            previewStatus: $previewStatus,
            candidateCount: $awaitingCount,
            awaitingCount: $awaitingCount,
            awaitingAmount: $awaitingAmount,
            reportsCount: $reportsCount,
            pool: $pool,
            average: $average,
            cap: $cap,
            credit: $credit,
            includeLanding: $includeLanding,
            reconciliation: $existing,
            approvedQuota: $quota,
            memberBreakdown: $allocation['members'],
            totalCredit: $allocation['total_credit_idr'],
        );
    }

    /**
     * Daftar periode terakhir yang punya kandidat, laporan, atau
     * rekonsiliasi, masing-masing dengan pratinjaunya.
     */
    public function periods(int $limit = 30): array
    {
        $dates = collect()
            ->merge(EarningRecord::query()->whereNotNull('reconciliation_date')
                ->distinct()->pluck('reconciliation_date'))
            ->merge(AdRevenueReport::query()->distinct()->pluck('report_date'))
            ->merge(RevenueReconciliation::query()->pluck('reconciliation_date'))
            ->map(fn ($date): string => substr((string) $date, 0, 10))
            ->filter()
            ->unique()
            ->sortDesc()
            ->take($limit)
            ->values();

        return $dates->map(fn (string $date): array => $this->preview($date))->all();
    }

    /**
     * Proses satu tanggal. Idempoten: memproses ulang tanggal yang
     * sudah final tanpa kandidat baru mengembalikan hasil yang sama
     * tanpa kredit/debit tambahan.
     */
    public function process(
        string $date,
        ?string $decision = null,
        ?User $actor = null,
        ?bool $includeLanding = null,
    ): RevenueReconciliation {
        // Parameter decision dipertahankan untuk kompatibilitas API lama,
        // tetapi tidak lagi dapat memaksa penolakan/persetujuan massal.
        unset($decision);
        $date = $this->normalizeDate($date);
        $includeLanding ??= $this->settings->get('reconciliation_include_landing', '0') === '1';

        return DB::transaction(function () use ($date, $actor, $includeLanding): RevenueReconciliation {
            $reconciliation = RevenueReconciliation::query()
                ->whereDate('reconciliation_date', $date)
                ->lockForUpdate()
                ->first()
                ?? RevenueReconciliation::query()->create([
                    'reconciliation_date' => $date,
                    'status' => 'awaiting_reports',
                ]);

            $earnings = EarningRecord::query()
                ->with(['user', 'shortlink', 'event'])
                ->whereDate('reconciliation_date', $date)
                ->where('status', 'awaiting_reconciliation')
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($earnings->isEmpty()
                && in_array($reconciliation->status, ['approved', 'partially_approved', 'rejected'], true)) {
                return $reconciliation;
            }

            [$reportsCount, $pool] = $this->poolFor($date, $includeLanding);
            $candidateCount = $earnings->count();
            $average = $candidateCount > 0 ? bcdiv($pool, (string) $candidateCount, 6) : '0.000000';
            $target = $this->targetRevenuePerClick();
            $share = $this->settings->decimal('publisher_revenue_share_percent', '70');
            $quota = $this->approvedQuota($reportsCount, $candidateCount, $pool, $target, $this->partialDivisor());
            $cap = $this->publisherCap($target, $share, $pool, $quota);
            $allocation = $this->proportionalAllocation($earnings, $quota, $cap);
            $approvedIds = array_flip($allocation['approved_ids']);
            $status = $this->decideStatus($reportsCount, $candidateCount, $pool, $quota);
            $creditPerClick = $quota > 0
                ? bcdiv($allocation['total_credit_idr'], (string) $quota, 6)
                : $this->previewCreditPerClick($cap);

            $reconciliation->forceFill([
                'status' => $status,
                'candidate_count' => $candidateCount,
                'approved_count' => $status === 'awaiting_reports' ? 0 : $quota,
                'rejected_count' => $status === 'awaiting_reports' ? 0 : $candidateCount - $quota,
                'held_count' => $status === 'awaiting_reports' ? $candidateCount : 0,
                'reports_count' => $reportsCount,
                'pool_revenue_idr' => $pool,
                'average_revenue_per_click_idr' => $average,
                'publisher_cap_idr' => $cap,
                'credit_per_click_idr' => $creditPerClick,
                'valid_threshold_idr' => $target,
                // Kolom lama dipertahankan untuk riwayat skema; aturan baru
                // tidak memakai ambang tolak terpisah.
                'reject_threshold_idr' => '0.000000',
                'publisher_revenue_share_percent' => $share,
                'include_landing' => $includeLanding,
                'manual_decision' => null,
                'processed_by' => $actor?->id,
                'processed_at' => now(),
                'reversed_by' => null,
                'reversed_at' => null,
            ])->save();

            if ($status !== 'awaiting_reports') {
                foreach ($earnings as $earning) {
                    if (isset($approvedIds[$earning->id])) {
                        $this->approveEarning($reconciliation, $earning, $average, $cap, $actor);
                    } else {
                        $this->rejectEarning($reconciliation, $earning, $average, $cap);
                    }
                }
            }

            return $reconciliation->refresh();
        });
    }

    /**
     * Balik rekonsiliasi yang sudah diproses: kredit pending ditarik
     * lewat ledger debit reversal, earning kembali awaiting. Earning
     * yang sudah confirmed (saldo tersedia) memblokir reversal.
     */
    public function reverse(RevenueReconciliation $reconciliation, ?User $actor = null): RevenueReconciliation
    {
        return DB::transaction(function () use ($reconciliation, $actor): RevenueReconciliation {
            $locked = RevenueReconciliation::query()
                ->whereKey($reconciliation->id)->lockForUpdate()->firstOrFail();

            if ($locked->status === 'reversed') {
                return $locked; // idempoten
            }
            if (! in_array($locked->status, ['approved', 'partially_approved', 'rejected'], true)) {
                throw ValidationException::withMessages([
                    'reconciliation' => 'Hanya rekonsiliasi yang sudah diproses yang dapat dibalik.',
                ]);
            }

            $earnings = EarningRecord::query()
                ->with(['user', 'shortlink'])
                ->where('revenue_reconciliation_id', $locked->id)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($earnings->contains(fn (EarningRecord $e): bool => $e->status === 'confirmed')) {
                throw ValidationException::withMessages([
                    'reconciliation' => 'Rekonsiliasi tidak dapat dibalik karena ada earning yang sudah confirmed ke saldo tersedia.',
                ]);
            }

            foreach ($earnings as $earning) {
                if ($earning->status === 'estimated') {
                    $amount = $this->money($earning->amount);
                    if (bccomp($amount, '0', 6) > 0) {
                        $attempt = WalletTransaction::query()
                            ->where('type', 'earning_reconciliation_reversal')
                            ->where('reference_type', 'earning_record')
                            ->where('reference_id', $earning->id)
                            ->count() + 1;
                        $this->wallets->reversePendingEarning(
                            $earning->user,
                            $amount,
                            "reconciliation-reversal:{$locked->id}:{$earning->id}:{$attempt}",
                            $earning->id,
                            $actor?->id,
                        );
                    }
                    $this->decrementLinkCounters($earning);
                }

                if (in_array($earning->status, ['estimated', 'reconciliation_rejected'], true)) {
                    $estimate = $this->money($earning->estimated_amount ?? $earning->amount);
                    $earning->forceFill([
                        'status' => 'awaiting_reconciliation',
                        'amount' => $estimate,
                        'estimated_amount' => $estimate,
                        'revenue_reconciliation_id' => null,
                        'provider_revenue_per_click_idr' => null,
                        'publisher_cap_idr' => null,
                        'reconciled_at' => null,
                        'rejection_reason' => null,
                    ])->save();
                }
            }

            $locked->forceFill([
                'status' => 'reversed',
                'approved_count' => 0,
                'rejected_count' => 0,
                'held_count' => $earnings->count(),
                'reversed_by' => $actor?->id,
                'reversed_at' => now(),
            ])->save();

            return $locked->refresh();
        });
    }

    /**
     * Impor laporan dari teks CSV. Baris duplikat (fingerprint sama)
     * dilewati dan dihitung, bukan menggagalkan seluruh impor.
     *
     * @return array{imported: int, skipped_duplicates: int, skipped_invalid: int, errors: array<int, array{line: int, message: string}>}
     */
    public function importCsv(string $csv, ?User $actor = null): array
    {
        $stream = fopen('php://temp', 'r+');
        fwrite($stream, $csv);
        rewind($stream);

        $header = fgetcsv($stream);
        if ($header === false) {
            fclose($stream);
            throw ValidationException::withMessages(['csv' => 'CSV kosong.']);
        }
        $header = array_map(
            fn ($column): string => strtolower(trim(str_replace("\u{FEFF}", '', (string) $column))),
            $header
        );
        if ($header !== self::CSV_COLUMNS) {
            fclose($stream);
            throw ValidationException::withMessages([
                'csv' => 'Header CSV harus persis: '.implode(',', self::CSV_COLUMNS),
            ]);
        }

        $imported = 0;
        $skippedDuplicates = 0;
        $errors = [];
        $line = 1;

        while (($row = fgetcsv($stream)) !== false) {
            $line++;
            if ($row === [null] || collect($row)->every(fn ($v): bool => trim((string) $v) === '')) {
                continue;
            }
            if (count($row) !== count(self::CSV_COLUMNS)) {
                $errors[] = ['line' => $line, 'message' => 'Jumlah kolom tidak sesuai template.'];

                continue;
            }

            $data = array_combine(self::CSV_COLUMNS, array_map(
                fn ($v): string => trim((string) $v),
                $row
            ));

            $attributes = $this->validateReportAttributes($data, $message);
            if ($attributes === null) {
                $errors[] = ['line' => $line, 'message' => $message];

                continue;
            }

            $fingerprint = AdRevenueReport::fingerprintFor($attributes);
            if (AdRevenueReport::query()->where('fingerprint', $fingerprint)->exists()) {
                $skippedDuplicates++;

                continue;
            }

            AdRevenueReport::query()->create([
                ...$attributes,
                'source' => 'csv',
                'status' => 'active',
                'fingerprint' => $fingerprint,
                'created_by' => $actor?->id,
            ]);
            $imported++;
        }
        fclose($stream);

        return [
            'imported' => $imported,
            'skipped_duplicates' => $skippedDuplicates,
            'skipped_invalid' => count($errors),
            'errors' => $errors,
        ];
    }

    /**
     * Normalisasi + validasi atribut laporan (manual maupun CSV).
     * Mengembalikan null dan mengisi $message bila tidak valid.
     */
    public function validateReportAttributes(array $data, ?string &$message = null): ?array
    {
        $platform = strtolower(trim((string) ($data['platform'] ?? '')));
        if ($platform === '' || mb_strlen($platform) > 80) {
            $message = 'platform wajib diisi (maks 80 karakter).';

            return null;
        }

        $reportDate = trim((string) ($data['report_date'] ?? ''));
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $reportDate)
            || Carbon::createFromFormat('Y-m-d', $reportDate)?->format('Y-m-d') !== $reportDate) {
            $message = 'report_date harus format YYYY-MM-DD yang valid.';

            return null;
        }

        $placement = trim((string) ($data['placement'] ?? ''));
        if (! in_array($placement, AdRevenueReport::PLACEMENTS, true)) {
            $message = 'placement harus salah satu: '.implode(', ', AdRevenueReport::PLACEMENTS).'.';

            return null;
        }

        foreach (['impressions', 'provider_clicks'] as $field) {
            $value = $data[$field] ?? 0;
            if ($value === '' || $value === null) {
                $value = 0;
            }
            if (! is_numeric($value) || (float) $value < 0 || (float) $value !== floor((float) $value)) {
                $message = "{$field} harus bilangan bulat >= 0.";

                return null;
            }
            $data[$field] = (int) $value;
        }

        $currency = strtoupper(trim((string) ($data['currency'] ?? 'IDR'))) ?: 'IDR';
        if (! preg_match('/^[A-Z]{3}$/', $currency)) {
            $message = 'currency harus kode 3 huruf, mis. IDR atau USD.';

            return null;
        }

        $revenueAmount = $data['revenue_amount'] ?? null;
        if (! is_numeric($revenueAmount) || (float) $revenueAmount < 0) {
            $message = 'revenue_amount harus angka >= 0.';

            return null;
        }

        $exchange = $data['exchange_rate_idr'] ?? null;
        if ($exchange === '' || $exchange === null) {
            if ($currency !== 'IDR') {
                $message = 'exchange_rate_idr wajib diisi untuk mata uang selain IDR.';

                return null;
            }
            $exchange = 1;
        }
        if (! is_numeric($exchange) || (float) $exchange <= 0) {
            $message = 'exchange_rate_idr harus angka > 0.';

            return null;
        }

        $notes = trim((string) ($data['notes'] ?? ''));

        return [
            'platform' => $platform,
            'report_date' => $reportDate,
            'placement' => $placement,
            'impressions' => $data['impressions'],
            'provider_clicks' => $data['provider_clicks'],
            'currency' => $currency,
            'revenue_amount' => number_format((float) $revenueAmount, 6, '.', ''),
            'exchange_rate_idr' => number_format((float) $exchange, 6, '.', ''),
            'notes' => $notes !== '' ? mb_substr($notes, 0, 2000) : null,
        ];
    }

    private function approveEarning(
        RevenueReconciliation $reconciliation,
        EarningRecord $earning,
        string $average,
        string $cap,
        ?User $actor,
    ): string {
        $estimate = $this->money($earning->estimated_amount ?? bcdiv($this->money($earning->cpm_snapshot), '1000', 6));
        // Kredit per klik dalam kuota = min(CPM/1000, cap bagian publisher).
        $credit = $this->creditForEarning($earning, $cap);

        $earning->forceFill([
            'status' => 'estimated',
            'amount' => $credit,
            'estimated_amount' => $estimate,
            'revenue_reconciliation_id' => $reconciliation->id,
            'provider_revenue_per_click_idr' => $average,
            'publisher_cap_idr' => $cap,
            'reconciled_at' => now(),
            'rejection_reason' => null,
        ])->save();

        if (bccomp($credit, '0', 6) > 0) {
            $attempt = WalletTransaction::query()
                ->where('type', 'earning_pending')
                ->where('reference_type', 'earning_record')
                ->where('reference_id', $earning->id)
                ->count() + 1;
            $this->wallets->creditPendingEarning(
                $earning->user,
                $credit,
                "reconciliation-credit:{$reconciliation->id}:{$earning->id}:{$attempt}",
                'earning_record',
                $earning->id,
            );
        }

        $this->recordApprovalEvents($earning);
        if ($earning->shortlink) {
            $earning->shortlink->increment('valid_clicks_count');
            $earning->shortlink->increment('billable_events_count');
        }

        return $credit;
    }

    private function rejectEarning(
        RevenueReconciliation $reconciliation,
        EarningRecord $earning,
        string $average,
        string $cap,
    ): void {
        $estimate = $this->money($earning->estimated_amount ?? $earning->amount);
        $reason = 'Klik tidak lolos tahap validasi periode '
            .$reconciliation->reconciliation_date->toDateString().'.';

        $earning->forceFill([
            'status' => 'reconciliation_rejected',
            'amount' => $estimate,
            'estimated_amount' => $estimate,
            'revenue_reconciliation_id' => $reconciliation->id,
            'provider_revenue_per_click_idr' => $average,
            'publisher_cap_idr' => $cap,
            'reconciled_at' => now(),
            'rejection_reason' => $reason,
        ])->save();

        $candidate = $earning->event;
        ShortlinkEvent::query()->create([
            'shortlink_id' => $earning->shortlink_id,
            'user_id' => $earning->user_id,
            'monetization_session_id' => $candidate?->monetization_session_id,
            'status' => 'reconciliation_rejected',
            'reason' => 'provider_average_below_threshold',
            'visitor_hash' => $candidate?->visitor_hash ?? hash('sha256', 'earning:'.$earning->id),
            'referrer_domain' => $candidate?->referrer_domain,
            'device_type' => $candidate?->device_type,
            'browser' => $candidate?->browser,
            'operating_system' => $candidate?->operating_system,
            'country_code' => $candidate?->country_code,
        ]);
    }

    /**
     * Event valid_click + billable_event hanya dibuat sekali per sesi
     * kandidat; persetujuan ulang setelah reversal tidak menggandakan
     * riwayat event (counter tautan tetap diseimbangkan terpisah).
     */
    private function recordApprovalEvents(EarningRecord $earning): void
    {
        $candidate = $earning->event;
        foreach (['valid_click', 'billable_event'] as $status) {
            $existsQuery = ShortlinkEvent::query()
                ->where('shortlink_id', $earning->shortlink_id)
                ->where('status', $status)
                ->where('reason', 'reconciliation_approved');
            if ($candidate?->monetization_session_id) {
                $existsQuery->where('monetization_session_id', $candidate->monetization_session_id);
            } else {
                $existsQuery->where('visitor_hash', $candidate?->visitor_hash ?? '');
            }
            $exists = $existsQuery->exists();
            if ($exists) {
                continue;
            }
            ShortlinkEvent::query()->create([
                'shortlink_id' => $earning->shortlink_id,
                'user_id' => $earning->user_id,
                'monetization_session_id' => $candidate?->monetization_session_id,
                'status' => $status,
                'reason' => 'reconciliation_approved',
                'visitor_hash' => $candidate?->visitor_hash ?? hash('sha256', 'earning:'.$earning->id),
                'referrer_domain' => $candidate?->referrer_domain,
                'device_type' => $candidate?->device_type,
                'browser' => $candidate?->browser,
                'operating_system' => $candidate?->operating_system,
                'country_code' => $candidate?->country_code,
            ]);
        }
    }

    private function decrementLinkCounters(EarningRecord $earning): void
    {
        $link = $earning->shortlink;
        if (! $link) {
            return;
        }
        Shortlink::query()->whereKey($link->id)->update([
            'valid_clicks_count' => DB::raw('CASE WHEN valid_clicks_count > 0 THEN valid_clicks_count - 1 ELSE 0 END'),
            'billable_events_count' => DB::raw('CASE WHEN billable_events_count > 0 THEN billable_events_count - 1 ELSE 0 END'),
        ]);
    }

    /** @return array{0: int, 1: string} jumlah laporan aktif dan total pool IDR */
    private function poolFor(string $date, bool $includeLanding): array
    {
        $placements = AdRevenueReport::POOL_PLACEMENTS;
        if ($includeLanding) {
            $placements[] = 'landing';
        }

        $query = AdRevenueReport::query()
            ->whereDate('report_date', $date)
            ->where('status', 'active')
            ->whereIn('placement', $placements);

        return [(clone $query)->count(), $this->money((clone $query)->sum('revenue_idr'))];
    }

    private function targetRevenuePerClick(): string
    {
        $target = $this->settings->decimal('reconciliation_valid_threshold_idr', '35');

        return bccomp($target, '0', 6) > 0 ? $target : '35.000000';
    }

    private function partialDivisor(): string
    {
        $divisor = $this->settings->decimal('reconciliation_partial_divisor_idr', '70');

        return bccomp($divisor, '0', 6) > 0 ? $divisor : '70.000000';
    }

    private function approvedQuota(int $reportsCount, int $candidateCount, string $pool, string $target, string $partialDivisor): int
    {
        if ($reportsCount === 0 || $candidateCount === 0 || bccomp($pool, '0', 6) <= 0) {
            return 0;
        }

        $average = bcdiv($pool, (string) $candidateCount, 6);
        if (bccomp($average, $target, 6) > 0) {
            return $candidateCount;
        }

        $quota = (int) bcdiv($pool, $partialDivisor, 0);

        // Pool positif tidak pernah menolak semua klik.
        return min($candidateCount, max(1, $quota));
    }

    private function decideStatus(int $reportsCount, int $candidateCount, string $pool, int $quota): string
    {
        if ($reportsCount === 0 || $candidateCount === 0) {
            return 'awaiting_reports';
        }
        if (bccomp($pool, '0', 6) <= 0 || $quota === 0) {
            return 'rejected';
        }

        return $quota >= $candidateCount ? 'approved' : 'partially_approved';
    }

    /**
     * Bagi kuota proporsional menurut kontribusi kandidat tiap member
     * dengan metode largest remainder. Di dalam member, klik kualitas
     * terbaik dan paling awal dipilih lebih dulu.
     *
     * @return array{approved_ids: array<int, int>, members: array<int, array<string, mixed>>, total_credit_idr: string}
     */
    private function proportionalAllocation(Collection $earnings, int $quota, string $cap): array
    {
        $total = $earnings->count();
        if ($total === 0 || $quota <= 0) {
            return $this->allocationBreakdown($earnings, [], $cap);
        }
        $quota = min($quota, $total);

        $groups = $earnings->groupBy('user_id')->map(function (Collection $group) use ($quota, $total): array {
            $exactNumerator = $quota * $group->count();
            return [
                'user_id' => (int) $group->first()->user_id,
                'earnings' => $group,
                'candidate_count' => $group->count(),
                'quota' => intdiv($exactNumerator, $total),
                'remainder' => $exactNumerator % $total,
                'first_id' => (int) $group->min('id'),
            ];
        })->values();

        $remaining = $quota - $groups->sum('quota');
        $groups = $groups->sort(function (array $a, array $b): int {
            return [$b['remainder'], $b['candidate_count'], -$a['first_id']]
                <=> [$a['remainder'], $a['candidate_count'], -$b['first_id']];
        })->values();

        $approvedIds = [];
        foreach ($groups as $index => $group) {
            $memberQuota = min(
                $group['candidate_count'],
                $group['quota'] + ($index < $remaining ? 1 : 0),
            );
            $selected = $group['earnings']
                ->sort(function (EarningRecord $a, EarningRecord $b): int {
                    return [$this->qualityScore($b), -$a->id]
                        <=> [$this->qualityScore($a), -$b->id];
                })
                ->take($memberQuota);
            foreach ($selected as $earning) {
                $approvedIds[] = (int) $earning->id;
            }
        }

        return $this->allocationBreakdown($earnings, $approvedIds, $cap);
    }

    /** @return array{approved_ids: array<int, int>, members: array<int, array<string, mixed>>, total_credit_idr: string} */
    private function allocationBreakdown(Collection $earnings, array $approvedIds, string $cap): array
    {
        $approved = array_flip(array_map('intval', $approvedIds));
        $totalCredit = '0.000000';
        $members = $earnings->groupBy('user_id')->map(function (Collection $group) use ($approved, $cap, &$totalCredit): array {
            $approvedCount = 0;
            $memberCredit = '0.000000';
            foreach ($group as $earning) {
                if (! isset($approved[(int) $earning->id])) {
                    continue;
                }
                $approvedCount++;
                $credit = in_array($earning->status, ['estimated', 'confirmed'], true)
                    ? $this->money($earning->amount)
                    : $this->creditForEarning($earning, $cap);
                $memberCredit = bcadd($memberCredit, $credit, 6);
            }
            $totalCredit = bcadd($totalCredit, $memberCredit, 6);
            $user = $group->first()->user;

            return [
                'user_id' => $user?->public_id,
                'member_id' => $user?->public_id,
                'name' => $user?->name,
                'email' => $user?->email,
                'candidate_count' => $group->count(),
                'approved_quota_count' => $approvedCount,
                'approved_count' => $approvedCount,
                'rejected_count' => $group->count() - $approvedCount,
                'credit_idr' => $memberCredit,
                'total_credit_idr' => $memberCredit,
            ];
        })->sortByDesc('candidate_count')->values()->all();

        return [
            'approved_ids' => array_values(array_map('intval', $approvedIds)),
            'members' => $members,
            'total_credit_idr' => $totalCredit,
        ];
    }

    private function qualityScore(EarningRecord $earning): int
    {
        $event = $earning->event;
        if (! $event) {
            return 0;
        }

        $score = 1;
        foreach (['device_type', 'browser', 'operating_system', 'country_code', 'referrer_domain'] as $field) {
            $value = strtolower(trim((string) ($event->{$field} ?? '')));
            if ($value !== '' && ! in_array($value, ['unknown', 'tidak diketahui', '-'], true)) {
                $score++;
            }
        }
        if ($event->monetization_session_id) {
            $score += 2;
        }

        return $score;
    }

    private function creditForEarning(EarningRecord $earning, string $cap): string
    {
        $estimate = $this->money($earning->estimated_amount ?? bcdiv($this->money($earning->cpm_snapshot), '1000', 6));

        return bccomp($estimate, $cap, 6) <= 0 ? $estimate : $cap;
    }

    private function previewCreditPerClick(string $cap): string
    {
        $cpmPerClick = bcdiv($this->settings->decimal('publisher_cpm_idr', '35000'), '1000', 6);

        return bccomp($cpmPerClick, $cap, 6) <= 0 ? $cpmPerClick : $cap;
    }

    private function publisherCap(string $target, string $share, string $pool, int $quota): string
    {
        // Pendapatan yang menopang tiap klik disetujui adalah pool/kuota.
        // Lantai basis memastikan klik yang disetujui tetap menerima
        // tarif ambang penuh (bawaan Rp35) walaupun rata-rata pool hanya
        // sedikit di atas Rp35 atau kuota minimal 1 klik dipakai.
        $revenuePerApproved = $quota > 0 ? bcdiv($pool, (string) $quota, 6) : $target;
        $floorBasis = bccomp($share, '0', 6) > 0
            ? bcdiv(bcmul($target, '100', 6), $share, 6)
            : $revenuePerApproved;
        $basis = bccomp($revenuePerApproved, $floorBasis, 6) > 0 ? $revenuePerApproved : $floorBasis;

        return bcdiv(bcmul($basis, $share, 6), '100', 6);
    }

    private function previewArray(
        string $date,
        string $status,
        int $candidateCount,
        int $awaitingCount,
        string $awaitingAmount,
        int $reportsCount,
        string $pool,
        string $average,
        string $cap,
        string $credit,
        bool $includeLanding,
        ?RevenueReconciliation $reconciliation,
        ?string $validThreshold = null,
        ?string $sharePercent = null,
        int $approvedQuota = 0,
        array $memberBreakdown = [],
        string $totalCredit = '0.000000',
        ?string $previewStatus = null,
    ): array {
        $target = $validThreshold ?? $this->targetRevenuePerClick();
        $isFinal = in_array($status, ['approved', 'partially_approved', 'rejected'], true)
            && $awaitingCount === 0;
        $approvedCount = $isFinal
            ? (int) ($reconciliation?->approved_count ?? $approvedQuota)
            : $approvedQuota;
        $rejectedCount = $isFinal
            ? (int) ($reconciliation?->rejected_count ?? max(0, $candidateCount - $approvedQuota))
            : ($status === 'awaiting_reports' ? 0 : max(0, $candidateCount - $approvedQuota));

        return [
            'date' => $date,
            'reconciliation_date' => $date,
            'status' => $status,
            'decision' => $previewStatus ?? $status,
            'preview_status' => $previewStatus ?? $status,
            'is_processed' => $isFinal,
            'candidate_count' => $candidateCount,
            'awaiting_count' => $awaitingCount,
            'awaiting_amount' => $awaitingAmount,
            'candidate_amount' => $awaitingAmount,
            'approved_quota_count' => $approvedQuota,
            'approved_count' => $approvedCount,
            'rejected_count' => $rejectedCount,
            'held_count' => $status === 'awaiting_reports' ? $candidateCount : 0,
            'member_breakdown' => $memberBreakdown,
            'reports_count' => $reportsCount,
            'report_count' => $reportsCount,
            'pool_revenue_idr' => $pool,
            'total_revenue_idr' => $pool,
            'average_revenue_per_click_idr' => $average,
            'average_per_click_idr' => $average,
            'provider_revenue_per_click_idr' => $average,
            'publisher_cap_idr' => $cap,
            'credit_per_click_idr' => $credit,
            'total_credit_idr' => $totalCredit,
            'total_credited_idr' => $totalCredit,
            'valid_threshold_idr' => $target,
            'full_approval_threshold_idr' => $target,
            'partial_divisor_idr' => $this->partialDivisor(),
            'publisher_revenue_share_percent' => $sharePercent ?? $this->settings->decimal('publisher_revenue_share_percent', '70'),
            'include_landing' => $includeLanding,
            'reconciliation_id' => $reconciliation?->public_id,
            'reconciliation_status' => $reconciliation?->status,
        ];
    }

    private function normalizeDate(string $date): string
    {
        $date = trim($date);
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)
            || Carbon::createFromFormat('Y-m-d', $date)?->format('Y-m-d') !== $date) {
            throw ValidationException::withMessages([
                'date' => 'Tanggal harus format YYYY-MM-DD yang valid.',
            ]);
        }

        return $date;
    }

    private function money(mixed $value): string
    {
        return number_format((float) $value, 6, '.', '');
    }
}
