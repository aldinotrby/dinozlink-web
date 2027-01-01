<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        // Label slot bawaan lama diganti bahasa netral; nilai custom
        // yang sengaja diubah admin tidak ditimpa.
        if (Schema::hasTable('settings')) {
            DB::table('settings')
                ->where('key', 'ad_slot_label')
                ->where('value', 'Ruang iklan pengujian')
                ->update([
                    'value' => 'Konten tambahan',
                    'updated_at' => $now,
                ]);
        }

        // Deskripsi ledger lama yang tampil ke member diganti bahasa
        // validasi netral.
        if (Schema::hasTable('wallet_transactions')) {
            DB::table('wallet_transactions')
                ->where('description', 'Reversal rekonsiliasi: kredit pending ditarik kembali')
                ->update([
                    'description' => 'Penyesuaian validasi: kredit pending ditarik kembali',
                ]);
        }
    }

    public function down(): void
    {
        // Bahasa publik netral dipertahankan; tidak ada yang perlu
        // dikembalikan.
    }
};
