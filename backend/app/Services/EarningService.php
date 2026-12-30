<?php

namespace App\Services;

use App\Models\EarningRecord;
use App\Models\Shortlink;
use App\Models\ShortlinkEvent;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class EarningService
{
    public function __construct(
        private readonly SettingsService $settings,
        private readonly WalletService $wallets,
    ) {}

    /**
     * Klik yang menyelesaikan alur dan lolos anti-fraud hanya menjadi
     * KANDIDAT: earning awaiting_reconciliation dengan estimasi
     * CPM/1000, tanpa kredit wallet apa pun. Kredit pending baru
     * terjadi bila rekonsiliasi pendapatan provider menyetujuinya
     * (lihat RevenueReconciliationService).
     */
    public function recordCandidateClick(Shortlink $shortlink, ShortlinkEvent $event): EarningRecord
    {
        $existing = EarningRecord::query()->where('shortlink_event_id', $event->id)->first();
        if ($existing) {
            return $existing;
        }

        $cpm = $this->settings->decimal('publisher_cpm_idr', '35000.000000');
        $estimate = bcdiv($cpm, '1000', 6);

        return EarningRecord::query()->firstOrCreate(
            ['shortlink_event_id' => $event->id],
            [
                'user_id' => $shortlink->user_id,
                'shortlink_id' => $shortlink->id,
                'amount' => $estimate,
                'estimated_amount' => $estimate,
                'currency' => 'IDR',
                'cpm_snapshot' => $cpm,
                'status' => 'awaiting_reconciliation',
                // Tanggal rekonsiliasi mengikuti timezone aplikasi.
                'reconciliation_date' => now((string) config('app.timezone'))->toDateString(),
            ]
        );
    }

    /** @deprecated Gunakan recordCandidateClick(); tidak ada kredit langsung lagi. */
    public function recordBillableEvent(Shortlink $shortlink, ShortlinkEvent $event): EarningRecord
    {
        return $this->recordCandidateClick($shortlink, $event);
    }

    public function confirm(EarningRecord $earning, User $admin): EarningRecord
    {
        return DB::transaction(function () use ($earning, $admin): EarningRecord {
            $locked = EarningRecord::query()->whereKey($earning->id)->lockForUpdate()->firstOrFail();
            if ($locked->status === 'confirmed') {
                return $locked;
            }
            if ($locked->status !== 'estimated') {
                return $locked;
            }

            $amount = number_format((float) $locked->amount, 6, '.', '');
            if (bccomp($amount, '0', 6) > 0) {
                $this->wallets->confirmEarning(
                    $locked->user,
                    $amount,
                    'earning-confirm:'.$locked->id,
                    $locked->id,
                    $admin->id
                );
            }

            $locked->forceFill([
                'status' => 'confirmed',
                'confirmed_at' => now(),
                'confirmed_by' => $admin->id,
            ])->save();

            return $locked;
        });
    }
}
