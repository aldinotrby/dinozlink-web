<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Teks halaman Bantuan bawaan; admin mengubahnya dari Panel Admin → Bantuan. */
    private const HELP_SETTINGS = [
        'help_title' => 'Butuh bantuan?',
        'help_intro' => 'Hubungi admin DinozLink melalui kanal di bawah ini. Sertakan email akun dan penjelasan masalah Anda agar cepat dibantu.',
        'help_service_hours' => '',
    ];

    public function up(): void
    {
        if (! Schema::hasTable('help_channels')) {
            Schema::create('help_channels', function (Blueprint $table): void {
                $table->id();
                $table->uuid('public_id')->unique();
                // whatsapp_admin | whatsapp_group | whatsapp_channel |
                // email | telegram | custom_link
                $table->string('type', 30)->index();
                $table->string('label', 120);
                // Nomor WhatsApp ternormalisasi, alamat email, atau username
                // Telegram, tergantung jenis kanal.
                $table->string('value')->nullable();
                // URL tujuan untuk grup/channel WhatsApp, Telegram, dan
                // tautan khusus.
                $table->string('url', 2048)->nullable();
                $table->text('description')->nullable();
                $table->string('button_text', 80)->nullable();
                // Pesan awal WhatsApp / isi awal email (opsional).
                $table->text('prefilled_message')->nullable();
                $table->unsignedInteger('sort_order')->default(0);
                $table->boolean('is_active')->default(false)->index();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->index(['is_active', 'sort_order']);
            });
        }

        // Kanal bantuan sengaja TIDAK di-seed: nomor/link contoh palsu tidak
        // boleh tampil ke member. Admin mengisi kanal sendiri dari panel;
        // selama kosong halaman Bantuan menampilkan keadaan kosong yang sopan.
        if (Schema::hasTable('settings')) {
            $now = now();
            foreach (self::HELP_SETTINGS as $key => $value) {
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
        Schema::dropIfExists('help_channels');

        if (Schema::hasTable('settings')) {
            DB::table('settings')->whereIn('key', array_keys(self::HELP_SETTINGS))->delete();
        }
    }
};
