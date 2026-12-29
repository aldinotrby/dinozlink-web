<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Identitas pengunjung berlapis untuk deduplikasi 1 klik terhitung
     * per link per 24 jam. Semua nilai disimpan sebagai hash HMAC,
     * bukan IP/cookie/fingerprint mentah:
     *
     * - ip_hash: IP persis (ganti browser/User-Agent tidak lolos).
     * - ip_prefix_hash: subnet IPv4 /24 atau IPv6 /64 (rotasi alamat
     *   dalam satu jaringan rumah terdeteksi bersama fingerprint).
     * - device_hash: cookie perangkat acak (ganti IP/VPN di browser
     *   yang sama tidak lolos).
     * - fingerprint_hash: sinyal perangkat dari browser (hapus cookie
     *   + ganti IP di perangkat yang sama tetap terdeteksi).
     */
    public function up(): void
    {
        foreach (['shortlink_events', 'monetization_sessions'] as $tableName) {
            Schema::table($tableName, function (Blueprint $table) {
                $table->string('ip_hash', 64)->nullable();
                $table->string('ip_prefix_hash', 64)->nullable();
                $table->string('device_hash', 64)->nullable();
                $table->string('fingerprint_hash', 64)->nullable();
            });
        }

        Schema::table('shortlink_events', function (Blueprint $table) {
            $table->index(['shortlink_id', 'ip_hash', 'created_at'], 'events_link_ip_created_idx');
            $table->index(['shortlink_id', 'device_hash', 'created_at'], 'events_link_device_created_idx');
            $table->index(['shortlink_id', 'fingerprint_hash', 'created_at'], 'events_link_fp_created_idx');
        });

        Schema::table('users', function (Blueprint $table) {
            // Perangkat terakhir pemilik akun login, untuk menolak
            // self-click walau pemilik sudah logout.
            $table->string('last_login_device_hash', 64)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('shortlink_events', function (Blueprint $table) {
            $table->dropIndex('events_link_ip_created_idx');
            $table->dropIndex('events_link_device_created_idx');
            $table->dropIndex('events_link_fp_created_idx');
            $table->dropColumn(['ip_hash', 'ip_prefix_hash', 'device_hash', 'fingerprint_hash']);
        });
        Schema::table('monetization_sessions', function (Blueprint $table) {
            $table->dropColumn(['ip_hash', 'ip_prefix_hash', 'device_hash', 'fingerprint_hash']);
        });
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('last_login_device_hash');
        });
    }
};
