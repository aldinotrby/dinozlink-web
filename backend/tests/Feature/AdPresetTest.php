<?php

namespace Tests\Feature;

use App\Models\AdSlot;
use App\Models\AuditLog;
use App\Models\User;
use App\Services\AdSlotService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdPresetTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'app.url' => 'http://dinozlink.test',
            'dinozlink.frontend_url' => 'http://localhost:5173',
            'dinozlink.shortlink_base_url' => 'http://go.dinozlink.test',
            'dinozlink.visitor_hash_key' => 'testing-visitor-hash-key',
        ]);
    }

    public function test_admin_creates_eleven_inactive_recommended_preset_slots(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->postJson('/api/admin/ad-slots/preset')
            ->assertOk()
            ->assertJsonPath('data.created_count', 11)
            ->assertJsonPath('data.skipped_count', 0);

        $this->assertSame(11, AdSlot::query()->count());
        $this->assertSame(0, AdSlot::query()->where('is_active', true)->count());
        $this->assertSame(0, AdSlot::query()->where('platform', 'HilltopAds')->count());
        $expected = [
            'article_1' => [['Monetag', 'popunder'], ['Adsterra', 'social_bar'], ['Adsterra', 'native']],
            'article_2' => [['Monetag', 'vignette'], ['Monetag', 'in_page_push'], ['Adsterra', 'native']],
            'article_3' => [['Monetag', 'in_page_push'], ['Adsterra', 'social_bar'], ['Adsterra', 'native']],
            'final' => [['Adsterra', 'direct_link']],
            'landing' => [['Monetag', 'popunder']],
        ];
        foreach ($expected as $placement => $pairs) {
            $slots = AdSlot::query()->where('placement', $placement)->orderBy('sort_order')->get();
            $this->assertSame($pairs, $slots->map(fn (AdSlot $slot): array => [$slot->platform, $slot->ad_type])->all(), $placement);
        }
        $final = AdSlot::query()->where('placement', 'final')->firstOrFail();
        $this->assertSame('bottom', $final->position);
        $this->assertStringContainsString('terpisah', $final->notes);
        $this->assertStringContainsString('jangan menyamarkannya sebagai tombol', $final->notes);
        $landing = AdSlot::query()->where('placement', 'landing')->firstOrFail();
        $this->assertSame('bottom', $landing->position);
        $this->assertStringContainsString('maksimal 1 kali per pengunjung per 24 jam', $landing->notes);
        $this->assertStringContainsString('di luar pool validasi klik', $landing->notes);
        $this->assertTrue(AdSlot::query()->get()->every(fn (AdSlot $slot): bool => $slot->isPlaceholder()));
        $this->assertTrue(AdSlot::query()->get()->every(fn (AdSlot $slot): bool => str_contains($slot->notes, 'kategori judi')
            && str_contains($slot->notes, 'Ungkapkan model')
            && str_contains($slot->notes, 'frequency cap')));
        $this->assertDatabaseHas('audit_logs', ['action' => 'ad_slot.preset_created', 'actor_id' => $admin->id]);
    }

    public function test_preset_is_idempotent_and_never_overwrites_existing_script(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->postJson('/api/admin/ad-slots/preset')->assertOk();

        // Admin menempel script asli di satu slot preset.
        $slot = AdSlot::query()->where('placement', 'article_1')->where('platform', 'Monetag')->firstOrFail();
        $slot->update(['code' => '<script src="https://example.test/asli.js"></script>', 'is_active' => true]);

        $this->actingAs($admin)
            ->postJson('/api/admin/ad-slots/preset')
            ->assertOk()
            ->assertJsonPath('data.created_count', 0)
            ->assertJsonPath('data.skipped_count', 11);

        $this->assertSame(11, AdSlot::query()->count());
        $this->assertSame(1, AdSlot::query()->where('placement', 'landing')->count());
        $slot->refresh();
        $this->assertStringContainsString('asli.js', $slot->code);
        $this->assertTrue((bool) $slot->is_active);
    }

    public function test_preset_skips_slot_that_already_exists_with_same_platform_and_type(): void
    {
        $admin = User::factory()->admin()->create();
        AdSlot::query()->create([
            'placement' => 'article_3', 'name' => 'Slot manual saya', 'platform' => 'Adsterra',
            'ad_type' => 'social_bar', 'position' => 'top', 'render_mode' => 'page_script',
            'code' => '<script>manual</script>', 'is_active' => true, 'sort_order' => 5,
        ]);

        $this->actingAs($admin)
            ->postJson('/api/admin/ad-slots/preset')
            ->assertOk()
            ->assertJsonPath('data.created_count', 10)
            ->assertJsonPath('data.skipped_count', 1);

        $manual = AdSlot::query()->where('name', 'Slot manual saya')->firstOrFail();
        $this->assertSame('<script>manual</script>', $manual->code);
        $this->assertTrue((bool) $manual->is_active);
    }

    public function test_placeholder_slot_cannot_be_activated_until_real_script_is_pasted(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->postJson('/api/admin/ad-slots/preset')->assertOk();
        $slot = AdSlot::query()->firstOrFail();

        // Aktifkan langsung dari placeholder: ditolak.
        $this->actingAs($admin)
            ->patchJson("/api/admin/ad-slots/{$slot->public_id}", ['is_active' => true])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('code');
        $this->assertFalse((bool) $slot->refresh()->is_active);

        // Buat slot aktif ber-placeholder lewat store: juga ditolak.
        $this->actingAs($admin)->postJson('/api/admin/ad-slots', [
            'placement' => 'landing', 'name' => 'Uji', 'platform' => 'Monetag',
            'ad_type' => 'banner', 'position' => 'middle', 'render_mode' => 'page_script',
            'code' => AdSlot::PLACEHOLDER_CODE, 'is_active' => true,
        ])->assertUnprocessable()->assertJsonValidationErrors('code');

        // Setelah script asli ditempel, aktivasi lolos.
        $this->actingAs($admin)
            ->patchJson("/api/admin/ad-slots/{$slot->public_id}", [
                'code' => '<script src="https://example.test/iklan.js"></script>',
                'is_active' => true,
            ])
            ->assertOk()
            ->assertJsonPath('data.is_active', true)
            ->assertJsonPath('data.is_placeholder', false);
    }

    public function test_placeholder_never_renders_even_if_row_is_active(): void
    {
        AdSlot::query()->create([
            'placement' => 'article_1', 'name' => 'Preset bocor', 'platform' => 'Monetag',
            'ad_type' => 'vignette', 'position' => 'top', 'render_mode' => 'page_script',
            'code' => AdSlot::PLACEHOLDER_CODE, 'is_active' => true, 'sort_order' => 10,
        ]);

        $this->assertCount(0, app(AdSlotService::class)->activeSlots('article_1'));
    }

    public function test_migration_replaces_old_preset_placeholders_but_keeps_real_script(): void
    {
        $old = [
            ['article_1', 'Preset · Artikel 1 · Monetag Vignette', 'Monetag', 'vignette'],
            ['article_1', 'Preset · Artikel 1 · HilltopAds In-Page Push', 'HilltopAds', 'in_page_push'],
            ['article_1', 'Preset · Artikel 1 · Adsterra Native', 'Adsterra', 'native'],
            ['article_2', 'Preset · Artikel 2 · Adsterra Social Bar', 'Adsterra', 'social_bar'],
            ['article_2', 'Preset · Artikel 2 · Monetag In-Page Push', 'Monetag', 'in_page_push'],
            ['article_2', 'Preset · Artikel 2 · HilltopAds Banner', 'HilltopAds', 'banner'],
            ['article_3', 'Preset · Artikel 3 · HilltopAds In-Page Push', 'HilltopAds', 'in_page_push'],
            ['article_3', 'Preset · Artikel 3 · Adsterra Interstitial', 'Adsterra', 'interstitial'],
            ['article_3', 'Preset · Artikel 3 · Monetag Native', 'Monetag', 'native'],
            ['final', 'Preset · Final · Monetag In-Page Push', 'Monetag', 'in_page_push'],
            ['landing', 'Preset · Landing · Adsterra Native', 'Adsterra', 'native'],
        ];
        foreach ($old as [$placement, $name, $platform, $type]) {
            AdSlot::query()->create([
                'placement' => $placement, 'name' => $name, 'platform' => $platform,
                'ad_type' => $type, 'position' => 'middle', 'render_mode' => 'page_script',
                'code' => AdSlot::PLACEHOLDER_CODE, 'is_active' => false, 'sort_order' => 10,
            ]);
        }
        // Script asli pada slot lama yang tidak ada di preset baru
        // tidak boleh dihapus/dinonaktifkan paksa oleh migration.
        $real = AdSlot::query()->create([
            'placement' => 'landing', 'name' => 'Preset · Landing · Monetag Banner',
            'platform' => 'Monetag', 'ad_type' => 'banner', 'position' => 'bottom',
            'render_mode' => 'page_script',
            'code' => '<script src="https://example.test/landing-asli.js"></script>',
            'is_active' => true, 'sort_order' => 20,
        ]);

        $migration = require database_path('migrations/2027_01_02_120000_update_ad_preset_recommendation.php');
        $migration->up();

        $this->assertSame(12, AdSlot::query()->count()); // 11 preset baru + 1 script asli lama
        $this->assertSame(0, AdSlot::query()->where('platform', 'HilltopAds')->count());
        $this->assertSame(1, AdSlot::query()->where('placement', 'landing')->where('ad_type', 'popunder')->count());
        $this->assertSame(1, AdSlot::query()->where('placement', 'final')->where('platform', 'Adsterra')->where('ad_type', 'direct_link')->count());
        $real->refresh();
        $this->assertStringContainsString('landing-asli.js', $real->code);
        $this->assertTrue((bool) $real->is_active);

        // Klik preset sesudah migration idempotent.
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)
            ->postJson('/api/admin/ad-slots/preset')
            ->assertOk()
            ->assertJsonPath('data.created_count', 0)
            ->assertJsonPath('data.skipped_count', 11);
        $this->assertSame(12, AdSlot::query()->count());
    }

    public function test_member_cannot_create_preset_and_index_reports_preset_status(): void
    {
        $member = User::factory()->create();
        $this->actingAs($member)->postJson('/api/admin/ad-slots/preset')->assertForbidden();
        $this->assertSame(0, AdSlot::query()->count());

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->postJson('/api/admin/ad-slots/preset')->assertOk();
        $response = $this->actingAs($admin)->getJson('/api/admin/ad-slots')->assertOk();
        $preset = $response->json('meta.preset');
        $this->assertCount(11, $preset);
        $this->assertCount(1, array_filter($preset, fn (array $item): bool => $item['placement'] === 'landing'));
        $this->assertSame('awaiting_script', $preset[0]['status']);
        $this->assertSame('popunder', collect($preset)->firstWhere('placement', 'landing')['ad_type']);
        $this->assertSame('direct_link', collect($preset)->firstWhere('placement', 'final')['ad_type']);
        $this->assertGreaterThanOrEqual(1, AuditLog::query()->where('action', 'ad_slot.preset_created')->count());
    }
}
