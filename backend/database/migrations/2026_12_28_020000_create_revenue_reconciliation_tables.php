<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /** Settings rekonsiliasi + timer per tahap; hanya diisi bila belum ada. */
    private const NEW_SETTINGS = [
        'article_1_seconds' => '25',
        'article_2_seconds' => '15',
        'article_3_seconds' => '15',
        'final_countdown_seconds' => '5',
        'reconciliation_valid_threshold_idr' => '60',
        'reconciliation_reject_threshold_idr' => '50',
        'publisher_revenue_share_percent' => '70',
        'reconciliation_include_landing' => '0',
    ];

    public function up(): void
    {
        if (! Schema::hasTable('ad_revenue_reports')) {
            Schema::create('ad_revenue_reports', function (Blueprint $table): void {
                $table->id();
                $table->uuid('public_id')->unique();
                $table->string('platform', 80)->index();
                $table->date('report_date')->index();
                // landing, article_1, article_2, article_3, final, flow_total
                $table->string('placement', 30)->index();
                $table->unsignedBigInteger('impressions')->default(0);
                $table->unsignedBigInteger('provider_clicks')->default(0);
                $table->string('currency', 3)->default('IDR');
                $table->decimal('revenue_amount', 18, 6)->default(0);
                $table->decimal('exchange_rate_idr', 18, 6)->default(1);
                $table->decimal('revenue_idr', 18, 6)->default(0);
                $table->text('notes')->nullable();
                // manual | csv | api (api belum terhubung; lihat docs)
                $table->string('source', 20)->default('manual');
                $table->string('status', 20)->default('active')->index();
                // Sidik jari isi laporan agar laporan yang sama persis
                // tidak terhitung dua kali di pool rekonsiliasi.
                $table->string('fingerprint', 64)->unique();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->index(['report_date', 'placement', 'status']);
            });
        }

        if (! Schema::hasTable('revenue_reconciliations')) {
            Schema::create('revenue_reconciliations', function (Blueprint $table): void {
                $table->id();
                $table->uuid('public_id')->unique();
                $table->date('reconciliation_date')->unique();
                // awaiting_reports | held | approved | rejected | reversed
                $table->string('status', 30)->default('awaiting_reports')->index();
                $table->unsignedInteger('candidate_count')->default(0);
                $table->unsignedInteger('approved_count')->default(0);
                $table->unsignedInteger('rejected_count')->default(0);
                $table->unsignedInteger('held_count')->default(0);
                $table->unsignedInteger('reports_count')->default(0);
                $table->decimal('pool_revenue_idr', 18, 6)->default(0);
                $table->decimal('average_revenue_per_click_idr', 18, 6)->default(0);
                $table->decimal('publisher_cap_idr', 18, 6)->default(0);
                $table->decimal('credit_per_click_idr', 18, 6)->default(0);
                $table->decimal('valid_threshold_idr', 18, 6)->default(60);
                $table->decimal('reject_threshold_idr', 18, 6)->default(50);
                $table->decimal('publisher_revenue_share_percent', 8, 4)->default(70);
                $table->boolean('include_landing')->default(false);
                // Keputusan manual admin untuk pita tahan (approve|reject).
                $table->string('manual_decision', 20)->nullable();
                $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('processed_at')->nullable();
                $table->foreignId('reversed_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamp('reversed_at')->nullable();
                $table->timestamps();
            });
        }

        if (! Schema::hasTable('provider_api_credentials')) {
            Schema::create('provider_api_credentials', function (Blueprint $table): void {
                $table->id();
                $table->uuid('public_id')->unique();
                $table->string('platform', 80)->unique();
                // Terenkripsi lewat cast model; tidak pernah dikembalikan API.
                $table->text('api_key')->nullable();
                // Tetap api_not_connected sampai adapter resmi benar-benar
                // terhubung dan terverifikasi dengan kredensial user.
                $table->string('status', 30)->default('api_not_connected');
                $table->timestamp('last_checked_at')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
            });
        }

        Schema::table('earning_records', function (Blueprint $table): void {
            // Status baru awaiting_reconciliation/reconciliation_rejected
            // lebih panjang dari 20 karakter.
            $table->string('status', 40)->default('estimated')->change();
            if (! Schema::hasColumn('earning_records', 'reconciliation_date')) {
                $table->date('reconciliation_date')->nullable()->index();
            }
            if (! Schema::hasColumn('earning_records', 'revenue_reconciliation_id')) {
                $table->foreignId('revenue_reconciliation_id')->nullable()
                    ->constrained('revenue_reconciliations')->nullOnDelete();
            }
            if (! Schema::hasColumn('earning_records', 'estimated_amount')) {
                $table->decimal('estimated_amount', 18, 6)->nullable();
            }
            if (! Schema::hasColumn('earning_records', 'provider_revenue_per_click_idr')) {
                $table->decimal('provider_revenue_per_click_idr', 18, 6)->nullable();
            }
            if (! Schema::hasColumn('earning_records', 'publisher_cap_idr')) {
                $table->decimal('publisher_cap_idr', 18, 6)->nullable();
            }
            if (! Schema::hasColumn('earning_records', 'reconciled_at')) {
                $table->timestamp('reconciled_at')->nullable();
            }
            if (! Schema::hasColumn('earning_records', 'rejection_reason')) {
                $table->text('rejection_reason')->nullable();
            }
        });

        // Earning lama: estimasi awalnya adalah amount yang sudah tercatat.
        DB::table('earning_records')
            ->whereNull('estimated_amount')
            ->update(['estimated_amount' => DB::raw('amount')]);

        Schema::table('shortlink_events', function (Blueprint $table): void {
            $table->string('status', 40)->change();
        });

        Schema::table('shortlinks', function (Blueprint $table): void {
            if (! Schema::hasColumn('shortlinks', 'candidate_clicks_count')) {
                $table->unsignedBigInteger('candidate_clicks_count')->default(0);
            }
        });

        if (Schema::hasTable('settings')) {
            $now = now();
            foreach (self::NEW_SETTINGS as $key => $value) {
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
        if (Schema::hasTable('settings')) {
            DB::table('settings')
                ->whereIn('key', array_diff(array_keys(self::NEW_SETTINGS), ['final_countdown_seconds']))
                ->delete();
        }

        Schema::table('shortlinks', function (Blueprint $table): void {
            if (Schema::hasColumn('shortlinks', 'candidate_clicks_count')) {
                $table->dropColumn('candidate_clicks_count');
            }
        });

        Schema::table('earning_records', function (Blueprint $table): void {
            if (Schema::hasColumn('earning_records', 'revenue_reconciliation_id')) {
                $table->dropConstrainedForeignId('revenue_reconciliation_id');
            }
            $columns = array_values(array_filter(
                [
                    'reconciliation_date', 'estimated_amount',
                    'provider_revenue_per_click_idr', 'publisher_cap_idr',
                    'reconciled_at', 'rejection_reason',
                ],
                fn (string $column): bool => Schema::hasColumn('earning_records', $column)
            ));
            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });

        Schema::dropIfExists('provider_api_credentials');
        Schema::dropIfExists('revenue_reconciliations');
        Schema::dropIfExists('ad_revenue_reports');
    }
};
