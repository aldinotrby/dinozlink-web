<?php

namespace Tests\Feature;

use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LandingPageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'app.url' => 'http://dinozlink.test',
            'dinozlink.frontend_url' => 'http://localhost:5173',
        ]);
        Setting::query()->updateOrCreate(['key' => 'publisher_cpm_idr'], ['value' => '35000']);
        Setting::query()->updateOrCreate(['key' => 'minimum_withdrawal_idr'], ['value' => '20000']);
    }

    public function test_landing_page_shows_complete_professional_content(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('Ubah tautan menjadi', false)
            ->assertSee('Cara kerja', false)
            ->assertSee('id="tutorial"', false)
            ->assertSee('Cara membuat link', false)
            ->assertSee('tombol logo DinozLink di tengah navigasi bawah', false)
            ->assertSee('Buat shortlink', false)
            ->assertSee('Bagikan tautan', false)
            ->assertSee('Pengunjung melewati perantara', false)
            ->assertSee('Pantau &amp; tarik saldo', false)
            ->assertSee('Fitur utama', false)
            ->assertSee('Alias khusus', false)
            ->assertSee('QR code siap unduh', false)
            ->assertSee('Statistik empat lapis', false)
            ->assertSee('Wallet ledger transparan', false)
            ->assertSee('Dashboard publisher', false)
            ->assertSee('Kalkulator estimasi', false)
            ->assertSee('Tarif member &amp; pembayaran', false)
            ->assertSee('Rp35.000', false)
            ->assertSee('Rp35', false)
            ->assertSee('50.000 klik valid = Rp1.750.000', false)
            ->assertSee('Negara berlaku', false)
            ->assertSee('Semua negara', false)
            ->assertSee('berlaku sama untuk trafik dari negara mana pun', false)
            ->assertSee('Tidak semua klik', false)
            ->assertSee('Klik kandidat', false)
            ->assertSee('Untuk siapa', false)
            ->assertSee('Keamanan &amp; anti-fraud', false)
            ->assertSee('Pertanyaan umum', false)
            ->assertSee('Mulai ubah tautan Anda jadi penghasilan terukur.', false);
    }

    public function test_landing_page_uses_settings_and_honest_cpm_disclaimer(): void
    {
        Setting::query()->updateOrCreate(['key' => 'publisher_cpm_idr'], ['value' => '12500']);
        Setting::query()->updateOrCreate(['key' => 'minimum_withdrawal_idr'], ['value' => '50000']);

        $this->get('/')
            ->assertOk()
            ->assertSee('Rp12.500', false)
            ->assertSee('Rp50.000', false)
            ->assertSee('earning hanya masuk saldo pending setelah klik lolos tahap validasi', false)
            ->assertSee('id="billable-range"', false)
            ->assertSee('id="calc-amount"', false)
            ->assertDontSee('testimoni', false);
    }

    public function test_landing_page_uses_official_logo_and_solid_brand_colors(): void
    {
        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('images/logo-dinozlink.svg', false)
            ->assertSee('favicon.svg', false)
            ->assertSee('Logo DinozLink', false)
            ->assertSee('#0b2a3f', false)
            ->assertSee('#0e8fa8', false)
            ->assertSee('prefers-reduced-motion', false)
            ->assertDontSee('gradient', false)
            ->assertDontSee('#7c3aed', false)
            ->assertDontSee('#db2777', false)
            ->assertDontSee('#f59e0b', false);
    }

    public function test_public_legal_and_report_pages_use_logo_layout(): void
    {
        $this->get('/legal/payment')
            ->assertOk()
            ->assertSee('berlaku sama untuk trafik dari negara mana pun', false)
            ->assertSee('images/logo-dinozlink.svg', false)
            ->assertDontSee('gradient', false);

        $this->get('/report-abuse')
            ->assertOk()
            ->assertSee('images/logo-dinozlink.svg', false)
            ->assertSee('Laporkan tautan berbahaya.', false)
            ->assertDontSee('gradient', false);
    }
}
