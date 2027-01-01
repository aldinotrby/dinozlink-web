<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AdRevenueReport;
use App\Models\AuditLog;
use App\Models\EarningRecord;
use App\Models\ProviderApiCredential;
use App\Models\ProviderPayout;
use App\Models\RevenueReconciliation;
use App\Services\FinanceOverviewService;
use App\Services\Presenter;
use App\Services\RevenueReconciliationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminReconciliationController extends Controller
{
    public function index(
        Request $request,
        RevenueReconciliationService $reconciliation,
        FinanceOverviewService $finance,
    ): JsonResponse {
        $range = $finance->resolveRange(
            $request->query('finance_start'),
            $request->query('finance_end'),
        );
        $awaiting = EarningRecord::query()->where('status', 'awaiting_reconciliation');
        $rejected = EarningRecord::query()->where('status', 'reconciliation_rejected');

        $credentials = ProviderApiCredential::query()->get()->keyBy('platform');
        $platforms = collect(ProviderApiCredential::KNOWN_PLATFORMS)
            ->merge($credentials->keys())
            ->unique()
            ->values();

        return response()->json([
            'success' => true,
            'data' => [
                'settings' => $reconciliation->settingsSnapshot(),
                'summary' => [
                    'candidate_count' => (clone $awaiting)->count(),
                    'candidate_amount' => Presenter::money((clone $awaiting)->sum('amount')),
                    'awaiting_reconciliation_count' => (clone $awaiting)->count(),
                    'awaiting_reconciliation_amount' => Presenter::money((clone $awaiting)->sum('amount')),
                    'reconciliation_rejected_count' => (clone $rejected)->count(),
                    'reconciliation_rejected_amount' => Presenter::money((clone $rejected)->sum('amount')),
                    'reports_count' => AdRevenueReport::query()->where('status', 'active')->count(),
                    'api_status' => 'api_not_connected',
                ],
                'periods' => $reconciliation->periods(),
                'reports' => AdRevenueReport::query()
                    ->orderByDesc('report_date')->latest('id')->limit(50)->get()
                    ->map(fn (AdRevenueReport $report) => Presenter::adRevenueReport($report))->values(),
                'reconciliations' => RevenueReconciliation::query()
                    ->orderByDesc('reconciliation_date')->limit(50)->get()
                    ->map(fn (RevenueReconciliation $r) => Presenter::revenueReconciliation($r))->values(),
                'credentials' => $platforms
                    ->map(fn (string $platform) => Presenter::providerCredential($platform, $credentials->get($platform)))
                    ->values(),
                'finance' => $finance->overview($range['start'], $range['end']),
                'providers' => collect(FinanceOverviewService::PROVIDERS)
                    ->map(fn (string $platform): array => [
                        'platform' => $platform,
                        'label' => FinanceOverviewService::PROVIDER_LABELS[$platform],
                        'reporting_mode' => $platform === 'monetag' ? 'manual_csv' : 'api_not_connected',
                        'reporting_label' => $platform === 'monetag' ? 'Manual/CSV' : 'API belum terhubung',
                    ])->values(),
                'payouts' => ProviderPayout::query()
                    ->orderByDesc('received_date')->latest('id')->limit(100)->get()
                    ->map(fn (ProviderPayout $payout) => Presenter::providerPayout($payout))->values(),
                'placements' => AdRevenueReport::PLACEMENTS,
                'pool_placements' => AdRevenueReport::POOL_PLACEMENTS,
                'csv_template' => [
                    'columns' => RevenueReconciliationService::CSV_COLUMNS,
                    'header' => implode(',', RevenueReconciliationService::CSV_COLUMNS),
                    'example' => "monetag,2026-12-27,flow_total,10000,120,USD,4.50,16000,Contoh Monetag\nhilltopads,2026-12-27,flow_total,9000,100,USD,3.75,16000,Contoh HilltopAds\nadsterra,2026-12-27,flow_total,11000,130,USD,5.25,16000,Contoh Adsterra",
                ],
            ],
        ]);
    }

    public function storeReport(Request $request, RevenueReconciliationService $reconciliation): JsonResponse
    {
        $data = $request->validate([
            'platform' => ['required', 'string', 'max:80'],
            'report_date' => ['required', 'date_format:Y-m-d'],
            'placement' => ['required', Rule::in(AdRevenueReport::PLACEMENTS)],
            'impressions' => ['sometimes', 'integer', 'min:0'],
            'provider_clicks' => ['sometimes', 'integer', 'min:0'],
            'currency' => ['sometimes', 'string', 'size:3'],
            'revenue_amount' => ['required', 'numeric', 'min:0'],
            'exchange_rate_idr' => ['sometimes', 'nullable', 'numeric', 'gt:0'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:2000'],
        ]);

        $attributes = $reconciliation->validateReportAttributes($data, $message);
        if ($attributes === null) {
            throw ValidationException::withMessages(['report' => $message]);
        }

        $fingerprint = AdRevenueReport::fingerprintFor($attributes);
        if (AdRevenueReport::query()->where('fingerprint', $fingerprint)->exists()) {
            throw ValidationException::withMessages([
                'report' => 'Laporan yang sama persis sudah tercatat (duplikat fingerprint).',
            ]);
        }

        $report = AdRevenueReport::query()->create([
            ...$attributes,
            'source' => 'manual',
            'status' => 'active',
            'fingerprint' => $fingerprint,
            'created_by' => $request->user()->id,
        ]);
        $this->audit($request, 'reconciliation.report_created', $report, null, [
            'platform' => $report->platform,
            'report_date' => $report->report_date->toDateString(),
            'placement' => $report->placement,
            'revenue_idr' => (string) $report->revenue_idr,
            'source' => 'manual',
        ]);

        return response()->json([
            'success' => true,
            'data' => Presenter::adRevenueReport($report),
            'message' => 'Laporan pendapatan provider tercatat.',
        ], 201);
    }

    public function importReports(Request $request, RevenueReconciliationService $reconciliation): JsonResponse
    {
        $data = $request->validate([
            'csv' => ['required', 'string', 'max:1048576'],
        ]);

        $result = $reconciliation->importCsv($data['csv'], $request->user());
        $this->audit($request, 'reconciliation.reports_imported', null, null, [
            'imported' => $result['imported'],
            'skipped_duplicates' => $result['skipped_duplicates'],
            'skipped_invalid' => $result['skipped_invalid'],
        ]);

        return response()->json([
            'success' => true,
            'data' => $result,
            'message' => "Impor CSV selesai: {$result['imported']} laporan masuk, "
                ."{$result['skipped_duplicates']} duplikat dilewati, "
                ."{$result['skipped_invalid']} baris tidak valid dilewati.",
        ]);
    }

    public function process(Request $request, RevenueReconciliationService $reconciliation): JsonResponse
    {
        $data = $request->validate([
            'date' => ['required', 'date_format:Y-m-d'],
            'decision' => ['sometimes', 'nullable', Rule::in(['approve', 'reject', 'approved', 'rejected'])],
            'include_landing' => ['sometimes', 'boolean'],
        ]);

        $result = $reconciliation->process(
            $data['date'],
            $data['decision'] ?? null,
            $request->user(),
            array_key_exists('include_landing', $data) ? (bool) $data['include_landing'] : null,
        );
        $this->audit($request, 'reconciliation.processed', $result, null, [
            'reconciliation_date' => $result->reconciliation_date->toDateString(),
            'status' => $result->status,
            'candidate_count' => (int) $result->candidate_count,
            'approved_count' => (int) $result->approved_count,
            'rejected_count' => (int) $result->rejected_count,
            'held_count' => (int) $result->held_count,
            'pool_revenue_idr' => (string) $result->pool_revenue_idr,
            'average_revenue_per_click_idr' => (string) $result->average_revenue_per_click_idr,
            'manual_decision' => $result->manual_decision,
        ]);

        return response()->json([
            'success' => true,
            'data' => [
                ...Presenter::revenueReconciliation($result),
                'preview' => $reconciliation->preview($data['date']),
            ],
            'message' => match ($result->status) {
                'approved' => 'Rekonsiliasi disetujui; kredit pending masuk wallet publisher.',
                'rejected' => 'Pool pendapatan nol; tidak ada klik yang dapat disetujui pada periode ini.',
                'partially_approved' => 'Rekonsiliasi disetujui sebagian secara proporsional; klik dalam kuota dikreditkan ke saldo pending member.',
                default => 'Belum ada laporan provider untuk tanggal ini; kandidat tetap menunggu.',
            },
        ]);
    }

    public function reverse(Request $request, string $publicId, RevenueReconciliationService $reconciliation): JsonResponse
    {
        $record = RevenueReconciliation::query()->where('public_id', $publicId)->firstOrFail();
        $old = ['status' => $record->status];
        $result = $reconciliation->reverse($record, $request->user());
        $this->audit($request, 'reconciliation.reversed', $result, $old, [
            'reconciliation_date' => $result->reconciliation_date->toDateString(),
            'status' => $result->status,
        ]);

        return response()->json([
            'success' => true,
            'data' => Presenter::revenueReconciliation($result),
            'message' => 'Rekonsiliasi dibalik; earning kembali menunggu rekonsiliasi.',
        ]);
    }

    public function storePayout(Request $request): JsonResponse
    {
        $data = $this->validatePayout($request);
        $payout = ProviderPayout::query()->create([
            ...$data,
            'created_by' => $request->user()->id,
            'updated_by' => $request->user()->id,
        ]);
        $this->audit($request, 'reconciliation.payout_created', $payout, null, $this->payoutAuditValues($payout));

        return response()->json([
            'success' => true,
            'data' => Presenter::providerPayout($payout),
            'message' => 'Payout penyedia yang sudah diterima tercatat.',
        ], 201);
    }

    public function updatePayout(Request $request, string $publicId): JsonResponse
    {
        $payout = ProviderPayout::query()->where('public_id', $publicId)->firstOrFail();
        $old = $this->payoutAuditValues($payout);
        $data = $this->validatePayout($request);
        $payout->forceFill([
            ...$data,
            'updated_by' => $request->user()->id,
        ])->save();
        $this->audit($request, 'reconciliation.payout_updated', $payout, $old, $this->payoutAuditValues($payout->fresh()));

        return response()->json([
            'success' => true,
            'data' => Presenter::providerPayout($payout->fresh()),
            'message' => 'Catatan payout penyedia diperbarui.',
        ]);
    }

    public function destroyPayout(Request $request, string $publicId): JsonResponse
    {
        $payout = ProviderPayout::query()->where('public_id', $publicId)->firstOrFail();
        $old = $this->payoutAuditValues($payout);
        $payout->delete();
        $this->audit($request, 'reconciliation.payout_deleted', $payout, $old, null);

        return response()->json([
            'success' => true,
            'data' => ['id' => $publicId],
            'message' => 'Catatan payout penyedia dihapus.',
        ]);
    }

    private function validatePayout(Request $request): array
    {
        $data = $request->validate([
            'platform' => ['required', 'string', 'max:80'],
            'received_date' => ['required', 'date_format:Y-m-d'],
            'currency' => ['sometimes', 'string', 'size:3'],
            'amount' => ['required', 'numeric', 'min:0'],
            'exchange_rate_idr' => ['sometimes', 'nullable', 'numeric', 'gt:0'],
            'method' => ['sometimes', 'nullable', 'string', 'max:80'],
            'period_start' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'period_end' => ['sometimes', 'nullable', 'date_format:Y-m-d'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:2000'],
        ]);

        $platform = strtolower(trim($data['platform']));
        if ($platform === '') {
            throw ValidationException::withMessages(['platform' => 'Platform wajib diisi.']);
        }
        $currency = strtoupper(trim((string) ($data['currency'] ?? 'IDR'))) ?: 'IDR';
        if (! preg_match('/^[A-Z]{3}$/', $currency)) {
            throw ValidationException::withMessages(['currency' => 'Mata uang harus kode 3 huruf.']);
        }
        $exchange = $data['exchange_rate_idr'] ?? null;
        if ($exchange === null || $exchange === '') {
            if ($currency !== 'IDR') {
                throw ValidationException::withMessages([
                    'exchange_rate_idr' => 'Kurs ke IDR wajib diisi untuk mata uang selain IDR.',
                ]);
            }
            $exchange = 1;
        }
        if (! empty($data['period_start']) && ! empty($data['period_end'])
            && $data['period_start'] > $data['period_end']) {
            throw ValidationException::withMessages([
                'period_end' => 'Akhir periode tidak boleh sebelum awal periode.',
            ]);
        }

        return [
            'platform' => $platform,
            'received_date' => $data['received_date'],
            'currency' => $currency,
            'amount' => number_format((float) $data['amount'], 6, '.', ''),
            'exchange_rate_idr' => number_format((float) $exchange, 6, '.', ''),
            'method' => isset($data['method']) ? trim((string) $data['method']) ?: null : null,
            'period_start' => $data['period_start'] ?? null,
            'period_end' => $data['period_end'] ?? null,
            'notes' => isset($data['notes']) ? trim((string) $data['notes']) ?: null : null,
        ];
    }

    private function payoutAuditValues(ProviderPayout $payout): array
    {
        return [
            'platform' => $payout->platform,
            'received_date' => $payout->received_date?->toDateString(),
            'currency' => $payout->currency,
            'amount' => (string) $payout->amount,
            'exchange_rate_idr' => (string) $payout->exchange_rate_idr,
            'amount_idr' => (string) $payout->amount_idr,
            'method' => $payout->method,
            'period_start' => $payout->period_start?->toDateString(),
            'period_end' => $payout->period_end?->toDateString(),
        ];
    }

    /**
     * Simpan kunci API provider (terenkripsi) untuk adapter masa depan.
     * Respons tidak pernah mengembalikan kunci, dan status tetap
     * api_not_connected: menyimpan kunci bukan bukti koneksi.
     */
    public function updateCredentials(Request $request): JsonResponse
    {
        $data = $request->validate([
            'platform' => ['required', 'string', 'max:80'],
            'api_key' => ['sometimes', 'nullable', 'string', 'max:1000'],
        ]);
        $platform = strtolower(trim($data['platform']));

        $credential = ProviderApiCredential::query()->firstOrNew(['platform' => $platform]);
        $isNew = ! $credential->exists;
        if (array_key_exists('api_key', $data) && filled($data['api_key'])) {
            $credential->api_key = $data['api_key'];
        }
        $credential->status = 'api_not_connected';
        if ($isNew) {
            $credential->created_by = $request->user()->id;
        }
        $credential->updated_by = $request->user()->id;
        $credential->save();

        // Audit tanpa kunci: hanya platform dan ada/tidaknya kunci.
        $this->audit($request, 'reconciliation.credentials_updated', $credential, null, [
            'platform' => $platform,
            'has_api_key' => $credential->hasApiKey(),
            'status' => 'api_not_connected',
        ]);

        return response()->json([
            'success' => true,
            'data' => Presenter::providerCredential($platform, $credential->fresh()),
            'message' => 'Kredensial tersimpan terenkripsi. API provider belum terhubung.',
        ]);
    }

    private function audit(Request $request, string $action, mixed $target, ?array $old, ?array $new): void
    {
        AuditLog::query()->create([
            'actor_id' => $request->user()?->id,
            'action' => $action,
            'target_type' => $target ? $target::class : null,
            'target_id' => $target?->id,
            'old_values' => $old,
            'new_values' => $new,
            'ip_hash' => hash_hmac('sha256', (string) $request->ip(), (string) config('dinozlink.visitor_hash_key')),
        ]);
    }
}
