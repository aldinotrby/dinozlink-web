<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->uuid('public_id')->nullable()->unique()->after('id');
            $table->string('role', 20)->default('user')->index();
            $table->string('status', 20)->default('active')->index();
            $table->string('suspended_reason')->nullable();
            $table->string('timezone', 64)->default('Asia/Jakarta');
            $table->string('locale', 10)->default('id');
        });

        Schema::create('settings', function (Blueprint $table): void {
            $table->id();
            $table->string('key', 100)->unique();
            $table->text('value')->nullable();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::create('reserved_slugs', function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 100)->unique();
            $table->timestamps();
        });

        Schema::create('shortlinks', function (Blueprint $table): void {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('code', 64)->unique();
            $table->text('destination_url');
            $table->string('title')->nullable();
            $table->text('notes')->nullable();
            $table->string('status', 20)->default('active')->index();
            $table->timestamp('expires_at')->nullable()->index();
            $table->unsignedBigInteger('raw_visits_count')->default(0);
            $table->unsignedBigInteger('valid_clicks_count')->default(0);
            $table->unsignedBigInteger('invalid_clicks_count')->default(0);
            $table->unsignedBigInteger('billable_events_count')->default(0);
            $table->softDeletes();
            $table->timestamps();
            $table->index(['user_id', 'created_at']);
        });

        Schema::create('monetization_sessions', function (Blueprint $table): void {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->foreignId('shortlink_id')->constrained()->cascadeOnDelete();
            $table->string('token_hash', 64)->unique();
            $table->string('nonce', 64)->unique();
            $table->string('visitor_hash', 64)->index();
            $table->string('status', 20)->default('pending')->index();
            $table->string('invalid_reason')->nullable();
            $table->timestamp('issued_at');
            $table->timestamp('min_wait_until');
            $table->timestamp('expires_at')->index();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('shortlink_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('shortlink_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('monetization_session_id')->nullable()->constrained()->nullOnDelete();
            $table->string('status', 30)->index();
            $table->string('reason')->nullable();
            $table->string('visitor_hash', 64)->index();
            $table->string('referrer_domain')->nullable();
            $table->string('device_type', 30)->nullable();
            $table->string('browser', 50)->nullable();
            $table->string('operating_system', 50)->nullable();
            $table->string('country_code', 2)->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
            $table->index(['shortlink_id', 'status', 'created_at']);
            $table->index(['user_id', 'status', 'created_at']);
            $table->index(
                ['shortlink_id', 'visitor_hash', 'status', 'created_at'],
                'shortlink_events_visitor_status_created_idx'
            );
        });

        Schema::create('wallets', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('currency', 3)->default('IDR');
            $table->decimal('available_balance', 18, 6)->default(0);
            $table->decimal('pending_balance', 18, 6)->default(0);
            $table->decimal('reserved_balance', 18, 6)->default(0);
            $table->timestamps();
            $table->unique(['user_id', 'currency']);
        });

        Schema::create('earning_records', function (Blueprint $table): void {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('shortlink_id')->constrained()->cascadeOnDelete();
            $table->foreignId('shortlink_event_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->decimal('amount', 18, 6);
            $table->string('currency', 3)->default('IDR');
            $table->decimal('cpm_snapshot', 18, 6);
            $table->string('status', 20)->default('estimated')->index();
            $table->timestamp('confirmed_at')->nullable();
            $table->foreignId('confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index(['user_id', 'status', 'created_at']);
        });

        Schema::create('wallet_transactions', function (Blueprint $table): void {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->foreignId('wallet_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('type', 50)->index();
            $table->string('direction', 10);
            $table->decimal('amount', 18, 6);
            $table->string('currency', 3)->default('IDR');
            $table->decimal('balance_before', 18, 6);
            $table->decimal('balance_after', 18, 6);
            $table->decimal('pending_before', 18, 6)->default(0);
            $table->decimal('pending_after', 18, 6)->default(0);
            $table->decimal('reserved_before', 18, 6)->default(0);
            $table->decimal('reserved_after', 18, 6)->default(0);
            $table->string('status', 20)->default('completed')->index();
            $table->string('reference_type')->nullable();
            $table->unsignedBigInteger('reference_id')->nullable();
            $table->string('idempotency_key', 150)->unique();
            $table->string('description')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('created_at')->useCurrent()->index();
            $table->index(['user_id', 'created_at']);
        });

        Schema::create('withdrawals', function (Blueprint $table): void {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('wallet_id')->constrained()->cascadeOnDelete();
            $table->decimal('amount', 18, 6);
            $table->decimal('fee', 18, 6)->default(0);
            $table->decimal('net_amount', 18, 6);
            $table->string('currency', 3)->default('IDR');
            $table->string('method', 20);
            $table->string('provider', 50);
            $table->string('account_name');
            $table->text('account_number');
            $table->string('status', 20)->default('pending')->index();
            $table->text('admin_notes')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();
            $table->index(['user_id', 'created_at']);
            $table->index(['status', 'created_at']);
        });

        Schema::create('abuse_reports', function (Blueprint $table): void {
            $table->id();
            $table->uuid('public_id')->unique();
            $table->foreignId('shortlink_id')->nullable()->constrained()->nullOnDelete();
            $table->string('reported_code', 64)->nullable()->index();
            $table->text('reported_url');
            $table->string('category', 50)->index();
            $table->string('reporter_email')->nullable();
            $table->text('description');
            $table->string('status', 20)->default('open')->index();
            $table->text('admin_notes')->nullable();
            $table->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('actor_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 100)->index();
            $table->string('target_type')->nullable();
            $table->unsignedBigInteger('target_id')->nullable();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('ip_hash', 64)->nullable();
            $table->timestamp('created_at')->useCurrent()->index();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('abuse_reports');
        Schema::dropIfExists('withdrawals');
        Schema::dropIfExists('wallet_transactions');
        Schema::dropIfExists('earning_records');
        Schema::dropIfExists('wallets');
        Schema::dropIfExists('shortlink_events');
        Schema::dropIfExists('monetization_sessions');
        Schema::dropIfExists('shortlinks');
        Schema::dropIfExists('reserved_slugs');
        Schema::dropIfExists('settings');

        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn([
                'public_id', 'role', 'status', 'suspended_reason', 'timezone', 'locale',
            ]);
        });
    }
};
