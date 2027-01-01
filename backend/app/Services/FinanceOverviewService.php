<?php

namespace App\Services;

use App\Models\AdRevenueReport;
use App\Models\EarningRecord;
use App\Models\ProviderPayout;
use App\Models\ShortlinkEvent;
use App\Models\Wallet;
use App\Models\Withdrawal;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;

/**
 * Total kesesuaian trafik dan uang untuk panel admin.
 *
 * Angka dipisah tegas menjadi tiga lapis agar pemilik tidak mencampur
 * pendapatan yang baru dilaporkan penyedia dengan kas yang benar-benar
 * sudah cair:
 *  1. trafik DinozLink (raw/kandidat/terverifikasi/ditolak/invalid),
 *  2. pendapatan yang dilaporkan penyedia (belum tentu cair), dan
 *  3. payout penyedia yang sudah diterima vs kewajiban ke member.
 *
 * Filter tanggal berlaku untuk trafik, laporan, payout diterima, dan
 * withdrawal member yang dibayar pada rentang itu. Saldo wallet adalah
 * snapshot kewajiban saat ini, karena saldo tidak punya tanggal.
 */
class FinanceOverviewService
{
    public const PROVIDERS = ['monetag', 'hilltopads', 'adsterra'];

    public const PROVIDER_LABELS = [
        'monetag' => 'Monetag',
        'hilltopads' => 'HilltopAds',
        'adsterra' => 'Adsterra',
    ];

    private const WAITING_WITHDRAWAL_STATUSES = ['pending', 'approved', 'processing'];

    public function __construct(private readonly SettingsService $settings) {}

    /**
     * @return array{start: string, end: string}
     */
    public function resolveRange(?string $start, ?string $end): array
    {
        $today = Carbon::now((string) config('app.timezone', 'UTC'))->startOfDay();
        $endDate = $end ? $this->parseDate($end, 'finance_end') : $today->copy();
        $startDate = $start ? $this->parseDate($start, 'finance_start') : $endDate->copy()->subDays(29);

        if ($startDate->gt($endDate)) {
            throw ValidationException::withMessages([
                'finance_start' => 'Tanggal awal tidak boleh setelah tanggal akhir.',
            ]);
        }
        if ($startDate->diffInDays($endDate) > 365) {
            throw ValidationException::withMessages([
                'finance_start' => 'Rentang dashboard keuangan maksimal 366 hari.',
            ]);
        }

        return [
            'start' => $startDate->toDateString(),
            'end' => $endDate->toDateString(),
        ];
    }

    public function overview(string $start, string $end): array
    {
        $includeLanding = $this->settings->get('reconciliation_include_landing', '0') === '1';
        $poolPlacements = AdRevenueReport::POOL_PLACEMENTS;
        if ($includeLanding) {
            $poolPlacements[] = 'landing';
        }

        $traffic = $this->traffic($start, $end);
        $reports = AdRevenueReport::query()
            ->where('status', 'active')
            ->whereBetween('report_date', [$start, $end])
            ->get();
        $poolReports = $reports->whereIn('placement', $poolPlacements);
        $landingReports = $reports->where('placement', 'landing');

        $reportedTotal = $this->sumMoney($reports->pluck('revenue_idr'));
        $reportedPool = $this->sumMoney($poolReports->pluck('revenue_idr'));
        $reportedLanding = $this->sumMoney($landingReports->pluck('revenue_idr'));
        $impressions = (int) $reports->sum('impressions');
        $providerClicks = (int) $reports->sum('provider_clicks');

        $memberEarningCredited = $this->money(EarningRecord::query()
            ->whereBetween('reconciliation_date', [$start, $end])
            ->whereIn('status', ['estimated', 'confirmed'])
            ->sum('amount'));

        $payoutsInRange = ProviderPayout::query()
            ->whereBetween('received_date', [$start, $end])
            ->get();
        $payoutReceivedRange = $this->sumMoney($payoutsInRange->pluck('amount_idr'));
        $payoutReceivedAllTime = $this->money(ProviderPayout::query()->sum('amount_idr'));
        $reportedAllTime = $this->money(AdRevenueReport::query()
            ->where('status', 'active')->sum('revenue_idr'));

        $walletPending = $this->money(Wallet::query()->sum('pending_balance'));
        $walletAvailable = $this->money(Wallet::query()->sum('available_balance'));
        $walletReserved = $this->money(Wallet::query()->sum('reserved_balance'));
        $totalObligation = $this->add($walletPending, $walletAvailable, $walletReserved);

        $withdrawalWaiting = $this->money(Withdrawal::query()
            ->whereIn('status', self::WAITING_WITHDRAWAL_STATUSES)->sum('amount'));
        $withdrawalWaitingNet = $this->money(Withdrawal::query()
            ->whereIn('status', self::WAITING_WITHDRAWAL_STATUSES)->sum('net_amount'));
        $memberPaidRange = $this->money(Withdrawal::query()
            ->where('status', 'paid')
            ->whereBetween('paid_at', [$start.' 00:00:00', $end.' 23:59:59'])
            ->sum('net_amount'));
        $memberPaidAllTime = $this->money(Withdrawal::query()
            ->where('status', 'paid')->sum('net_amount'));

        $cashNeededAllTime = bcadd($totalObligation, $memberPaidAllTime, 6);
        $cashShortfall = bccomp($cashNeededAllTime, $payoutReceivedAllTime, 6) > 0
            ? bcsub($cashNeededAllTime, $payoutReceivedAllTime, 6)
            : '0.000000';
        $coverageRatio = bccomp($cashNeededAllTime, '0', 6) > 0
            ? bcdiv($payoutReceivedAllTime, $cashNeededAllTime, 6)
            : null;

        $revenuePerCandidate = $traffic['candidate_clicks'] > 0
            ? bcdiv($reportedPool, (string) $traffic['candidate_clicks'], 6)
            : '0.000000';
        $revenuePerVerified = $traffic['verified_clicks'] > 0
            ? bcdiv($reportedPool, (string) $traffic['verified_clicks'], 6)
            : '0.000000';
        $validThreshold = $this->settings->decimal('reconciliation_valid_threshold_idr', '35');
        $partialDivisor = $this->settings->decimal('reconciliation_partial_divisor_idr', '70');
        $planScenario = '97.000000';

        $warnings = [];
        if (bccomp($cashShortfall, '0', 6) > 0) {
            $warnings[] = [
                'code' => 'cash_shortfall',
                'level' => 'warning',
                'message' => 'Kas payout yang sudah diterima belum menutup kewajiban member saat ini ditambah withdrawal yang sudah dibayar. Selisihnya perlu modal talangan sampai payout penyedia berikutnya cair.',
                'amount_idr' => $cashShortfall,
            ];
        }
        if (bccomp($reportedPool, $memberEarningCredited, 6) < 0
            && bccomp($memberEarningCredited, '0', 6) > 0) {
            $warnings[] = [
                'code' => 'reported_below_member_cost',
                'level' => 'danger',
                'message' => 'Pendapatan pool yang dilaporkan pada rentang ini lebih kecil dari earning member yang dikreditkan. Periksa laporan, ambang, dan tarif member sebelum periode berikutnya diproses.',
                'amount_idr' => bcsub($memberEarningCredited, $reportedPool, 6),
            ];
        }
        if ($traffic['candidate_clicks'] > 0 && $poolReports->isEmpty()) {
            $warnings[] = [
                'code' => 'candidate_without_report',
                'level' => 'info',
                'message' => 'Ada klik kandidat tetapi belum ada laporan pendapatan pool pada rentang ini, jadi kesesuaian trafik belum bisa dinilai.',
                'amount_idr' => '0.000000',
            ];
        } elseif ($traffic['candidate_clicks'] > 0
            && bccomp($reportedPool, '0', 6) > 0
            && bccomp($revenuePerCandidate, $validThreshold, 6) <= 0) {
            $warnings[] = [
                'code' => 'below_valid_threshold',
                'level' => 'warning',
                'message' => 'Rata-rata pendapatan pool per klik kandidat tidak di atas Rp35, jadi periode diproses dengan kuota persetujuan sebagian proporsional floor(total pool / Rp70), minimal 1 klik selama pool positif.',
                'amount_idr' => bcsub($validThreshold, $revenuePerCandidate, 6),
            ];
        }

        return [
            'range' => ['start' => $start, 'end' => $end],
            'include_landing_in_pool' => $includeLanding,
            'traffic' => [
                ...$traffic,
                'provider_impressions' => $impressions,
                'provider_clicks' => $providerClicks,
                'candidate_ratio' => $traffic['raw_visits'] > 0
                    ? bcdiv((string) $traffic['candidate_clicks'], (string) $traffic['raw_visits'], 6)
                    : null,
                'verified_ratio' => $traffic['candidate_clicks'] > 0
                    ? bcdiv((string) $traffic['verified_clicks'], (string) $traffic['candidate_clicks'], 6)
                    : null,
            ],
            'revenue' => [
                'reported_total_idr' => $reportedTotal,
                'reported_pool_idr' => $reportedPool,
                'reported_landing_idr' => $reportedLanding,
                'reported_all_time_idr' => $reportedAllTime,
                'per_candidate_click_idr' => $revenuePerCandidate,
                'per_verified_click_idr' => $revenuePerVerified,
                'valid_threshold_idr' => $validThreshold,
                'full_approval_threshold_idr' => $validThreshold,
                'partial_divisor_idr' => $partialDivisor,
                'approval_rule' => 'average_above_35_all_approved_otherwise_floor_pool_divided_by_70',
                'plan_scenario_per_click_idr' => $planScenario,
                'plan_status' => $this->planStatus(
                    $traffic['candidate_clicks'],
                    $poolReports->count(),
                    $revenuePerCandidate,
                    $validThreshold,
                    $planScenario,
                ),
                'member_earning_credited_idr' => $memberEarningCredited,
                'owner_margin_reported_idr' => bcsub($reportedPool, $memberEarningCredited, 6),
                'owner_margin_per_verified_click_idr' => $traffic['verified_clicks'] > 0
                    ? bcdiv(bcsub($reportedPool, $memberEarningCredited, 6), (string) $traffic['verified_clicks'], 6)
                    : '0.000000',
            ],
            'member_obligation' => [
                'earning_pending_idr' => $walletPending,
                'available_confirmed_idr' => $walletAvailable,
                'reserved_idr' => $walletReserved,
                'withdrawal_waiting_idr' => $withdrawalWaiting,
                'withdrawal_waiting_net_idr' => $withdrawalWaitingNet,
                'paid_in_range_idr' => $memberPaidRange,
                'paid_all_time_idr' => $memberPaidAllTime,
                'total_obligation_idr' => $totalObligation,
                'note' => 'Total kewajiban = saldo pending + tersedia + tereservasi saat ini. Withdrawal menunggu adalah bagian dari saldo tereservasi, jadi tidak ditambahkan dua kali.',
            ],
            'provider_cash' => [
                'payout_received_range_idr' => $payoutReceivedRange,
                'payout_received_all_time_idr' => $payoutReceivedAllTime,
                'unpaid_reported_all_time_idr' => bcsub($reportedAllTime, $payoutReceivedAllTime, 6),
                'cash_margin_range_idr' => bcsub($payoutReceivedRange, $memberPaidRange, 6),
                'cash_needed_all_time_idr' => $cashNeededAllTime,
                'cash_shortfall_idr' => $cashShortfall,
                'cash_coverage_ratio' => $coverageRatio,
            ],
            'providers' => $this->providerTotals($start, $end),
            'daily' => $this->daily($start, $end, $poolPlacements, $validThreshold),
            'warnings' => $warnings,
        ];
    }

    private function traffic(string $start, string $end): array
    {
        $counts = ShortlinkEvent::query()
            ->whereBetween('created_at', [$start.' 00:00:00', $end.' 23:59:59'])
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        return [
            'raw_visits' => (int) ($counts['raw_visit'] ?? 0),
            'candidate_clicks' => (int) ($counts['candidate_click'] ?? 0),
            // billable_event adalah penanda klik terverifikasi; valid_click
            // adalah event pendampingnya dan tidak dihitung lagi.
            'verified_clicks' => (int) ($counts['billable_event'] ?? 0),
            'rejected_clicks' => (int) EarningRecord::query()
                ->whereBetween('reconciliation_date', [$start, $end])
                ->where('status', 'reconciliation_rejected')->count(),
            'invalid_clicks' => (int) ($counts['invalid_click'] ?? 0),
            'awaiting_clicks' => (int) EarningRecord::query()
                ->whereBetween('reconciliation_date', [$start, $end])
                ->where('status', 'awaiting_reconciliation')->count(),
        ];
    }

    private function providerTotals(string $start, string $end): array
    {
        $platforms = collect(self::PROVIDERS)
            ->merge(AdRevenueReport::query()->distinct()->pluck('platform'))
            ->merge(ProviderPayout::query()->distinct()->pluck('platform'))
            ->map(fn ($platform): string => strtolower(trim((string) $platform)))
            ->filter()
            ->unique()
            ->values();

        return $platforms->map(function (string $platform) use ($start, $end): array {
            $reports = AdRevenueReport::query()
                ->where('status', 'active')->where('platform', $platform);
            $reportedRange = $this->money((clone $reports)
                ->whereBetween('report_date', [$start, $end])->sum('revenue_idr'));
            $reportedAllTime = $this->money((clone $reports)->sum('revenue_idr'));
            $payoutRange = $this->money(ProviderPayout::query()
                ->where('platform', $platform)
                ->whereBetween('received_date', [$start, $end])->sum('amount_idr'));
            $payoutAllTime = $this->money(ProviderPayout::query()
                ->where('platform', $platform)->sum('amount_idr'));

            return [
                'platform' => $platform,
                'label' => self::PROVIDER_LABELS[$platform] ?? ucfirst($platform),
                'reporting_mode' => $platform === 'monetag' ? 'manual_csv' : 'api_not_connected',
                'reporting_label' => $platform === 'monetag'
                    ? 'Manual/CSV'
                    : 'API belum terhubung',
                'reported_range_idr' => $reportedRange,
                'reported_all_time_idr' => $reportedAllTime,
                'payout_received_range_idr' => $payoutRange,
                'payout_received_all_time_idr' => $payoutAllTime,
                'unpaid_reported_all_time_idr' => bcsub($reportedAllTime, $payoutAllTime, 6),
                'impressions_range' => (int) (clone $reports)
                    ->whereBetween('report_date', [$start, $end])->sum('impressions'),
                'provider_clicks_range' => (int) (clone $reports)
                    ->whereBetween('report_date', [$start, $end])->sum('provider_clicks'),
            ];
        })->all();
    }

    private function daily(
        string $start,
        string $end,
        array $poolPlacements,
        string $validThreshold,
    ): array {
        $rows = [];
        $date = Carbon::createFromFormat('Y-m-d', $start)->startOfDay();
        $last = Carbon::createFromFormat('Y-m-d', $end)->startOfDay();

        while ($date->lte($last)) {
            $day = $date->toDateString();
            $counts = ShortlinkEvent::query()
                ->whereBetween('created_at', [$day.' 00:00:00', $day.' 23:59:59'])
                ->selectRaw('status, COUNT(*) as total')
                ->groupBy('status')
                ->pluck('total', 'status');
            $candidate = (int) ($counts['candidate_click'] ?? 0);
            $verified = (int) ($counts['billable_event'] ?? 0);
            $rejected = (int) EarningRecord::query()
                ->whereDate('reconciliation_date', $day)
                ->where('status', 'reconciliation_rejected')->count();
            $reports = AdRevenueReport::query()
                ->where('status', 'active')
                ->whereDate('report_date', $day)
                ->whereIn('placement', $poolPlacements);
            $reportCount = (clone $reports)->count();
            $revenue = $this->money((clone $reports)->sum('revenue_idr'));
            $memberEarning = $this->money(EarningRecord::query()
                ->whereDate('reconciliation_date', $day)
                ->whereIn('status', ['estimated', 'confirmed'])->sum('amount'));
            $average = $candidate > 0 ? bcdiv($revenue, (string) $candidate, 6) : '0.000000';

            $rows[] = [
                'date' => $day,
                'raw_visits' => (int) ($counts['raw_visit'] ?? 0),
                'candidate_clicks' => $candidate,
                'verified_clicks' => $verified,
                'rejected_clicks' => $rejected,
                'invalid_clicks' => (int) ($counts['invalid_click'] ?? 0),
                'reports_count' => $reportCount,
                'revenue_pool_idr' => $revenue,
                'average_per_candidate_idr' => $average,
                'member_earning_idr' => $memberEarning,
                'owner_margin_idr' => bcsub($revenue, $memberEarning, 6),
                'threshold_status' => $this->planStatus(
                    $candidate,
                    $reportCount,
                    $average,
                    $validThreshold,
                    '97.000000',
                ),
            ];
            $date->addDay();
        }

        return array_reverse($rows);
    }

    private function planStatus(
        int $candidateClicks,
        int $reportCount,
        string $average,
        string $validThreshold,
        string $planScenario,
    ): string {
        if ($candidateClicks === 0 && $reportCount === 0) {
            return 'no_data';
        }
        if ($candidateClicks === 0) {
            return 'revenue_without_candidate';
        }
        if ($reportCount === 0) {
            return 'awaiting_report';
        }
        if (bccomp($average, $planScenario, 6) >= 0) {
            return 'at_or_above_plan';
        }
        if (bccomp($average, $validThreshold, 6) > 0) {
            return 'above_threshold_below_plan';
        }
        if (bccomp($average, '0', 6) > 0) {
            return 'partial_proportional';
        }

        return 'zero_pool';
    }

    private function parseDate(string $value, string $field): Carbon
    {
        $value = trim($value);
        $date = Carbon::createFromFormat('Y-m-d', $value);
        if (! preg_match('/^\d{4}-\d{2}-\d{2}$/', $value)
            || ! $date || $date->format('Y-m-d') !== $value) {
            throw ValidationException::withMessages([
                $field => 'Tanggal harus format YYYY-MM-DD yang valid.',
            ]);
        }

        return $date->startOfDay();
    }

    private function sumMoney(iterable $values): string
    {
        $total = '0.000000';
        foreach ($values as $value) {
            $total = bcadd($total, $this->money($value), 6);
        }

        return $total;
    }

    private function add(string ...$values): string
    {
        return $this->sumMoney($values);
    }

    private function money(mixed $value): string
    {
        return number_format((float) $value, 6, '.', '');
    }
}
