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

        // Database baru langsung memakai tarif member Rp35/klik.
        DB::table('settings')->insertOrIgnore([
            'key' => 'publisher_cpm_idr',
            'value' => '35000',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        // Database lama yang masih memakai CPM contoh Rp10.000 dinaikkan
        // ke Rp35.000. Nilai custom lain yang sengaja diubah admin tidak
        // ditimpa.
        DB::table('settings')
            ->where('key', 'publisher_cpm_idr')
            ->whereIn('value', ['10000', '10000.000000'])
            ->update([
                'value' => '35000',
                'updated_at' => $now,
            ]);
    }

    public function down(): void
    {
        if (! Schema::hasTable('settings')) {
            return;
        }

        DB::table('settings')
            ->where('key', 'publisher_cpm_idr')
            ->where('value', '35000')
            ->update([
                'value' => '10000',
                'updated_at' => now(),
            ]);
    }
};
