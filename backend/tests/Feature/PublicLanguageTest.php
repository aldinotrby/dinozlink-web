<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\EarningRecord;
use App\Models\Setting;
use App\Models\Shortlink;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Bahasa publik/member tidak boleh menyebut sumber pendapatan.
 * Istilah internal hanya boleh tampil di Panel Admin pemilik.
 */
class PublicLanguageTest extends TestCase
{
    use RefreshDatabase;

    private const FORBIDDEN = [
        'iklan',
        'pengiklan',
        'penyedia iklan',
        'jaringan iklan',
        'pool iklan',
        'pendapatan iklan',
        'pendapatan provider',
        'rekonsiliasi',
        'adsterra',
        'monetag',
        'hilltopads',
        'clickadu',
        'adsense',
    ];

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

    private function assertClean(string $content, string $surface): void
    {
        $lower = mb_strtolower($content);
        foreach (self::FORBIDDEN as $term) {
            $this->assertStringNotContainsString($term, $lower, "{$surface} masih menyebut '{$term}'");
        }
    }

    public function test_public_pages_use_neutral_validation_language(): void
    {
        foreach (['/', '/legal/terms', '/legal/privacy', '/legal/payment', '/legal/anti-fraud', '/report-abuse', '/preview-iklan/landing'] as $url) {
            $response = $this->get($url);
            $response->assertOk();
            $this->assertClean($response->getContent(), $url);
        }

        $this->get('/')
            ->assertSee('Tahap 3 · Terverifikasi', false)
            ->assertSee('lolos tahap validasi', false)
            ->assertSee('Rp35.000', false);
    }

    public function test_article_page_uses_neutral_language(): void
    {
        Setting::query()->updateOrCreate(['key' => 'article_1_seconds'], ['value' => '0']);
        Article::query()->updateOrCreate(
            ['stage' => 1],
            [
                'slug' => 'artikel-tahap-1',
                'title' => 'Artikel Tahap Satu',
                'excerpt' => 'Ringkasan.',
                'body' => "Paragraf pembuka.\n\n## Subjudul\n\nParagraf isi yang cukup panjang untuk dibaca pengunjung.",
                'cover_url' => null,
                'author_name' => 'Redaksi DinozLink',
                'is_published' => true,
                'published_at' => now()->subDay(),
            ]
        );
        $owner = User::factory()->create();
        Shortlink::query()->create([
            'user_id' => $owner->id,
            'code' => 'bahasa123',
            'destination_url' => 'https://example.com/tujuan',
            'title' => 'Contoh',
            'status' => 'active',
        ]);

        $response = $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.9'])
            ->get('/bahasa123');
        $response->assertOk();
        $this->assertClean($response->getContent(), 'artikel');
    }

    public function test_member_wallet_api_sanitizes_old_rejection_reason(): void
    {
        $user = User::factory()->create();
        Wallet::query()->create([
            'user_id' => $user->id,
            'currency' => 'IDR',
            'available_balance' => 0,
            'pending_balance' => 0,
            'reserved_balance' => 0,
        ]);
        $link = Shortlink::query()->create([
            'user_id' => $user->id,
            'code' => 'wallet123',
            'destination_url' => 'https://example.com/tujuan',
            'title' => 'Contoh',
            'status' => 'active',
        ]);
        EarningRecord::query()->create([
            'user_id' => $user->id,
            'shortlink_id' => $link->id,
            'amount' => 35,
            'currency' => 'IDR',
            'cpm_snapshot' => 35000,
            'status' => 'reconciliation_rejected',
            'rejection_reason' => 'Rata-rata pendapatan provider Rp40,00 per klik kandidat di bawah ambang rekonsiliasi.',
        ]);

        $response = $this->actingAs($user)->getJson('/api/wallet');
        $response->assertOk();
        $this->assertClean($response->getContent(), 'api wallet member');
        $response->assertJsonPath('data.earnings.0.rejection_reason', 'Klik tidak lolos tahap validasi periode.');
    }
}
