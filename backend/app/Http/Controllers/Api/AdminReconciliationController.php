<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AdRevenueReport;
use App\Models\AuditLog;
use App\Models\EarningRecord;
use App\Models\ProviderApiCredential;
use App\Models\RevenueReconciliation;
use App\Services\Presenter;
use App\Services\RevenueReconciliationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminReconciliationController extends Controller
{
    public function index(RevenueReconciliationService $reconciliation): JsonResponse
    {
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
                'placements' => AdRevenueReport::PLACEMENTS,
                'pool_placements' => AdRevenueReport::POOL_PLACEMENTS,
                'csv_template' => [
                    'columns' => RevenueReconciliationService::CSV_COLUMNS,
                    'header' => implode(',', RevenueReconciliationService::CSV_COLUMNS),
                    'example' => 'adsterra,2026-12-27,flow_total,10000,120,USD,4.50,16000,Contoh laporan agregat',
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
                'rejected' => 'Rekonsiliasi ditolak; kandidat ditandai reconciliation_rejected.',
                'held' => 'Rekonsiliasi ditahan di pita ambang; menunggu keputusan manual admin.',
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
