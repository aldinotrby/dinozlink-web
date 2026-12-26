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

    public function recordBillableEvent(Shortlink $shortlink, ShortlinkEvent $event): EarningRecord
    {
        $existing = EarningRecord::query()->where('shortlink_event_id', $event->id)->first();
        if ($existing) {
            return $existing;
        }

        $cpm = $this->settings->decimal('publisher_cpm_idr', '10000.000000');
        $amount = bcdiv($cpm, '1000', 6);

        return DB::transaction(function () use ($shortlink, $event, $cpm, $amount): EarningRecord {
            $earning = EarningRecord::query()->firstOrCreate(
                ['shortlink_event_id' => $event->id],
                [
                    'user_id' => $shortlink->user_id,
                    'shortlink_id' => $shortlink->id,
                    'amount' => $amount,
                    'currency' => 'IDR',
                    'cpm_snapshot' => $cpm,
                    'status' => 'estimated',
                ]
            );

            if (bccomp($amount, '0', 6) > 0) {
                $this->wallets->creditPendingEarning(
                    $shortlink->user,
                    $amount,
                    'earning-pending:'.$earning->id,
                    'earning_record',
                    $earning->id
                );
            }

            return $earning;
        });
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
