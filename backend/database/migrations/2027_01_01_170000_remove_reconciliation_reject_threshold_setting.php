<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('settings')) {
            DB::table('settings')
                ->where('key', 'reconciliation_reject_threshold_idr')
                ->delete();
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('settings')) {
            DB::table('settings')->updateOrInsert(
                ['key' => 'reconciliation_reject_threshold_idr'],
                ['value' => '50', 'updated_at' => now(), 'created_at' => now()],
            );
        }
    }
};
