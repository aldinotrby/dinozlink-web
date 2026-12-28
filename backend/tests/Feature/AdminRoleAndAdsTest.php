<?php

namespace Tests\Feature;

use App\Models\AdSlot;
use App\Models\Article;
use App\Models\AuditLog;
use App\Models\Setting;
use App\Models\Shortlink;
use App\Models\User;
use App\Services\AdSlotService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AdminRoleAndAdsTest extends TestCase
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

    public function test_admin_cannot_use_member_features(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        $message = 'Akun admin hanya untuk kontrol platform dan tidak dapat memakai fitur member.';
        $this->getJson('/api/dashboard')->assertForbidden()->assertJsonPath('message', $message);
        $this->getJson('/api/shortlinks')->assertForbidden()->assertJsonPath('message', $message);
        $this->postJson('/api/shortlinks', ['destination_url' => 'https://example.com'])
            ->assertForbidden()->assertJsonPath('message', $message);
        $this->getJson('/api/wallet')->assertForbidden()->assertJsonPath('message', $message);
        $this->getJson('/api/withdrawals')->assertForbidden()->assertJsonPath('message', $message);
        $this->postJson('/api/withdrawals', [])->assertForbidden()->assertJsonPath('message', $message);

        // Profil/keamanan tetap terbuka untuk admin.
        $this->getJson('/api/auth/me')->assertOk()->assertJsonPath('data.user.role', 'admin');
    }

    public function test_member_cannot_use_admin_endpoints(): void
    {
        $member = User::factory()->create();
        $this->actingAs($member);

        $this->getJson('/api/admin/overview')->assertForbidden();
        $this->getJson('/api/admin/ad-slots')->assertForbidden();
        $this->postJson('/api/admin/ad-slots', [])->assertForbidden();
        $this->getJson('/api/admin/articles')->assertForbidden();
        $this->getJson('/api/admin/users')->assertForbidden();
        $this->getJson('/api/admin/earnings')->assertForbidden();
        $this->getJson('/api/admin/audit-logs')->assertForbidden();

        // Member tetap bisa memakai fitur member.
        $this->getJson('/api/dashboard')->assertOk();
        $this->getJson('/api/shortlinks')->assertOk();
    }

    public function test_admin_ad_slot_crud_and_active_limit(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        $payload = fn (string $name, bool $active = true): array => [
            'placement' => 'landing',
            'name' => $name,
            'platform' => 'Contoh Network',
            'ad_type' => 'banner',
            'position' => 'top',
            'render_mode' => 'iframe',
            'code' => '<script>/* contoh */</script>',
            'is_active' => $active,
            'sort_order' => 1,
        ];

        $ids = [];
        foreach (['Slot 1', 'Slot 2', 'Slot 3'] as $name) {
            $ids[] = $this->postJson('/api/admin/ad-slots', $payload($name))
                ->assertCreated()
                ->assertJsonPath('data.placement', 'landing')
                ->assertJsonPath('data.is_active', true)
                ->json('data.id');
        }

        // Slot aktif ke-4 pada placement yang sama ditolak.
        $this->postJson('/api/admin/ad-slots', $payload('Slot 4'))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('is_active');

        // Slot nonaktif ke-4 boleh dibuat, tetapi mengaktifkannya ditolak.
        $fourth = $this->postJson('/api/admin/ad-slots', $payload('Slot 4 nonaktif', false))
            ->assertCreated()->json('data.id');
        $this->patchJson('/api/admin/ad-slots/'.$fourth, ['is_active' => true])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('is_active');

        // Setelah satu slot dinonaktifkan, slot lain boleh diaktifkan.
        $this->patchJson('/api/admin/ad-slots/'.$ids[0], ['is_active' => false])->assertOk();
        $this->patchJson('/api/admin/ad-slots/'.$fourth, ['is_active' => true, 'name' => 'Slot 4 aktif'])
            ->assertOk()->assertJsonPath('data.name', 'Slot 4 aktif');

        $this->getJson('/api/admin/ad-slots?placement=landing')->assertOk()
            ->assertJsonCount(4, 'data');
        $this->getJson('/api/admin/ad-slots?placement=final')->assertOk()
            ->assertJsonCount(0, 'data');

        // Validasi enum.
        $this->postJson('/api/admin/ad-slots', [...$payload('X', false), 'placement' => 'sidebar-x'])
            ->assertUnprocessable()->assertJsonValidationErrors('placement');
        $this->postJson('/api/admin/ad-slots', [...$payload('X', false), 'ad_type' => 'unknown'])
            ->assertUnprocessable()->assertJsonValidationErrors('ad_type');

        $this->deleteJson('/api/admin/ad-slots/'.$fourth)->assertOk();
        $this->assertDatabaseMissing('ad_slots', ['public_id' => $fourth]);

        // Audit tercatat tanpa code penuh.
        $audit = AuditLog::query()->where('action', 'ad_slot.created')->first();
        $this->assertNotNull($audit);
        $this->assertArrayNotHasKey('code', $audit->new_values);
        $this->assertArrayHasKey('code_hash', $audit->new_values);
        $this->assertDatabaseHas('audit_logs', ['action' => 'ad_slot.deleted']);
    }

    public function test_admin_can_update_article_and_defaults_exist(): void
    {
        // Migration mengisi 3 artikel contoh terbit + settings baru.
        $this->assertSame(3, Article::query()->where('is_published', true)->count());
        $this->assertSame('3', Setting::query()->where('key', 'article_stages_count')->value('value'));
        $this->assertSame('1', Setting::query()->where('key', 'scroll_required')->value('value'));

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        $articles = $this->getJson('/api/admin/articles')->assertOk()->json('data');
        $this->assertCount(3, $articles);
        $this->assertSame([1, 2, 3], array_column($articles, 'stage'));

        $first = $articles[0];
        $this->patchJson('/api/admin/articles/'.$first['id'], [
            'title' => 'Judul Baru Tahap Satu',
            'body' => "Paragraf pembuka.\n\n## Bagian Baru\n\nIsi bagian.",
            'is_published' => true,
        ])->assertOk()->assertJsonPath('data.title', 'Judul Baru Tahap Satu');

        // Slug duplikat dan slug terlarang ditolak.
        $this->patchJson('/api/admin/articles/'.$first['id'], ['slug' => $articles[1]['slug']])
            ->assertUnprocessable()->assertJsonValidationErrors('slug');
        $this->patchJson('/api/admin/articles/'.$first['id'], ['slug' => 'artikel'])
            ->assertUnprocessable()->assertJsonValidationErrors('slug');

        $this->assertDatabaseHas('audit_logs', ['action' => 'article.updated']);
    }

    public function test_admin_member_detail_verify_email_and_password_reset(): void
    {
        Notification::fake();
        $admin = User::factory()->admin()->create();
        $member = User::factory()->unverified()->create();
        Shortlink::factory()->for($member)->create(['code' => 'milikmember']);

        $this->actingAs($admin);

        $this->getJson('/api/admin/users/'.$member->public_id)
            ->assertOk()
            ->assertJsonPath('data.user.email', $member->email)
            ->assertJsonPath('data.user.links_count', 1)
            ->assertJsonPath('data.stats.links_count', 1)
            ->assertJsonCount(1, 'data.links');

        $this->getJson('/api/admin/users?role=user&status=active')
            ->assertOk()->assertJsonPath('data.0.links_count', 1);

        $this->postJson('/api/admin/users/'.$member->public_id.'/verify-email')
            ->assertOk()->assertJsonPath('data.email_verified', true);
        $this->assertNotNull($member->fresh()->email_verified_at);

        $response = $this->postJson('/api/admin/users/'.$member->public_id.'/send-password-reset')
            ->assertOk();
        // Token tidak boleh bocor di respons maupun audit.
        $this->assertStringNotContainsString('token', strtolower($response->getContent()));
        $audit = AuditLog::query()->where('action', 'user.password_reset_sent_by_admin')->first();
        $this->assertNotNull($audit);
        $this->assertArrayNotHasKey('token', $audit->new_values ?? []);
        $this->assertDatabaseHas('audit_logs', ['action' => 'user.email_verified_by_admin']);
    }

    public function test_admin_overview_earnings_audit_and_settings(): void
    {
        $admin = User::factory()->admin()->create();
        User::factory()->count(2)->create();
        User::factory()->suspended()->create();
        AdSlot::query()->create([
            'placement' => 'final', 'name' => 'Final 1', 'platform' => 'X',
            'ad_type' => 'native', 'position' => 'middle', 'render_mode' => 'page_script',
            'code' => '<div></div>', 'is_active' => true, 'sort_order' => 0,
        ]);

        $this->actingAs($admin);

        $overview = $this->getJson('/api/admin/overview')->assertOk()->json('data.summary');
        $this->assertSame(3, $overview['total_members']);
        $this->assertSame(2, $overview['active_members']);
        $this->assertSame(1, $overview['suspended_members']);
        $this->assertSame(3, $overview['articles_published']);
        $final = collect($overview['ad_placements'])->firstWhere('placement', 'final');
        $this->assertSame(['placement' => 'final', 'active_slots' => 1, 'total_slots' => 1], $final);
        $this->assertCount(5, $overview['ad_placements']);

        $this->getJson('/api/admin/earnings')->assertOk();
        $this->getJson('/api/admin/audit-logs')->assertOk();
        $this->getJson('/api/admin/shortlinks?status=active')->assertOk();

        $this->patchJson('/api/admin/settings', [
            'article_stages_count' => 2,
            'article_min_seconds' => 8,
            'final_countdown_seconds' => 10,
            'scroll_required' => false,
            'landing_ads_enabled' => true,
            'final_ads_enabled' => false,
        ])->assertOk()
            ->assertJsonPath('data.article_stages_count', '2')
            ->assertJsonPath('data.scroll_required', '0')
            ->assertJsonPath('data.landing_ads_enabled', '1')
            ->assertJsonPath('data.final_ads_enabled', '0');

        $this->patchJson('/api/admin/settings', ['article_stages_count' => 4])
            ->assertUnprocessable()->assertJsonValidationErrors('article_stages_count');
        $this->patchJson('/api/admin/settings', ['article_min_seconds' => 61])
            ->assertUnprocessable()->assertJsonValidationErrors('article_min_seconds');
    }

    public function test_ad_slot_service_respects_toggles_and_order(): void
    {
        foreach ([2, 1] as $sort) {
            AdSlot::query()->create([
                'placement' => 'landing', 'name' => 'Landing '.$sort, 'platform' => 'X',
                'ad_type' => 'banner', 'position' => $sort === 1 ? 'top' : 'bottom',
                'render_mode' => 'iframe', 'code' => '<div></div>',
                'is_active' => true, 'sort_order' => $sort,
            ]);
        }
        AdSlot::query()->create([
            'placement' => 'landing', 'name' => 'Nonaktif', 'platform' => 'X',
            'ad_type' => 'banner', 'position' => 'top', 'render_mode' => 'iframe',
            'code' => '<div></div>', 'is_active' => false, 'sort_order' => 0,
        ]);

        $service = app(AdSlotService::class);
        $this->assertSame(['Landing 1', 'Landing 2'], $service->activeSlots('landing')->pluck('name')->all());
        $this->assertSame(['top', 'bottom'], $service->groupedByPosition('landing')->keys()->all());

        Setting::query()->updateOrCreate(['key' => 'landing_ads_enabled'], ['value' => '0']);
        $this->assertTrue($service->activeSlots('landing')->isEmpty());
    }
}
