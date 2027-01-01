<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('ad_slots')) {
            return;
        }

        // Preset landing kini tepat satu iklan ringan (Adsterra
        // Native). Slot preset landing kedua dari versi sebelumnya
        // (Monetag Banner) hanya dibersihkan bila masih placeholder
        // atau kosong; slot yang sudah berisi script asli admin tidak
        // dihapus dan tidak dinonaktifkan paksa.
        DB::table('ad_slots')
            ->where('placement', 'landing')
            ->where('platform', 'Monetag')
            ->where('ad_type', 'banner')
            ->where(function ($query): void {
                $query->whereNull('code')
                    ->orWhere('code', '')
                    ->orWhere('code', 'like', '%PRESET DINOZLINK%');
            })
            ->delete();
    }

    public function down(): void
    {
        // Slot placeholder lama tidak dibuat ulang; preset landing
        // satu iklan ringan dipertahankan.
    }
};
