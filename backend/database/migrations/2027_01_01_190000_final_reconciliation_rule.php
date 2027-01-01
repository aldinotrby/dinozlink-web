<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('settings')) {
            return;
        }

        $now = now();

        // Aturan final pemilik: rata-rata pool > Rp35/klik kandidat
        // menyetujui semua klik; rata-rata <= Rp35 memakai kuota
        // floor(total pool / Rp70), minimal 1 bila pool positif.
        foreach ([
            'reconciliation_valid_threshold_idr' => '35',
            'reconciliation_partial_divisor_idr' => '70',
        ] as $key => $value) {
            $updated = DB::table('settings')
                ->where('key', $key)
                ->update(['value' => $value, 'updated_at' => $now]);

            if ($updated === 0) {
                DB::table('settings')->insertOrIgnore([
                    'key' => $key,
                    'value' => $value,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('settings')) {
            return;
        }

        DB::table('settings')
            ->where('key', 'reconciliation_valid_threshold_idr')
            ->where('value', '35')
            ->update(['value' => '60', 'updated_at' => now()]);

        DB::table('settings')
            ->where('key', 'reconciliation_partial_divisor_idr')
            ->where('value', '70')
            ->delete();
    }
};
