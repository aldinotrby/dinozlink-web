<?php

namespace Tests\Feature;

use App\Models\AdSlot;
use App\Models\Article;
use App\Models\EarningRecord;
use App\Models\MonetizationSession;
use App\Models\Setting;
use App\Models\Shortlink;
use App\Models\ShortlinkEvent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class ArticleFlowTest extends TestCase
{
    use RefreshDatabase;

    private string $ip = '203.0.113.77';

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'app.url' => 'http://dinozlink.test',
            'dinozlink.frontend_url' => 'http://localhost:5173',
            'dinozlink.shortlink_base_url' => 'http://go.dinozlink.test',
            'dinozlink.visitor_hash_key' => 'testing-visitor-hash-key',
        ]);
        // Alur cepat: tanpa waktu tunggu kecuali test min-time khusus.
        $this->setSetting('article_stages_count', '3');
        $this->setSetting('article_min_seconds', '0');
        $this->setSetting('article_1_seconds', '0');
        $this->setSetting('article_2_seconds', '0');
        $this->setSetting('article_3_seconds', '0');
        $this->setSetting('final_countdown_seconds', '0');
        $this->setSetting('scroll_required', '1');
        $this->setSetting('publisher_cpm_idr', '10000');
        $this->setSetting('duplicate_window_hours', '24');

        foreach ([1 => 'Satu', 2 => 'Dua', 3 => 'Tiga'] as $stage => $label) {
            Article::query()->updateOrCreate(
                ['stage' => $stage],
                [
                    'slug' => 'artikel-tahap-'.$stage,
                    'title' => 'Artikel Tahap '.$label,
                    'excerpt' => 'Ringkasan artikel tahap '.$label.'.',
                    'body' => "Paragraf pembuka tahap {$label}.\n\n## Subjudul Tahap {$label}\n\nParagraf isi tahap {$label} yang cukup panjang untuk dibaca pengunjung.\n\nParagraf penutup tahap {$label}.",
                    'cover_url' => null,
                    'author_name' => 'Redaksi DinozLink',
                    'is_published' => true,
                    'published_at' => now()->subDay(),
                ]
            );
        }
    }

    public function test_three_article_stages_then_final_records_candidate_and_awaiting_earning_once(): void
    {
        $owner = User::factory()->create();
        $link = $this->makeLink($owner, 'artikel123');

        $page = $this->visit($link)
            ->assertOk()
            ->assertSee('Langkah 1 dari 4')
            ->assertSee('Artikel Tahap Satu')
            ->assertSee('Subjudul Tahap Satu');
        $this->assertDatabaseHas('shortlink_events', [
            'shortlink_id' => $link->id,
            'status' => 'raw_visit',
        ]);

        $page = $this->advance($link, $page)->assertOk()
            ->assertSee('Langkah 2 dari 4')
            ->assertSee('Artikel Tahap Dua');

        $page = $this->advance($link, $page)->assertOk()
            ->assertSee('Langkah 3 dari 4')
            ->assertSee('Artikel Tahap Tiga');

        $page = $this->advance($link, $page)->assertOk()
            ->assertSee('Langkah terakhir')
            ->assertSee('Langkah 4 dari 4')
            ->assertDontSee('Generate')
            ->assertSee('Klik untuk ke Link Tujuan');

        $finalToken = $this->extractToken($page->getContent());
        $this->postAsVisitor('/'.$link->code.'/tujuan', ['token' => $finalToken])
            ->assertRedirect('https://example.com/tujuan');

        $this->assertSame(1, ShortlinkEvent::query()->where('status', 'candidate_click')->count());
        $this->assertSame(0, ShortlinkEvent::query()->whereIn('status', ['valid_click', 'billable_event'])->count());
        $this->assertSame(1, EarningRecord::query()->count());
        $this->assertDatabaseHas('earning_records', [
            'user_id' => $owner->id,
            'shortlink_id' => $link->id,
            'amount' => '10.000000',
            'estimated_amount' => '10.000000',
            'status' => 'awaiting_reconciliation',
        ]);
        $this->assertDatabaseHas('monetization_sessions', [
            'shortlink_id' => $link->id,
            'status' => 'completed',
            'current_stage' => 4,
            'total_stages' => 3,
        ]);

        // Token final yang sama tidak bisa menghasilkan earning kedua.
        $this->postAsVisitor('/'.$link->code.'/tujuan', ['token' => $finalToken])
            ->assertStatus(410);
        $this->assertSame(1, EarningRecord::query()->count());
        $this->assertSame(1, ShortlinkEvent::query()->where('status', 'candidate_click')->count());
    }

    public function test_destination_url_never_appears_on_article_final_or_interstitial_pages(): void
    {
        $owner = User::factory()->create();
        $destination = 'https://tujuan-rahasia.example.org/watch?v=JANGAN-BOCOR';
        $link = Shortlink::factory()->for($owner)->create([
            'code' => 'rahasia123',
            'destination_url' => $destination,
        ]);

        // Artikel 1-3 dan halaman final tidak boleh memuat URL/host tujuan
        // dalam bentuk apa pun (teks, href, title, data attribute, komentar)
        // sebelum pengunjung menekan tombol tujuan.
        $page = $this->visit($link)->assertOk();
        foreach ([1, 2, 3] as $stage) {
            $page->assertDontSee($destination, false)
                ->assertDontSee('tujuan-rahasia.example.org', false)
                ->assertDontSee('JANGAN-BOCOR', false);
            $page = $this->advance($link, $page)->assertOk();
        }

        $page->assertSee('Klik untuk ke Link Tujuan')
            ->assertDontSee('Anda akan diarahkan ke', false)
            ->assertDontSee($destination, false)
            ->assertDontSee('tujuan-rahasia.example.org', false)
            ->assertDontSee('JANGAN-BOCOR', false);

        // Interstitial lama juga tidak menampilkan URL tujuan.
        $interstitial = view('redirect.interstitial', [
            'link' => $link,
            'token' => 'token-uji',
            'countdown' => 5,
            'minWaitTimestamp' => now()->addSeconds(5)->timestamp,
            'frontendUrl' => 'http://localhost:5173',
            'adSlot' => ['html' => null, 'label' => 'Ruang iklan'],
        ])->render();
        $this->assertStringNotContainsString($destination, $interstitial);
        $this->assertStringNotContainsString('tujuan-rahasia.example.org', $interstitial);
        $this->assertStringNotContainsString('JANGAN-BOCOR', $interstitial);

        // Redirect server-side setelah tombol tujuan tetap menuju URL asli.
        $finalToken = $this->extractToken($page->getContent());
        $this->postAsVisitor('/'.$link->code.'/tujuan', ['token' => $finalToken])
            ->assertRedirect($destination);
    }

    public function test_article_and_final_use_compact_footer_and_small_continue_button(): void
    {
        $link = $this->makeLink(User::factory()->create(), 'footer123');

        $page = $this->visit($link)->assertOk()
            ->assertSee('foot-mini', false)
            ->assertDontSee('class="foot-grid"', false)
            ->assertSee('id="article-end"', false)
            ->assertSee('IntersectionObserver', false)
            ->assertSee('.continue-button{width:auto;min-width:190px', false);

        $page = $this->advance($link, $page);
        $page = $this->advance($link, $page);
        $this->advance($link, $page)->assertOk()
            ->assertSee('foot-mini', false)
            ->assertDontSee('class="foot-grid"', false)
            ->assertSee('.final-button{width:auto;min-width:220px', false);

        // Landing tetap memakai footer lengkap.
        $this->get('/')->assertOk()->assertSee('class="foot-grid"', false);
    }

    public function test_jumping_straight_to_destination_from_first_stage_is_rejected(): void
    {
        $link = $this->makeLink(User::factory()->create(), 'lompat123');

        $page = $this->visit($link)->assertOk()->assertSee('Langkah 1 dari 4');
        $token = $this->extractToken($page->getContent());

        $this->postAsVisitor('/'.$link->code.'/tujuan', ['token' => $token])
            ->assertStatus(422)
            ->assertSee('Selesaikan semua langkah artikel');

        $this->assertSame(0, ShortlinkEvent::query()->where('status', 'candidate_click')->count());
        $this->assertSame(0, EarningRecord::query()->count());
        $this->assertDatabaseHas('monetization_sessions', [
            'shortlink_id' => $link->id,
            'status' => 'pending',
            'current_stage' => 1,
        ]);

        // Sesi tidak rusak: token yang sama masih bisa lanjut normal.
        $this->postAsVisitor('/'.$link->code.'/lanjut', [
            'token' => $token,
            'stage' => 1,
            'scroll_completed' => 1,
        ])->assertOk()->assertSee('Langkah 2 dari 4');
    }

    public function test_old_stage_token_cannot_be_reused_after_rotation(): void
    {
        $link = $this->makeLink(User::factory()->create(), 'rotasi123');

        $page = $this->visit($link)->assertOk();
        $oldToken = $this->extractToken($page->getContent());

        $this->advance($link, $page)->assertOk()->assertSee('Langkah 2 dari 4');

        $this->postAsVisitor('/'.$link->code.'/lanjut', [
            'token' => $oldToken,
            'stage' => 1,
            'scroll_completed' => 1,
        ])->assertStatus(422)->assertSee('Token tidak valid');

        $this->assertDatabaseHas('shortlink_events', [
            'shortlink_id' => $link->id,
            'status' => 'invalid_click',
            'reason' => 'token_invalid',
        ]);
        $this->assertDatabaseHas('monetization_sessions', [
            'shortlink_id' => $link->id,
            'status' => 'pending',
            'current_stage' => 2,
        ]);
    }

    public function test_server_min_time_rejects_advancing_too_fast(): void
    {
        $this->setSetting('article_1_seconds', '60');
        $link = $this->makeLink(User::factory()->create(), 'tunggu123');

        $page = $this->visit($link)->assertOk();
        $token = $this->extractToken($page->getContent());

        $this->postAsVisitor('/'.$link->code.'/lanjut', [
            'token' => $token,
            'stage' => 1,
            'scroll_completed' => 1,
        ])->assertStatus(422)->assertSee('Tunggu');

        $this->assertDatabaseHas('monetization_sessions', [
            'shortlink_id' => $link->id,
            'status' => 'pending',
            'current_stage' => 1,
        ]);

        MonetizationSession::query()->update(['min_wait_until' => now()->subSecond()]);
        $this->postAsVisitor('/'.$link->code.'/lanjut', [
            'token' => $token,
            'stage' => 1,
            'scroll_completed' => 1,
        ])->assertOk()->assertSee('Langkah 2 dari 4');
    }

    public function test_scroll_required_rejects_without_scroll_completed(): void
    {
        $link = $this->makeLink(User::factory()->create(), 'scroll123');

        $page = $this->visit($link)->assertOk();
        $token = $this->extractToken($page->getContent());

        $this->postAsVisitor('/'.$link->code.'/lanjut', [
            'token' => $token,
            'stage' => 1,
            'scroll_completed' => 0,
        ])->assertStatus(422)->assertSee('Scroll ke bawah');

        $this->assertDatabaseHas('monetization_sessions', [
            'shortlink_id' => $link->id,
            'current_stage' => 1,
        ]);

        // Dengan scroll selesai, tahap yang sama bisa dilanjutkan.
        $page = $this->postAsVisitor('/'.$link->code.'/lanjut', [
            'token' => $token,
            'stage' => 1,
            'scroll_completed' => 1,
        ])->assertOk()->assertSee('Langkah 2 dari 4');

        // Bila admin mematikan syarat scroll, lanjut tanpa scroll diterima.
        $this->setSetting('scroll_required', '0');
        $this->postAsVisitor('/'.$link->code.'/lanjut', [
            'token' => $this->extractToken($page->getContent()),
            'stage' => 2,
        ])->assertOk()->assertSee('Langkah 3 dari 4');
    }

    public function test_active_slots_show_on_article_and_landing_inactive_do_not(): void
    {
        $this->makeSlot('article_1', 'top', '<div>IKLAN-ARTIKEL-AKTIF</div>', true);
        $this->makeSlot('article_1', 'bottom', '<div>IKLAN-ARTIKEL-NONAKTIF</div>', false);
        $this->makeSlot('landing', 'top', '<div>IKLAN-LANDING-AKTIF</div>', true);
        $this->makeSlot('landing', 'bottom', '<div>IKLAN-LANDING-NONAKTIF</div>', false);

        $link = $this->makeLink(User::factory()->create(), 'iklan123');
        $this->visit($link)->assertOk()
            ->assertSee('IKLAN-ARTIKEL-AKTIF', false)
            ->assertSee('<span class="ad-slot-label">Konten tambahan</span>', false)
            ->assertDontSee('IKLAN-ARTIKEL-NONAKTIF', false);

        $this->get('/')->assertOk()
            ->assertSee('IKLAN-LANDING-AKTIF', false)
            ->assertDontSee('IKLAN-LANDING-NONAKTIF', false);

        // Saklar admin mematikan iklan landing sepenuhnya.
        $this->setSetting('landing_ads_enabled', '0');
        $this->get('/')->assertOk()->assertDontSee('IKLAN-LANDING-AKTIF', false);
    }

    public function test_iframe_slot_is_isolated_in_sandboxed_srcdoc(): void
    {
        $this->makeSlot('article_1', 'middle', '<b>dalam-iframe</b>', true, 'iframe');

        $link = $this->makeLink(User::factory()->create(), 'iframe123');
        $this->visit($link)->assertOk()
            ->assertSee('sandbox="allow-scripts allow-popups allow-popups-to-escape-sandbox"', false)
            ->assertSee('srcdoc="&lt;b&gt;dalam-iframe&lt;/b&gt;"', false);
    }

    public function test_landing_and_article_without_slots_have_no_ad_label(): void
    {
        $this->get('/')->assertOk()->assertDontSee('<span class="ad-slot-label">Konten tambahan</span>', false);

        $link = $this->makeLink(User::factory()->create(), 'tanpaiklan1');
        $this->visit($link)->assertOk()->assertDontSee('<span class="ad-slot-label">Konten tambahan</span>', false);
    }

    public function test_ad_preview_shows_active_slots_with_noindex(): void
    {
        $this->makeSlot('final', 'top', '<div>IKLAN-FINAL-PRATINJAU</div>', true);
        $this->makeSlot('final', 'bottom', '<div>IKLAN-FINAL-NONAKTIF</div>', false);

        $this->get('/preview-iklan/final')->assertOk()
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow')
            ->assertSee('Pratinjau')
            ->assertSee('IKLAN-FINAL-PRATINJAU', false)
            ->assertDontSee('IKLAN-FINAL-NONAKTIF', false);

        $this->get('/preview-iklan/placement-aneh')->assertNotFound();
    }

    public function test_fallback_article_is_used_when_stage_not_published(): void
    {
        Article::query()->delete();
        $this->setSetting('article_stages_count', '1');

        $link = $this->makeLink(User::factory()->create(), 'fallback1');
        $page = $this->visit($link)->assertOk()
            ->assertSee('Langkah 1 dari 2')
            ->assertSee('Mengatur Ruang Kerja Digital yang Rapi');

        $this->advance($link, $page)->assertOk()->assertSee('Langkah terakhir');
    }

    public function test_stage_count_setting_is_clamped_between_one_and_three(): void
    {
        $owner = User::factory()->create();

        $this->setSetting('article_stages_count', '9');
        $link = $this->makeLink($owner, 'clampatas1');
        $this->visit($link)->assertOk()->assertSee('Langkah 1 dari 4');

        $this->setSetting('article_stages_count', '0');
        $link = $this->makeLink($owner, 'clampbawah1');
        $this->visit($link)->assertOk()->assertSee('Langkah 1 dari 2');
    }

    private function makeLink(User $owner, string $code): Shortlink
    {
        return Shortlink::factory()->for($owner)->create([
            'code' => $code,
            'destination_url' => 'https://example.com/tujuan',
        ]);
    }

    private function makeSlot(string $placement, string $position, string $code, bool $active, string $renderMode = 'page_script'): AdSlot
    {
        return AdSlot::query()->create([
            'placement' => $placement,
            'name' => 'Slot '.$placement.' '.$position.($active ? ' aktif' : ' nonaktif'),
            'platform' => 'manual',
            'ad_type' => 'banner',
            'position' => $position,
            'render_mode' => $renderMode,
            'code' => $code,
            'is_active' => $active,
            'sort_order' => 0,
        ]);
    }

    private function visit(Shortlink $link): TestResponse
    {
        return $this->withServerVariables(['REMOTE_ADDR' => $this->ip])
            ->withHeaders(['User-Agent' => 'Mozilla/5.0 Chrome/120.0'])
            ->get('/'.$link->code);
    }

    private function postAsVisitor(string $uri, array $data): TestResponse
    {
        return $this->withServerVariables(['REMOTE_ADDR' => $this->ip])
            ->withHeaders(['User-Agent' => 'Mozilla/5.0 Chrome/120.0'])
            ->post($uri, $data);
    }

    private function advance(Shortlink $link, TestResponse $page): TestResponse
    {
        $html = $page->getContent();

        return $this->postAsVisitor('/'.$link->code.'/lanjut', [
            'token' => $this->extractToken($html),
            'stage' => $this->extractStage($html),
            'scroll_completed' => 1,
        ]);
    }

    private function extractToken(string $html): string
    {
        preg_match('/name="token" value="([^"]+)"/', $html, $matches);
        $this->assertNotEmpty($matches[1] ?? null, 'Token monetisasi tidak ditemukan di halaman.');

        return $matches[1];
    }

    private function extractStage(string $html): int
    {
        preg_match('/name="stage" value="(\d+)"/', $html, $matches);
        $this->assertNotEmpty($matches[1] ?? null, 'Stage tidak ditemukan di halaman artikel.');

        return (int) $matches[1];
    }

    private function setSetting(string $key, string $value): void
    {
        Setting::query()->updateOrCreate(['key' => $key], ['value' => $value]);
    }
}
