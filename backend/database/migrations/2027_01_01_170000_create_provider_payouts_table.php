<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('provider_payouts')) {
            return;
        }

        Schema::create('provider_payouts', function (Blueprint $table): void {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->string('platform', 80)->index();
            $table->date('received_date')->index();
            $table->string('currency', 3)->default('IDR');
            $table->decimal('amount', 18, 6)->default(0);
            $table->decimal('exchange_rate_idr', 18, 6)->default(1);
            $table->decimal('amount_idr', 18, 6)->default(0);
            $table->string('method', 80)->nullable();
            $table->date('period_start')->nullable();
            $table->date('period_end')->nullable();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['platform', 'received_date']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('provider_payouts');
    }
};
