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

    public function test_admin_creates_twelve_inactive_preset_slots_without_popunder(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->postJson('/api/admin/ad-slots/preset')
            ->assertOk()
            ->assertJsonPath('data.created_count', 12)
            ->assertJsonPath('data.skipped_count', 0);

        $this->assertSame(12, AdSlot::query()->count());
        $this->assertSame(0, AdSlot::query()->where('is_active', true)->count());
        $this->assertSame(0, AdSlot::query()->where('ad_type', 'popunder')->count());
        foreach (['article_1', 'article_2', 'article_3'] as $placement) {
            $slots = AdSlot::query()->where('placement', $placement)->get();
            $this->assertCount(3, $slots, $placement);
            $this->assertCount(3, $slots->pluck('platform')->unique(), $placement.' harus 3 penyedia berbeda');
            $this->assertCount(3, $slots->pluck('ad_type')->unique(), $placement.' harus 3 jenis berbeda');
        }
        $this->assertSame(1, AdSlot::query()->where('placement', 'final')->count());
        $this->assertSame(2, AdSlot::query()->where('placement', 'landing')->count());
        $this->assertTrue(AdSlot::query()->get()->every(fn (AdSlot $slot): bool => $slot->isPlaceholder()));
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
            ->assertJsonPath('data.skipped_count', 12);

        $this->assertSame(12, AdSlot::query()->count());
        $slot->refresh();
        $this->assertStringContainsString('asli.js', $slot->code);
        $this->assertTrue((bool) $slot->is_active);
    }

    public function test_preset_skips_slot_that_already_exists_with_same_platform_and_type(): void
    {
        $admin = User::factory()->admin()->create();
        AdSlot::query()->create([
            'placement' => 'article_2', 'name' => 'Slot manual saya', 'platform' => 'Adsterra',
            'ad_type' => 'social_bar', 'position' => 'top', 'render_mode' => 'page_script',
            'code' => '<script>manual</script>', 'is_active' => true, 'sort_order' => 5,
        ]);

        $this->actingAs($admin)
            ->postJson('/api/admin/ad-slots/preset')
            ->assertOk()
            ->assertJsonPath('data.created_count', 11)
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

    public function test_member_cannot_create_preset_and_index_reports_preset_status(): void
    {
        $member = User::factory()->create();
        $this->actingAs($member)->postJson('/api/admin/ad-slots/preset')->assertForbidden();
        $this->assertSame(0, AdSlot::query()->count());

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->postJson('/api/admin/ad-slots/preset')->assertOk();
        $response = $this->actingAs($admin)->getJson('/api/admin/ad-slots')->assertOk();
        $preset = $response->json('meta.preset');
        $this->assertCount(12, $preset);
        $this->assertSame('awaiting_script', $preset[0]['status']);
        $this->assertGreaterThanOrEqual(1, AuditLog::query()->where('action', 'ad_slot.preset_created')->count());
    }
}
