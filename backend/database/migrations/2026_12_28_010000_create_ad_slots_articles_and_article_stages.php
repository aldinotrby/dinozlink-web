<?php

use App\Support\DefaultArticles;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /** Settings baru yang diisi bila belum ada (nilai sama dengan config defaults). */
    private const NEW_SETTINGS = [
        'article_stages_count' => '3',
        'article_min_seconds' => '5',
        'final_countdown_seconds' => '5',
        'scroll_required' => '1',
        'landing_ads_enabled' => '1',
        'final_ads_enabled' => '1',
    ];

    private const NEW_RESERVED_SLUGS = ['artikel', 'langkah', 'final', 'preview-iklan'];

    public function up(): void
    {
        if (! Schema::hasTable('ad_slots')) {
            Schema::create('ad_slots', function (Blueprint $table): void {
                $table->id();
                $table->uuid('public_id')->unique();
                $table->string('placement', 30)->index();
                $table->string('name');
                $table->string('platform', 80);
                $table->string('ad_type', 30);
                $table->string('position', 30);
                $table->string('render_mode', 20)->default('page_script');
                $table->longText('code');
                $table->boolean('is_active')->default(false)->index();
                $table->unsignedInteger('sort_order')->default(0);
                $table->text('notes')->nullable();
                $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
                $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
                $table->timestamps();
                $table->index(['placement', 'is_active', 'sort_order']);
            });
        }

        if (! Schema::hasTable('articles')) {
            Schema::create('articles', function (Blueprint $table): void {
                $table->id();
                $table->uuid('public_id')->unique();
                $table->unsignedTinyInteger('stage')->unique();
                $table->string('slug')->unique();
                $table->string('title');
                $table->text('excerpt')->nullable();
                $table->longText('body');
                $table->string('cover_url', 2048)->nullable();
                $table->string('author_name')->nullable();
                $table->boolean('is_published')->default(true);
                $table->timestamp('published_at')->nullable();
                $table->timestamps();
            });
        }

        Schema::table('monetization_sessions', function (Blueprint $table): void {
            if (! Schema::hasColumn('monetization_sessions', 'current_stage')) {
                $table->unsignedTinyInteger('current_stage')->default(1);
            }
            if (! Schema::hasColumn('monetization_sessions', 'total_stages')) {
                $table->unsignedTinyInteger('total_stages')->default(3);
            }
            if (! Schema::hasColumn('monetization_sessions', 'stage_started_at')) {
                $table->timestamp('stage_started_at')->nullable();
            }
        });

        $now = now();

        // Artikel contoh tahap 1-3: hanya bila stage tersebut belum ada,
        // agar suntingan admin tidak pernah tertimpa migration/seeder.
        foreach (DefaultArticles::all() as $article) {
            $exists = DB::table('articles')->where('stage', $article['stage'])->exists();
            if (! $exists) {
                DB::table('articles')->insert([
                    'public_id' => (string) Str::uuid(),
                    'stage' => $article['stage'],
                    'slug' => $article['slug'],
                    'title' => $article['title'],
                    'excerpt' => $article['excerpt'],
                    'body' => $article['body'],
                    'cover_url' => null,
                    'author_name' => $article['author_name'],
                    'is_published' => true,
                    'published_at' => $now,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        if (Schema::hasTable('settings')) {
            foreach (self::NEW_SETTINGS as $key => $value) {
                DB::table('settings')->insertOrIgnore([
                    'key' => $key,
                    'value' => $value,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        if (Schema::hasTable('reserved_slugs')) {
            foreach (self::NEW_RESERVED_SLUGS as $slug) {
                DB::table('reserved_slugs')->insertOrIgnore([
                    'slug' => $slug,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('settings')) {
            DB::table('settings')->whereIn('key', array_keys(self::NEW_SETTINGS))->delete();
        }

        if (Schema::hasTable('reserved_slugs')) {
            DB::table('reserved_slugs')->whereIn('slug', self::NEW_RESERVED_SLUGS)->delete();
        }

        Schema::table('monetization_sessions', function (Blueprint $table): void {
            $columns = array_values(array_filter(
                ['current_stage', 'total_stages', 'stage_started_at'],
                fn (string $column): bool => Schema::hasColumn('monetization_sessions', $column)
            ));
            if ($columns !== []) {
                $table->dropColumn($columns);
            }
        });

        Schema::dropIfExists('articles');
        Schema::dropIfExists('ad_slots');
    }
};
