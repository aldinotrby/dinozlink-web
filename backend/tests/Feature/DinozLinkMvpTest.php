<?php

namespace Tests\Feature;

use App\Models\EarningRecord;
use App\Models\MonetizationSession;
use App\Models\Setting;
use App\Models\Shortlink;
use App\Models\ShortlinkEvent;
use App\Models\User;
use App\Models\Wallet;
use App\Models\Withdrawal;
use App\Services\WalletService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use LogicException;
use Tests\TestCase;

class DinozLinkMvpTest extends TestCase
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
            'sanctum.stateful' => ['localhost:5173'],
        ]);
        $this->withHeaders(['Referer' => 'http://localhost:5173/login']);
        $this->setSetting('countdown_seconds', '0');
        // Alur artikel bertahap tanpa waktu tunggu untuk test umum;
        // test countdown khusus mengatur ulang nilainya.
        $this->setSetting('article_min_seconds', '0');
        $this->setSetting('article_1_seconds', '0');
        $this->setSetting('article_2_seconds', '0');
        $this->setSetting('article_3_seconds', '0');
        $this->setSetting('final_countdown_seconds', '0');
        $this->setSetting('publisher_cpm_idr', '10000');
        $this->setSetting('minimum_withdrawal_idr', '20000');
        $this->setSetting('withdrawal_fee_idr', '0');
        $this->setSetting('duplicate_window_hours', '24');
    }

    public function test_register_login_me_and_logout_use_session_auth(): void
    {
        $this->postJson('/api/auth/register', [
            'name' => 'Publisher Satu',
            'email' => 'publisher@example.com',
            'city' => 'Surabaya',
            'password' => 'Password#123',
            'password_confirmation' => 'Password#123',
        ])->assertCreated()
            ->assertJsonPath('data.user.email', 'publisher@example.com')
            ->assertJsonPath('data.user.city', 'Surabaya');

        $this->getJson('/api/auth/me')->assertOk()->assertJsonPath('data.user.role', 'user');
        $this->postJson('/api/auth/logout')->assertOk();
        $this->getJson('/api/auth/me')->assertUnauthorized();

        $this->postJson('/api/auth/login', [
            'email' => 'publisher@example.com',
            'password' => 'Password#123',
        ])->assertOk()->assertJsonPath('data.user.email', 'publisher@example.com');
    }

    public function test_suspended_user_cannot_login(): void
    {
        User::factory()->suspended()->create([
            'email' => 'suspended@example.com',
            'password' => 'password123',
        ]);

        $this->postJson('/api/auth/login', [
            'email' => 'suspended@example.com',
            'password' => 'password123',
        ])->assertUnprocessable()->assertJsonValidationErrors('email');
    }

    public function test_shortlink_crud_is_scoped_to_owner(): void
    {
        $owner = User::factory()->create();
        $other = User::factory()->create();

        $response = $this->actingAs($owner)->postJson('/api/shortlinks', [
            'destination_url' => 'https://example.com/artikel',
            'alias' => 'artikel-satu',
            'title' => 'Artikel Satu',
            'notes' => 'Catatan internal',
        ])->assertCreated()->assertJsonPath('data.code', 'artikel-satu');

        $publicId = $response->json('data.id');

        $this->actingAs($other)->getJson('/api/shortlinks/'.$publicId)->assertNotFound();
        $this->actingAs($other)->patchJson('/api/shortlinks/'.$publicId, ['title' => 'Diambil alih'])->assertNotFound();
        $this->actingAs($other)->deleteJson('/api/shortlinks/'.$publicId)->assertNotFound();

        $this->actingAs($owner)->patchJson('/api/shortlinks/'.$publicId, [
            'title' => 'Artikel Diperbarui',
            'status' => 'disabled',
        ])->assertOk()->assertJsonPath('data.title', 'Artikel Diperbarui')
            ->assertJsonPath('data.status', 'disabled');

        $this->actingAs($owner)->deleteJson('/api/shortlinks/'.$publicId)->assertOk();
        $this->assertSoftDeleted('shortlinks', ['public_id' => $publicId]);
    }

    public function test_destination_url_and_reserved_alias_validation(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        foreach ([
            'javascript:alert(1)',
            'data:text/html,hello',
            'ftp://example.com/file',
            'http://localhost/admin',
            'http://127.0.0.1/admin',
            'http://169.254.169.254/latest/meta-data',
            'http://[::1]/admin',
            'http://[fe80::1]/admin',
            'http://[fd00::1]/admin',
            'http://[2001:db8::1]/admin',
            'https://dinozlink.test/loop',
            'https://go.dinozlink.test/loop',
        ] as $url) {
            $this->postJson('/api/shortlinks', ['destination_url' => $url])
                ->assertUnprocessable()
                ->assertJsonValidationErrors('destination_url');
        }

        $this->postJson('/api/shortlinks', [
            'destination_url' => 'https://example.com',
            'alias' => 'admin',
        ])->assertUnprocessable()->assertJsonValidationErrors('alias');
    }

    public function test_redirect_countdown_token_candidate_click_and_awaiting_earning(): void
    {
        $this->setSetting('article_1_seconds', '5');
        $this->setSetting('article_2_seconds', '5');
        $this->setSetting('article_3_seconds', '5');
        $this->setSetting('final_countdown_seconds', '5');
        $owner = User::factory()->create();
        $link = Shortlink::factory()->for($owner)->create([
            'code' => 'promo123',
            'destination_url' => 'https://example.com/promo',
        ]);
        $asVisitor = fn () => $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.10'])
            ->withHeaders(['User-Agent' => 'Mozilla/5.0 Chrome/120.0']);

        $page = $asVisitor()->get('/promo123')
            ->assertOk()
            ->assertSee('Langkah 1 dari 4');

        $token = $this->extractToken($page->getContent());
        $this->assertDatabaseHas('shortlink_events', [
            'shortlink_id' => $link->id,
            'status' => 'raw_visit',
        ]);

        // Terlalu cepat: server menolak dan merender ulang tahap yang sama.
        $asVisitor()->post('/promo123/lanjut', [
            'token' => $token,
            'stage' => 1,
            'scroll_completed' => 1,
        ])->assertStatus(422)->assertSee('Tunggu');

        // Lewati waktu tunggu tiap tahap, jalan sampai halaman final.
        for ($stage = 1; $stage <= 3; $stage++) {
            MonetizationSession::query()->update(['min_wait_until' => now()->subSecond()]);
            $page = $asVisitor()->post('/promo123/lanjut', [
                'token' => $token,
                'stage' => $stage,
                'scroll_completed' => 1,
            ])->assertOk();
            $token = $this->extractToken($page->getContent());
        }
        $page->assertSee('Langkah terakhir')->assertSee('Klik untuk ke Link Tujuan')->assertDontSee('Generate');

        // Countdown final juga ditegakkan server sebelum ke tujuan.
        $asVisitor()->post('/promo123/tujuan', ['token' => $token])
            ->assertStatus(422)->assertSee('Tunggu');

        MonetizationSession::query()->update(['min_wait_until' => now()->subSecond()]);
        $asVisitor()->post('/promo123/tujuan', ['token' => $token])
            ->assertRedirect('https://example.com/promo');

        // Lolos anti-fraud hanya kandidat: belum valid/billable dan
        // belum ada kredit wallet sebelum rekonsiliasi provider.
        $this->assertDatabaseHas('shortlink_events', ['shortlink_id' => $link->id, 'status' => 'candidate_click']);
        $this->assertSame(0, ShortlinkEvent::query()->whereIn('status', ['valid_click', 'billable_event'])->count());
        $this->assertDatabaseHas('earning_records', [
            'user_id' => $owner->id,
            'shortlink_id' => $link->id,
            'amount' => '10.000000',
            'estimated_amount' => '10.000000',
            'status' => 'awaiting_reconciliation',
            'reconciliation_date' => now((string) config('app.timezone'))->toDateString(),
        ]);
        $this->assertDatabaseMissing('wallet_transactions', ['user_id' => $owner->id]);
        $this->assertTrue(
            Wallet::query()->where('user_id', $owner->id)
                ->where('pending_balance', '>', 0)->doesntExist()
        );

        // Reusing the same token is invalid and does not create another earning.
        $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.10'])
            ->withHeaders(['User-Agent' => 'Mozilla/5.0 Chrome/120.0'])
            ->post('/promo123/tujuan', ['token' => $token])
            ->assertStatus(410);
        $this->assertSame(1, EarningRecord::query()->count());
        $this->assertDatabaseHas('shortlink_events', [
            'shortlink_id' => $link->id,
            'status' => 'invalid_click',
            'reason' => 'token_reused',
        ]);
    }

    public function test_duplicate_and_self_click_are_invalid(): void
    {
        $owner = User::factory()->create();
        $link = Shortlink::factory()->for($owner)->create([
            'code' => 'duplikat1',
            'destination_url' => 'https://example.com/tujuan',
        ]);

        $this->completeRedirect($link, '198.51.100.20');
        $this->completeRedirect($link, '198.51.100.20');

        $this->assertSame(1, ShortlinkEvent::query()->where('status', 'candidate_click')->count());
        $this->assertDatabaseHas('shortlink_events', [
            'shortlink_id' => $link->id,
            'status' => 'invalid_click',
            'reason' => 'duplicate_ip',
        ]);

        $this->actingAs($owner);
        $this->completeRedirect($link, '198.51.100.21');
        $this->assertDatabaseHas('shortlink_events', [
            'shortlink_id' => $link->id,
            'status' => 'invalid_click',
            'reason' => 'self_click',
        ]);
    }

public function test_same_ip_with_different_browser_is_still_duplicate(): void
    {
        $link = Shortlink::factory()->for(User::factory()->create())->create([
            'code' => 'antiip123',
            'destination_url' => 'https://example.com/tujuan',
        ]);

        $this->completeRedirect($link, '198.51.100.30', ['ua' => 'Mozilla/5.0 Chrome/120.0']);
        // IP sama, browser/User-Agent diganti: tetap duplikat.
        $this->completeRedirect($link, '198.51.100.30', ['ua' => 'Mozilla/5.0 Firefox/121.0']);
        // IP asli sama, X-Forwarded-For dipalsukan: header diabaikan.
        $this->completeRedirect($link, '198.51.100.30', ['xff' => '203.0.113.99']);

        $this->assertSame(1, ShortlinkEvent::query()->where('status', 'candidate_click')->count());
        $this->assertSame(2, ShortlinkEvent::query()
            ->where('status', 'invalid_click')->where('reason', 'duplicate_ip')->count());
    }

    public function test_changing_ip_with_same_device_cookie_or_fingerprint_is_duplicate(): void
    {
        $link = Shortlink::factory()->for(User::factory()->create())->create([
            'code' => 'antivpn12',
            'destination_url' => 'https://example.com/tujuan',
        ]);
        $cookie = str_repeat('a', 48);
        $fingerprint = hash('sha256', 'perangkat-satu');

        $this->completeRedirect($link, '198.51.100.40', ['cookie' => $cookie, 'fingerprint' => $fingerprint]);
        // Pindah IP (VPN) tapi browser/perangkat sama: cookie mengenalinya.
        $this->completeRedirect($link, '203.0.113.40', ['cookie' => $cookie]);
        // Pindah IP dan cookie dihapus (cookie baru): fingerprint
        // perangkat tetap mengenalinya.
        $this->completeRedirect($link, '192.0.2.40', [
            'cookie' => str_repeat('x', 48),
            'fingerprint' => $fingerprint,
        ]);
        // IP, cookie, dan fingerprint benar-benar baru: boleh terhitung.
        $this->completeRedirect($link, '192.0.2.41', [
            'cookie' => str_repeat('b', 48),
            'fingerprint' => hash('sha256', 'perangkat-dua'),
        ]);

        $this->assertSame(2, ShortlinkEvent::query()->where('status', 'candidate_click')->count());
        $this->assertDatabaseHas('shortlink_events', ['reason' => 'duplicate_device']);
        $this->assertDatabaseHas('shortlink_events', ['reason' => 'duplicate_fingerprint']);
    }

    public function test_duplicate_window_expires_after_24_hours(): void
    {
        $link = Shortlink::factory()->for(User::factory()->create())->create([
            'code' => 'anti24jam',
            'destination_url' => 'https://example.com/tujuan',
        ]);

        $this->completeRedirect($link, '198.51.100.50');
        ShortlinkEvent::query()->where('status', 'candidate_click')
            ->update(['created_at' => now()->subHours(25)]);
        $this->completeRedirect($link, '198.51.100.50');

        $this->assertSame(2, ShortlinkEvent::query()->where('status', 'candidate_click')->count());
    }

    public function test_owner_device_is_self_click_even_when_logged_out(): void
    {
        $owner = User::factory()->create();
        $cookie = str_repeat('c', 48);
        $owner->forceFill([
            'last_login_device_hash' => app(\App\Services\VisitorIdentityService::class)
                ->hash('device|'.$cookie),
        ])->save();
        $link = Shortlink::factory()->for($owner)->create([
            'code' => 'antiself1',
            'destination_url' => 'https://example.com/tujuan',
        ]);

        $this->completeRedirect($link, '198.51.100.60', ['cookie' => $cookie]);

        $this->assertSame(0, ShortlinkEvent::query()->where('status', 'candidate_click')->count());
        $this->assertDatabaseHas('shortlink_events', ['reason' => 'self_click']);
    }

    public function test_disabled_and_expired_links_return_gone(): void
    {
        $owner = User::factory()->create();
        Shortlink::factory()->for($owner)->create(['code' => 'nonaktif1', 'status' => 'disabled']);
        Shortlink::factory()->for($owner)->create(['code' => 'kedaluwarsa1', 'expires_at' => now()->subMinute()]);

        $this->get('/nonaktif1')->assertStatus(410);
        $this->get('/kedaluwarsa1')->assertStatus(410);
        $this->get('/tidakada123')->assertNotFound();
    }

    public function test_admin_confirmation_withdrawal_reservation_and_reject_refund(): void
    {
        $this->setSetting('publisher_cpm_idr', '20000000');
        $owner = User::factory()->create();
        $admin = User::factory()->admin()->create();
        $link = Shortlink::factory()->for($owner)->create([
            'code' => 'cairkan1',
            'destination_url' => 'https://example.com/cair',
        ]);

        $this->completeRedirect($link, '192.0.2.50');
        // Kandidat harus lolos rekonsiliasi dulu sebelum bisa dikonfirmasi:
        // pool Rp100.000 untuk 1 kandidat, cap 70% jauh di atas estimasi.
        $this->actingAs($admin)->postJson('/api/admin/reconciliation/reports', [
            'platform' => 'manual-test',
            'report_date' => now((string) config('app.timezone'))->toDateString(),
            'placement' => 'flow_total',
            'currency' => 'IDR',
            'revenue_amount' => 100000,
        ])->assertCreated();
        $this->actingAs($admin)->postJson('/api/admin/reconciliation/process', [
            'date' => now((string) config('app.timezone'))->toDateString(),
        ])->assertOk()->assertJsonPath('data.status', 'approved');
        $this->actingAs($admin)->postJson('/api/admin/earnings/confirm', [
            'user_id' => $owner->public_id,
        ])->assertOk()->assertJsonPath('data.confirmed_count', 1);

        $this->assertDatabaseHas('wallets', [
            'user_id' => $owner->id,
            'available_balance' => '20000.000000',
            'pending_balance' => '0.000000',
            'reserved_balance' => '0.000000',
        ]);

        $withdrawal = $this->actingAs($owner)->postJson('/api/withdrawals', [
            'amount' => 20000,
            'method' => 'ewallet',
            'provider' => 'DANA',
            'account_name' => 'Publisher Satu',
            'account_number' => '081234567890',
            'idempotency_key' => 'test-withdrawal-1',
        ])->assertCreated()->json('data');

        $this->assertDatabaseHas('wallets', [
            'user_id' => $owner->id,
            'available_balance' => '0.000000',
            'reserved_balance' => '20000.000000',
        ]);

        // Same client idempotency key returns the same withdrawal, no double reserve.
        $this->actingAs($owner)->postJson('/api/withdrawals', [
            'amount' => 20000,
            'method' => 'ewallet',
            'provider' => 'DANA',
            'account_name' => 'Publisher Satu',
            'account_number' => '081234567890',
            'idempotency_key' => 'test-withdrawal-1',
        ])->assertOk()->assertJsonPath('data.id', $withdrawal['id']);
        $this->assertSame(1, Withdrawal::query()->count());

        $this->actingAs($admin)->patchJson('/api/admin/withdrawals/'.$withdrawal['id'], [
            'status' => 'rejected',
            'admin_notes' => 'Data tujuan perlu diperbaiki.',
        ])->assertOk()->assertJsonPath('data.status', 'rejected');

        $this->assertDatabaseHas('wallets', [
            'user_id' => $owner->id,
            'available_balance' => '20000.000000',
            'reserved_balance' => '0.000000',
        ]);
        $this->assertDatabaseHas('wallet_transactions', [
            'user_id' => $owner->id,
            'type' => 'withdrawal_rejected',
            'balance_before' => '0.000000',
            'balance_after' => '20000.000000',
        ]);
    }

    public function test_withdrawal_paid_and_failed_refund_paths(): void
    {
        $owner = User::factory()->create();
        $admin = User::factory()->admin()->create();
        $wallets = app(WalletService::class);
        $wallets->ensureWallet($owner);
        $wallets->mutate($owner, '50000', 'admin_adjustment_credit', 'credit', 'seed-balance-1', [
            'available' => '50000',
        ]);

        $paid = $this->actingAs($owner)->postJson('/api/withdrawals', [
            'amount' => 20000,
            'method' => 'bank',
            'provider' => 'BCA',
            'account_name' => 'Publisher Satu',
            'account_number' => '1234567890',
        ])->assertCreated()->json('data');

        $this->actingAs($admin)->patchJson('/api/admin/withdrawals/'.$paid['id'], ['status' => 'approved'])->assertOk();
        $this->actingAs($admin)->patchJson('/api/admin/withdrawals/'.$paid['id'], ['status' => 'paid'])->assertOk()
            ->assertJsonPath('data.status', 'paid');
        $this->assertDatabaseHas('wallets', [
            'user_id' => $owner->id,
            'available_balance' => '30000.000000',
            'reserved_balance' => '0.000000',
        ]);

        $failed = $this->actingAs($owner)->postJson('/api/withdrawals', [
            'amount' => 20000,
            'method' => 'bank',
            'provider' => 'BCA',
            'account_name' => 'Publisher Satu',
            'account_number' => '1234567890',
        ])->assertCreated()->json('data');
        $this->actingAs($admin)->patchJson('/api/admin/withdrawals/'.$failed['id'], ['status' => 'approved'])->assertOk();
        $this->actingAs($admin)->patchJson('/api/admin/withdrawals/'.$failed['id'], ['status' => 'failed'])->assertOk()
            ->assertJsonPath('data.status', 'failed');
        $this->assertDatabaseHas('wallets', [
            'user_id' => $owner->id,
            'available_balance' => '30000.000000',
            'reserved_balance' => '0.000000',
        ]);
        $this->assertDatabaseHas('wallet_transactions', [
            'type' => 'withdrawal_failed_refund',
            'user_id' => $owner->id,
        ]);
    }

    public function test_wallet_ledger_is_append_only_and_idempotent(): void
    {
        $user = User::factory()->create();
        $wallets = app(WalletService::class);
        $first = $wallets->mutate($user, '1000', 'admin_adjustment_credit', 'credit', 'same-key', [
            'available' => '1000',
        ]);
        $second = $wallets->mutate($user, '1000', 'admin_adjustment_credit', 'credit', 'same-key', [
            'available' => '1000',
        ]);

        $this->assertSame($first->id, $second->id);
        $this->assertDatabaseHas('wallets', ['user_id' => $user->id, 'available_balance' => '1000.000000']);

        $this->expectException(LogicException::class);
        $first->forceFill(['amount' => '2000'])->save();
    }

    public function test_admin_endpoints_are_protected_and_settings_can_change(): void
    {
        $user = User::factory()->create();
        $admin = User::factory()->admin()->create();

        $this->actingAs($user)->getJson('/api/admin/overview')->assertForbidden();
        $this->actingAs($user)->patchJson('/api/admin/settings', ['publisher_cpm_idr' => 1])->assertForbidden();

        $this->actingAs($admin)->patchJson('/api/admin/settings', [
            'publisher_cpm_idr' => 25000,
            'minimum_withdrawal_idr' => 30000,
            'countdown_seconds' => 7,
            'ad_slot_mode' => 'manual',
            'ad_slot_label' => 'Sponsor langsung',
        ])->assertOk()->assertJsonPath('data.publisher_cpm_idr', '25000');

        $this->actingAs($admin)->patchJson('/api/admin/users/'.$user->public_id.'/status', [
            'status' => 'suspended',
            'reason' => 'Trafik tidak valid',
        ])->assertOk()->assertJsonPath('data.status', 'suspended');

        $this->actingAs($user)->getJson('/api/dashboard')->assertForbidden();
    }

    public function test_public_abuse_report_is_stored_for_admin(): void
    {
        $owner = User::factory()->create();
        $link = Shortlink::factory()->for($owner)->create(['code' => 'lapor123']);
        $admin = User::factory()->admin()->create();

        $this->postJson('/api/abuse-reports', [
            'reported_url' => 'http://go.dinozlink.test/lapor123',
            'category' => 'phishing',
            'reporter_email' => 'pelapor@example.com',
            'description' => 'Tautan ini mengarah ke halaman login palsu.',
        ])->assertCreated()->assertJsonPath('data.reported_code', 'lapor123');

        $this->assertDatabaseHas('abuse_reports', [
            'shortlink_id' => $link->id,
            'category' => 'phishing',
            'status' => 'open',
        ]);

        $this->actingAs($admin)->getJson('/api/admin/abuse-reports')
            ->assertOk()
            ->assertJsonPath('data.0.category', 'phishing');
    }

    /**
     * @param  array{ua?: string, cookie?: string, fingerprint?: string, xff?: string}  $options
     */
    private function completeRedirect(Shortlink $link, string $ip, array $options = []): void
    {
        $asVisitor = function () use ($ip, $options) {
            $request = $this->withServerVariables(['REMOTE_ADDR' => $ip])
                ->withHeaders(['User-Agent' => $options['ua'] ?? 'Mozilla/5.0 Chrome/120.0']);
            if (isset($options['xff'])) {
                $request = $request->withHeaders(['X-Forwarded-For' => $options['xff']]);
            }
            if (isset($options['cookie'])) {
                $request = $request->withUnencryptedCookie('dinozlink_visitor', $options['cookie']);
            }

            return $request;
        };
        $fingerprint = $options['fingerprint'] ?? null;

        $page = $asVisitor()->get('/'.$link->code)->assertOk();

        // Jalan melewati semua tahap artikel sampai halaman final, lalu
        // kirim token final ke tujuan.
        for ($step = 0; $step < 6; $step++) {
            $html = $page->getContent();
            $token = $this->extractToken($html);
            if (preg_match('/name="stage" value="(\d+)"/', $html, $matches)) {
                $page = $asVisitor()->post('/'.$link->code.'/lanjut', [
                    'token' => $token,
                    'stage' => (int) $matches[1],
                    'scroll_completed' => 1,
                    'device_fingerprint' => $fingerprint,
                ])->assertOk();

                continue;
            }

            $asVisitor()->post('/'.$link->code.'/tujuan', [
                'token' => $token,
                'device_fingerprint' => $fingerprint,
            ])->assertRedirect($link->destination_url);

            return;
        }

        $this->fail('Alur artikel tidak mencapai halaman final.');
    }

    private function extractToken(string $html): string
    {
        preg_match('/name="token" value="([^"]+)"/', $html, $matches);
        $this->assertNotEmpty($matches[1] ?? null, 'Token monetisasi tidak ditemukan di halaman.');

        return $matches[1];
    }

    private function setSetting(string $key, string $value): void
    {
        Setting::query()->updateOrCreate(['key' => $key], ['value' => $value]);
    }
}
