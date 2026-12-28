<?php

namespace App\Console\Commands;

use App\Services\RevenueReconciliationService;
use Illuminate\Console\Command;
use Illuminate\Validation\ValidationException;

class ReconcileRevenueCommand extends Command
{
    protected $signature = 'dinozlink:reconcile-revenue {--date= : Tanggal rekonsiliasi YYYY-MM-DD (bawaan: kemarin, timezone aplikasi)}';

    protected $description = 'Rekonsiliasi kandidat earning terhadap laporan pendapatan provider untuk satu tanggal';

    public function handle(RevenueReconciliationService $reconciliation): int
    {
        $date = $this->option('date')
            ?: now((string) config('app.timezone'))->subDay()->toDateString();

        try {
            $result = $reconciliation->process((string) $date);
        } catch (ValidationException $exception) {
            $this->error(collect($exception->errors())->flatten()->first() ?? 'Tanggal tidak valid.');

            return self::FAILURE;
        }

        $this->info(sprintf(
            'Rekonsiliasi %s: status=%s kandidat=%d disetujui=%d ditolak=%d ditahan=%d pool=Rp%s rata-rata=Rp%s/klik.',
            $result->reconciliation_date->toDateString(),
            $result->status,
            $result->candidate_count,
            $result->approved_count,
            $result->rejected_count,
            $result->held_count,
            number_format((float) $result->pool_revenue_idr, 2, ',', '.'),
            number_format((float) $result->average_revenue_per_click_idr, 2, ',', '.'),
        ));

        return self::SUCCESS;
    }
}
