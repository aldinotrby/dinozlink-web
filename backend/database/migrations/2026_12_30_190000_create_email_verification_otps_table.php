<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('email_verification_otps')) {
            Schema::create('email_verification_otps', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                // Snapshot alamat tujuan: OTP lama otomatis tidak berlaku
                // bila email akun diganti sebelum kode dipakai.
                $table->string('email');
                // Hanya hash HMAC kode 6 digit yang disimpan, bukan plaintext.
                $table->string('code_hash', 64);
                $table->unsignedTinyInteger('attempts')->default(0);
                $table->timestamp('expires_at');
                $table->timestamp('consumed_at')->nullable();
                $table->timestamps();
                $table->index(['user_id', 'consumed_at', 'created_at'], 'email_otps_user_active_created_idx');
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('email_verification_otps');
    }
};
