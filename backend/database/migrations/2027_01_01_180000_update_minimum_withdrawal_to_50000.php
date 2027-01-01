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

        // Keputusan pemilik: minimum withdrawal menjadi Rp50.000,
        // termasuk pada database existing. Admin tetap dapat
        // mengubahnya lagi setelah migration ini berjalan.
        $updated = DB::table('settings')
            ->where('key', 'minimum_withdrawal_idr')
            ->update([
                'value' => '50000',
                'updated_at' => $now,
            ]);

        if ($updated === 0) {
            DB::table('settings')->insertOrIgnore([
                'key' => 'minimum_withdrawal_idr',
                'value' => '50000',
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('settings')) {
            return;
        }

        DB::table('settings')
            ->where('key', 'minimum_withdrawal_idr')
            ->where('value', '50000')
            ->update([
                'value' => '20000',
                'updated_at' => now(),
            ]);
    }
};
