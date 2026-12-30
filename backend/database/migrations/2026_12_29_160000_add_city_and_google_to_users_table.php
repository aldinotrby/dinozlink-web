<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            // Asal domisili/kota member, diisi saat daftar (atau lewat
            // Pengaturan untuk akun lama / akun Google).
            $table->string('city', 100)->nullable()->after('email');
            // Subject ID akun Google yang terhubung (login Google).
            $table->string('google_id')->nullable()->unique()->after('city');
            // Akun yang dibuat lewat Google tidak punya kata sandi lokal.
            $table->string('password')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['google_id']);
            $table->dropColumn(['city', 'google_id']);
        });
    }
};
