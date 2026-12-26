<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AbuseReport;
use App\Models\AuditLog;
use App\Models\EarningRecord;
use App\Models\Shortlink;
use App\Models\ShortlinkEvent;
use App\Models\User;
use App\Models\Withdrawal;
use App\Services\EarningService;
use App\Services\Presenter;
use App\Services\SettingsService;
use App\Services\WalletService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminController extends Controller
{
    public function overview(SettingsService $settings): JsonResponse
    {
        $counts = ShortlinkEvent::query()->selectRaw('status, COUNT(*) as total')->groupBy('status')->pluck('total', 'status');

        return response()->json([
            'success' => true,
            'data' => [
                'summary' => [
                    'total_users' => User::query()->count(),
                    'active_users' => User::query()->where('status', 'active')->count(),
                    'suspended_users' => User::query()->where('status', 'suspended')->count(),
                    'total_links' => Shortlink::query()->count(),
                    'raw_visits' => (int) ($counts['raw_visit'] ?? 0),
                    'valid_clicks' => (int) ($counts['valid_click'] ?? 0),
                    'invalid_clicks' => (int) ($counts['invalid_click'] ?? 0),
                    'billable_events' => (int) ($counts['billable_event'] ?? 0),
                    'estimated_earnings' => Presenter::money(EarningRecord::query()->where('status', 'estimated')->sum('amount')),
                    'estimated_earnings_count' => EarningRecord::query()->where('status', 'estimated')->count(),
                    'confirmed_earnings' => Presenter::money(EarningRecord::query()->where('status', 'confirmed')->sum('amount')),
                    'pending_withdrawals' => Withdrawal::query()->whereIn('status', ['pending', 'approved', 'processing'])->count(),
                    'paid_withdrawals_amount' => Presenter::money(Withdrawal::query()->where('status', 'paid')->sum('net_amount')),
                    'open_abuse_reports' => AbuseReport::query()->whereIn('status', ['open', 'reviewing'])->count(),
                ],
                'settings' => $settings->all(),
            ],
        ]);
    }

    public function users(Request $request): JsonResponse
    {
        $query = User::query()->latest();
        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(fn ($q) => $q->where('name', 'like', '%'.$search.'%')->orWhere('email', 'like', '%'.$search.'%'));
        }
        $users = $query->paginate(20);

        return response()->json([
            'success' => true,
            'data' => collect($users->items())->map(fn (User $user) => Presenter::user($user))->values(),
            'meta' => ['current_page' => $users->currentPage(), 'last_page' => $users->lastPage(), 'total' => $users->total()],
        ]);
    }

    public function updateUserStatus(Request $request, string $publicId): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['active', 'suspended'])],
            'reason' => ['nullable', 'string', 'max:500'],
        ]);
        $user = User::query()->where('public_id', $publicId)->firstOrFail();
        if ($user->id === $request->user()->id && $data['status'] === 'suspended') {
            throw ValidationException::withMessages(['status' => 'Anda tidak dapat menangguhkan akun sendiri.']);
        }
        if ($user->isAdmin() && $data['status'] === 'suspended') {
            throw ValidationException::withMessages(['status' => 'Akun admin tidak dapat ditangguhkan dari panel MVP.']);
        }

        $old = ['status' => $user->status, 'suspended_reason' => $user->suspended_reason];
        $user->forceFill([
            'status' => $data['status'],
            'suspended_reason' => $data['status'] === 'suspended' ? ($data['reason'] ?? null) : null,
        ])->save();
        $this->audit($request, 'user.status_updated', $user, $old, ['status' => $user->status, 'reason' => $data['reason'] ?? null]);

        return response()->json(['success' => true, 'data' => Presenter::user($user), 'message' => 'Status pengguna diperbarui.']);
    }

    public function links(Request $request): JsonResponse
    {
        $query = Shortlink::query()->with('user')->latest();
        if ($search = trim((string) $request->query('search', ''))) {
            $query->where(fn ($q) => $q->where('code', 'like', '%'.$search.'%')
                ->orWhere('destination_url', 'like', '%'.$search.'%')
                ->orWhere('title', 'like', '%'.$search.'%'));
        }
        $links = $query->paginate(20);

        return response()->json([
            'success' => true,
            'data' => collect($links->items())->map(fn (Shortlink $link) => Presenter::shortlink($link, true))->values(),
            'meta' => ['current_page' => $links->currentPage(), 'last_page' => $links->lastPage(), 'total' => $links->total()],
        ]);
    }

    public function updateLinkStatus(Request $request, string $publicId): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['active', 'disabled', 'flagged'])],
        ]);
        $link = Shortlink::query()->with('user')->where('public_id', $publicId)->firstOrFail();
        $old = ['status' => $link->status];
        $link->forceFill(['status' => $data['status']])->save();
        $this->audit($request, 'shortlink.status_updated', $link, $old, ['status' => $link->status]);

        return response()->json(['success' => true, 'data' => Presenter::shortlink($link, true), 'message' => 'Status shortlink diperbarui.']);
    }

    public function withdrawals(Request $request): JsonResponse
    {
        $query = Withdrawal::query()->with('user')->latest();
        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }
        $withdrawals = $query->paginate(20);

        return response()->json([
            'success' => true,
            'data' => collect($withdrawals->items())->map(fn (Withdrawal $w) => Presenter::withdrawal($w, true))->values(),
            'meta' => ['current_page' => $withdrawals->currentPage(), 'last_page' => $withdrawals->lastPage(), 'total' => $withdrawals->total()],
        ]);
    }

    public function updateWithdrawal(Request $request, string $publicId, WalletService $wallets): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['approved', 'processing', 'paid', 'rejected', 'failed'])],
            'admin_notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $withdrawal = Withdrawal::query()->with('user')->where('public_id', $publicId)->firstOrFail();
        $target = $data['status'];

        $withdrawal = DB::transaction(function () use ($request, $withdrawal, $target, $data, $wallets): Withdrawal {
            $locked = Withdrawal::query()->with('user')->whereKey($withdrawal->id)->lockForUpdate()->firstOrFail();
            $allowed = [
                'pending' => ['approved', 'rejected'],
                'approved' => ['processing', 'paid', 'rejected', 'failed'],
                'processing' => ['paid', 'failed'],
                'paid' => [],
                'rejected' => [],
                'failed' => [],
                'cancelled' => [],
            ];
            if (! in_array($target, $allowed[$locked->status] ?? [], true)) {
                throw ValidationException::withMessages([
                    'status' => "Transisi withdrawal dari {$locked->status} ke {$target} tidak diizinkan.",
                ]);
            }

            $amount = number_format((float) $locked->amount, 6, '.', '');
            if ($target === 'paid') {
                $wallets->completeWithdrawal($locked->user, $amount, 'withdrawal-paid:'.$locked->id, $locked->id, $request->user()->id);
            }
            if (in_array($target, ['rejected', 'failed'], true)) {
                $wallets->refundWithdrawal(
                    $locked->user,
                    $amount,
                    'withdrawal-refund:'.$locked->id,
                    $locked->id,
                    $target === 'failed' ? 'withdrawal_failed_refund' : 'withdrawal_rejected'
                );
            }

            $old = ['status' => $locked->status];
            $locked->forceFill([
                'status' => $target,
                'admin_notes' => $data['admin_notes'] ?? $locked->admin_notes,
                'reviewed_by' => $request->user()->id,
                'reviewed_at' => now(),
                'paid_at' => $target === 'paid' ? now() : $locked->paid_at,
            ])->save();
            $this->audit($request, 'withdrawal.status_updated', $locked, $old, ['status' => $target]);

            return $locked->fresh('user');
        });

        return response()->json([
            'success' => true,
            'data' => Presenter::withdrawal($withdrawal, true),
            'message' => 'Status withdrawal diperbarui.',
        ]);
    }

    public function confirmEarnings(Request $request, EarningService $earnings): JsonResponse
    {
        $data = $request->validate([
            'user_id' => ['nullable', 'string'],
        ]);

        $query = EarningRecord::query()->with('user')->where('status', 'estimated')->orderBy('id');
        if (! empty($data['user_id'])) {
            $user = User::query()->where('public_id', $data['user_id'])->firstOrFail();
            $query->where('user_id', $user->id);
        }
        $records = $query->limit(1000)->get();
        $total = '0.000000';
        foreach ($records as $record) {
            $earnings->confirm($record, $request->user());
            $total = bcadd($total, number_format((float) $record->amount, 6, '.', ''), 6);
        }
        $this->audit($request, 'earnings.confirmed', null, null, [
            'count' => $records->count(),
            'total' => $total,
            'user_id' => $data['user_id'] ?? null,
        ]);

        return response()->json([
            'success' => true,
            'data' => ['confirmed_count' => $records->count(), 'confirmed_total' => $total],
            'message' => 'Earning estimasi dikonfirmasi ke saldo tersedia.',
        ]);
    }

    public function settings(SettingsService $settings): JsonResponse
    {
        return response()->json(['success' => true, 'data' => $settings->all()]);
    }

    public function updateSettings(Request $request, SettingsService $settings): JsonResponse
    {
        $data = $request->validate([
            'publisher_cpm_idr' => ['sometimes', 'numeric', 'min:0', 'max:100000000'],
            'minimum_withdrawal_idr' => ['sometimes', 'numeric', 'min:1', 'max:100000000'],
            'withdrawal_fee_idr' => ['sometimes', 'numeric', 'min:0', 'max:1000000'],
            'countdown_seconds' => ['sometimes', 'integer', 'min:0', 'max:60'],
            'duplicate_window_hours' => ['sometimes', 'integer', 'min:1', 'max:720'],
            'ad_slot_mode' => ['sometimes', Rule::in(['null', 'manual'])],
            'ad_slot_label' => ['sometimes', 'string', 'max:100'],
        ]);

        $old = $settings->all();
        $updated = $settings->setMany($data, $request->user()->id);
        $this->audit($request, 'settings.updated', null, $old, $updated);

        return response()->json(['success' => true, 'data' => $updated, 'message' => 'Pengaturan diperbarui.']);
    }

    public function abuseReports(Request $request): JsonResponse
    {
        $query = AbuseReport::query()->with('shortlink')->latest();
        if ($status = $request->query('status')) {
            $query->where('status', $status);
        }
        $reports = $query->paginate(20);

        return response()->json([
            'success' => true,
            'data' => collect($reports->items())->map(fn (AbuseReport $report) => Presenter::abuseReport($report))->values(),
            'meta' => ['current_page' => $reports->currentPage(), 'last_page' => $reports->lastPage(), 'total' => $reports->total()],
        ]);
    }

    public function updateAbuseReport(Request $request, string $publicId): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['open', 'reviewing', 'resolved', 'rejected'])],
            'admin_notes' => ['nullable', 'string', 'max:1000'],
            'disable_link' => ['sometimes', 'boolean'],
        ]);
        $report = AbuseReport::query()->with('shortlink')->where('public_id', $publicId)->firstOrFail();
        $old = ['status' => $report->status];
        $report->forceFill([
            'status' => $data['status'],
            'admin_notes' => $data['admin_notes'] ?? $report->admin_notes,
        ])->save();
        if ($request->boolean('disable_link') && $report->shortlink) {
            $report->shortlink->forceFill(['status' => 'disabled'])->save();
        }
        $this->audit($request, 'abuse_report.updated', $report, $old, ['status' => $report->status]);

        return response()->json(['success' => true, 'data' => Presenter::abuseReport($report->fresh('shortlink')), 'message' => 'Laporan diperbarui.']);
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
