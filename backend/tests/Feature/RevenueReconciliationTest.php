<?php

namespace Tests\Feature;

use App\Models\AdRevenueReport;
use App\Models\EarningRecord;
use App\Models\MonetizationSession;
use App\Models\ProviderApiCredential;
use App\Models\Setting;
use App\Models\Shortlink;
use App\Models\ShortlinkEvent;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class RevenueReconciliationTest extends TestCase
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

    public function test_default_timers_and_thresholds_are_seeded_and_validated(): void
    {
        $settings = Setting::query()->pluck('value', 'key');
        $this->assertSame('25', $settings['article_1_seconds']);
        $this->assertSame('15', $settings['article_2_seconds']);
        $this->assertSame('15', $settings['article_3_seconds']);
        $this->assertSame('5', $settings['final_countdown_seconds']);
        $this->assertSame('35', $settings['reconciliation_valid_threshold_idr']);
        $this->assertSame('70', $settings['reconciliation_partial_divisor_idr']);
        $this->assertArrayNotHasKey('reconciliation_reject_threshold_idr', $settings->all());
        $this->assertSame('70', $settings['publisher_revenue_share_percent']);
        $this->assertSame('0', $settings['reconciliation_include_landing']);

        $admin = User::factory()->admin()->create();
        $this->actingAs($admin)->patchJson('/api/admin/settings', [
            'article_1_seconds' => 30,
            'reconciliation_valid_threshold_idr' => 35,
            'reconciliation_partial_divisor_idr' => 70,
            'publisher_revenue_share_percent' => 80,
            'reconciliation_include_landing' => true,
        ])->assertOk()
            ->assertJsonPath('data.article_1_seconds', '30')
            ->assertJsonPath('data.reconciliation_include_landing', '1');

        $this->actingAs($admin)->patchJson('/api/admin/settings', [
            'publisher_revenue_share_percent' => 101,
        ])->assertUnprocessable()->assertJsonValidationErrors('publisher_revenue_share_percent');

        // Pengaturan ambang tolak lama tidak lagi dipakai aturan kuota.
        $this->actingAs($admin)->patchJson('/api/admin/settings', [
            'reconciliation_reject_threshold_idr' => 70,
        ])->assertOk();
        $this->assertDatabaseMissing('settings', [
            'key' => 'reconciliation_reject_threshold_idr',
            'value' => '70',
        ]);
    }

    public function test_member_cpm_migration_updates_old_sample_but_preserves_custom(): void
    {
        $migration = require database_path('migrations/2026_12_30_200000_update_member_cpm_to_35000.php');

        $this->setSetting('publisher_cpm_idr', '10000');
        $migration->up();
        $this->assertSame('35000', Setting::query()->where('key', 'publisher_cpm_idr')->value('value'));

        $this->setSetting('publisher_cpm_idr', '12345');
        $migration->up();
        $this->assertSame('12345', Setting::query()->where('key', 'publisher_cpm_idr')->value('value'));

        Setting::query()->where('key', 'publisher_cpm_idr')->delete();
        $migration->up();
        $this->assertSame('35000', Setting::query()->where('key', 'publisher_cpm_idr')->value('value'));
    }

    public function test_per_stage_timers_are_enforced_by_server_and_final_has_no_generate(): void
    {
        $owner = User::factory()->create();
        $link = Shortlink::factory()->for($owner)->create([
            'code' => 'timer123',
            'destination_url' => 'https://example.com/tujuan',
        ]);
        $asVisitor = fn () => $this->withServerVariables(['REMOTE_ADDR' => '203.0.113.99'])
            ->withHeaders(['User-Agent' => 'Mozilla/5.0 Chrome/120.0']);

        // Tahap 1 bawaan 25 detik dan ditampilkan di halaman.
        $page = $asVisitor()->get('/timer123')->assertOk()
            ->assertSee('Timer tahap ini')
            ->assertSee('dari 25 detik');
        $token = $this->extractToken($page->getContent());
        $asVisitor()->post('/timer123/lanjut', [
            'token' => $token, 'stage' => 1, 'scroll_completed' => 1,
        ])->assertStatus(422)->assertSee('Tunggu');

        // Tahap 2 memakai timernya sendiri (15 detik).
        MonetizationSession::query()->update(['min_wait_until' => now()->subSecond()]);
        $page = $asVisitor()->post('/timer123/lanjut', [
            'token' => $token, 'stage' => 1, 'scroll_completed' => 1,
        ])->assertOk()->assertSee('dari 15 detik');
        $session = MonetizationSession::query()->firstOrFail();
        $this->assertEqualsWithDelta(15, now()->diffInSeconds($session->min_wait_until, false), 2);

        // Selesaikan tahap 2-3, halaman final tanpa konsep Generate.
        $token = $this->extractToken($page->getContent());
        foreach ([2, 3] as $stage) {
            MonetizationSession::query()->update(['min_wait_until' => now()->subSecond()]);
            $page = $asVisitor()->post('/timer123/lanjut', [
                'token' => $token, 'stage' => $stage, 'scroll_completed' => 1,
            ])->assertOk();
            $token = $this->extractToken($page->getContent());
        }
        $page->assertSee('Langkah terakhir')
            ->assertSee('hitung mundur 5 detik')
            ->assertSee('Klik untuk ke Link Tujuan')
            ->assertDontSee('Generate');

        // Countdown final 5 detik juga ditegakkan server.
        $asVisitor()->post('/timer123/tujuan', ['token' => $token])
            ->assertStatus(422)->assertSee('Tunggu');
    }

    public function test_completed_click_is_candidate_without_wallet_credit(): void
    {
        foreach (['article_1_seconds', 'article_2_seconds', 'article_3_seconds', 'final_countdown_seconds'] as $key) {
            $this->setSetting($key, '0');
        }
        $owner = User::factory()->create();
        $link = Shortlink::factory()->for($owner)->create([
            'code' => 'kandidat1',
            'destination_url' => 'https://example.com/tujuan',
        ]);
        $asVisitor = fn () => $this->withServerVariables(['REMOTE_ADDR' => '198.51.100.77'])
            ->withHeaders(['User-Agent' => 'Mozilla/5.0 Chrome/120.0']);

        $page = $asVisitor()->get('/kandidat1')->assertOk();
        for ($step = 0; $step < 6; $step++) {
            $html = $page->getContent();
            $token = $this->extractToken($html);
            if (preg_match('/name="stage" value="(\d+)"/', $html, $matches)) {
                $page = $asVisitor()->post('/kandidat1/lanjut', [
                    'token' => $token, 'stage' => (int) $matches[1], 'scroll_completed' => 1,
                ])->assertOk();

                continue;
            }
            $asVisitor()->post('/kandidat1/tujuan', ['token' => $token])
                ->assertRedirect('https://example.com/tujuan');
            break;
        }

        $this->assertSame(1, ShortlinkEvent::query()->where('status', 'candidate_click')->count());
        $this->assertSame(0, ShortlinkEvent::query()->whereIn('status', ['valid_click', 'billable_event'])->count());
        $this->assertDatabaseHas('earning_records', [
            'user_id' => $owner->id,
            'status' => 'awaiting_reconciliation',
            'amount' => '35.000000',
            'estimated_amount' => '35.000000',
            'reconciliation_date' => now((string) config('app.timezone'))->toDateString(),
        ]);
        $this->assertSame(0, WalletTransaction::query()->count());
        $this->assertTrue(Wallet::query()->where('user_id', $owner->id)
            ->where('pending_balance', '>', 0)->doesntExist());
        $this->assertSame(1, (int) $link->fresh()->candidate_clicks_count);
        $this->assertSame(0, (int) $link->fresh()->valid_clicks_count);

        // Dashboard dan wallet mengekspos kandidat tanpa saldo pending.
        $this->actingAs($owner)->getJson('/api/dashboard')->assertOk()
            ->assertJsonPath('data.summary.candidate_clicks', 1)
            ->assertJsonPath('data.summary.awaiting_reconciliation_count', 1)
            ->assertJsonPath('data.summary.awaiting_reconciliation_amount', '35.000000')
            ->assertJsonPath('data.summary.reconciliation_rejected_count', 0);
        $this->actingAs($owner)->getJson('/api/wallet')->assertOk()
            ->assertJsonPath('data.summary.candidate_earnings_count', 1)
            ->assertJsonPath('data.earnings.0.status', 'awaiting_reconciliation')
            ->assertJsonPath('data.earnings.0.estimated_amount', '35.000000');
    }

    public function test_average_at_least_60_approves_once_and_is_idempotent(): void
    {
        $admin = User::factory()->admin()->create();
        $owner = User::factory()->create();
        $date = '2026-12-20';
        $this->makeCandidate($owner, $date);
        $this->makeCandidate($owner, $date);

        // Pool Rp120 / 2 kandidat = rata-rata tepat Rp60 -> setujui.
        $this->actingAs($admin)->postJson('/api/admin/reconciliation/reports', [
            'platform' => 'adsterra',
            'report_date' => $date,
            'placement' => 'flow_total',
            'impressions' => 1000,
            'provider_clicks' => 40,
            'currency' => 'IDR',
            'revenue_amount' => 120,
        ])->assertCreated()->assertJsonPath('data.revenue_idr', '120.000000');

        $this->actingAs($admin)->getJson('/api/admin/reconciliation')->assertOk()
            ->assertJsonPath('data.periods.0.date', $date)
            ->assertJsonPath('data.periods.0.status', 'awaiting_process')
            ->assertJsonPath('data.periods.0.preview_status', 'approved')
            ->assertJsonPath('data.periods.0.average_revenue_per_click_idr', '60.000000')
            ->assertJsonPath('data.summary.api_status', 'api_not_connected');

        $this->actingAs($admin)->postJson('/api/admin/reconciliation/process', ['date' => $date])
            ->assertOk()
            ->assertJsonPath('data.status', 'approved')
            ->assertJsonPath('data.approved_count', 2)
            ->assertJsonPath('data.credit_per_click_idr', '35.000000');

        $this->assertSame(2, EarningRecord::query()->where('status', 'estimated')->count());
        $this->assertDatabaseHas('wallets', [
            'user_id' => $owner->id,
            'pending_balance' => '70.000000',
            'available_balance' => '0.000000',
        ]);
        $this->assertSame(2, ShortlinkEvent::query()->where('status', 'valid_click')->count());
        $this->assertSame(2, ShortlinkEvent::query()->where('status', 'billable_event')->count());
        $this->assertDatabaseHas('audit_logs', ['action' => 'reconciliation.processed']);

        // Proses ulang tidak mengkredit dua kali.
        $this->actingAs($admin)->postJson('/api/admin/reconciliation/process', ['date' => $date])
            ->assertOk()->assertJsonPath('data.status', 'approved');
        $this->assertDatabaseHas('wallets', [
            'user_id' => $owner->id,
            'pending_balance' => '70.000000',
        ]);
        $this->assertSame(2, WalletTransaction::query()->where('type', 'earning_pending')->count());
    }

    public function test_member_cpm_35000_pays_35_at_gross_60_89_and_positive_pool_50(): void
    {
        $admin = User::factory()->admin()->create();
        $owner = User::factory()->create();

        foreach ([['2026-12-10', '60'], ['2026-12-11', '89']] as [$date, $gross]) {
            $earning = $this->makeCandidate($owner, $date);
            $this->makeReport($date, $gross);
            $this->actingAs($admin)->postJson('/api/admin/reconciliation/process', ['date' => $date])
                ->assertOk()
                ->assertJsonPath('data.status', 'approved')
                ->assertJsonPath('data.credit_per_click_idr', '35.000000');
            $this->assertSame('35.000000', (string) $earning->fresh()->amount);
        }

        // Satu kandidat dengan pool positif Rp50 tetap disetujui minimal
        // 1 klik dan menerima tarif tetap Rp35, bukan ditolak/ditahan.
        $partialDate = '2026-12-12';
        $partial = $this->makeCandidate($owner, $partialDate);
        $this->makeReport($partialDate, '50');
        $this->actingAs($admin)->postJson('/api/admin/reconciliation/process', ['date' => $partialDate])
            ->assertOk()
            ->assertJsonPath('data.status', 'approved')
            ->assertJsonPath('data.approved_quota_count', 1)
            ->assertJsonPath('data.credit_per_click_idr', '35.000000');
        $this->assertSame('35.000000', (string) $partial->fresh()->amount);
    }

    public function test_credit_is_capped_by_publisher_share_of_average(): void
    {
        $admin = User::factory()->admin()->create();
        $owner = User::factory()->create();
        $date = '2026-12-21';
        // Estimasi CPM Rp100/klik, tetapi rata-rata provider Rp60 dan
        // bagian publisher 70% membatasi kredit ke Rp42/klik.
        $earning = $this->makeCandidate($owner, $date, estimate: '100.000000', cpm: '100000.000000');
        $this->makeReport($date, '60');

        $this->actingAs($admin)->postJson('/api/admin/reconciliation/process', ['date' => $date])
            ->assertOk()
            ->assertJsonPath('data.status', 'approved')
            ->assertJsonPath('data.publisher_cap_idr', '42.000000')
            ->assertJsonPath('data.credit_per_click_idr', '42.000000');

        $earning->refresh();
        $this->assertSame('estimated', $earning->status);
        $this->assertSame('42.000000', (string) $earning->amount);
        $this->assertSame('100.000000', (string) $earning->estimated_amount);
        $this->assertSame('60.000000', (string) $earning->provider_revenue_per_click_idr);
        $this->assertSame('42.000000', (string) $earning->publisher_cap_idr);
        $this->assertDatabaseHas('wallets', [
            'user_id' => $owner->id,
            'pending_balance' => '42.000000',
        ]);
    }

    public function test_pool_3000_for_100_candidates_approves_42_proportionally(): void
    {
        $admin = User::factory()->admin()->create();
        $members = [
            [User::factory()->create(), 50, 21],
            [User::factory()->create(), 30, 13],
            [User::factory()->create(), 20, 8],
        ];
        $date = '2026-12-22';
        foreach ($members as [$member, $count]) {
            for ($i = 0; $i < $count; $i++) {
                $this->makeCandidate($member, $date);
            }
        }
        $this->makeReport($date, '3000');

        $preview = $this->actingAs($admin)->getJson('/api/admin/reconciliation')
            ->assertOk()
            ->assertJsonPath('data.periods.0.status', 'awaiting_process')
            ->assertJsonPath('data.periods.0.preview_status', 'partially_approved')
            ->assertJsonPath('data.periods.0.is_processed', false)
            ->assertJsonPath('data.periods.0.pool_revenue_idr', '3000.000000')
            ->assertJsonPath('data.periods.0.candidate_count', 100)
            ->assertJsonPath('data.periods.0.average_revenue_per_click_idr', '30.000000')
            ->assertJsonPath('data.periods.0.approved_quota_count', 42)
            ->assertJsonPath('data.periods.0.rejected_count', 58)
            ->assertJsonPath('data.periods.0.credit_per_click_idr', '35.000000')
            ->assertJsonPath('data.periods.0.total_credit_idr', '1470.000000');
        $breakdown = collect($preview->json('data.periods.0.member_breakdown'));
        foreach ($members as [$member, $candidateCount, $quota]) {
            $row = $breakdown->firstWhere('user_id', $member->public_id);
            $this->assertSame($candidateCount, $row['candidate_count']);
            $this->assertSame($quota, $row['approved_quota_count']);
            $this->assertSame($candidateCount - $quota, $row['rejected_count']);
        }

        $publicId = $this->actingAs($admin)
            ->postJson('/api/admin/reconciliation/process', ['date' => $date])
            ->assertOk()
            ->assertJsonPath('data.status', 'partially_approved')
            ->assertJsonPath('data.candidate_count', 100)
            ->assertJsonPath('data.approved_quota_count', 42)
            ->assertJsonPath('data.approved_count', 42)
            ->assertJsonPath('data.rejected_count', 58)
            ->assertJsonPath('data.held_count', 0)
            ->json('data.id');

        foreach ($members as [$member, $candidateCount, $quota]) {
            $this->assertSame($quota, EarningRecord::query()
                ->where('user_id', $member->id)->where('status', 'estimated')->count());
            $this->assertSame($candidateCount - $quota, EarningRecord::query()
                ->where('user_id', $member->id)->where('status', 'reconciliation_rejected')->count());
            $this->assertDatabaseHas('wallets', [
                'user_id' => $member->id,
                'pending_balance' => number_format($quota * 35, 6, '.', ''),
            ]);
        }
        $this->assertSame(42, WalletTransaction::query()->where('type', 'earning_pending')->count());

        // Idempotent: proses ulang tidak mengkredit lagi.
        $this->actingAs($admin)->postJson('/api/admin/reconciliation/process', ['date' => $date])
            ->assertOk()->assertJsonPath('data.status', 'partially_approved');
        $this->assertSame(42, WalletTransaction::query()->where('type', 'earning_pending')->count());

        // Reverse mengembalikan semua kandidat dan menarik kredit pending.
        $this->actingAs($admin)->postJson("/api/admin/reconciliation/{$publicId}/reverse")
            ->assertOk()->assertJsonPath('data.status', 'reversed');
        $this->assertSame(100, EarningRecord::query()->where('status', 'awaiting_reconciliation')->count());
        $this->assertSame(42, WalletTransaction::query()
            ->where('type', 'earning_reconciliation_reversal')->count());
        foreach ($members as [$member]) {
            $this->assertDatabaseHas('wallets', [
                'user_id' => $member->id,
                'pending_balance' => '0.000000',
            ]);
        }

        // Proses ulang setelah reverse menghasilkan kuota yang sama sekali lagi.
        $this->actingAs($admin)->postJson('/api/admin/reconciliation/process', ['date' => $date])
            ->assertOk()->assertJsonPath('data.approved_quota_count', 42);
        $this->assertSame(42, EarningRecord::query()->where('status', 'estimated')->count());
    }

    public function test_average_40_approves_all_candidates_at_35_each(): void
    {
        $admin = User::factory()->admin()->create();
        $owner = User::factory()->create();
        $date = '2026-12-27';
        for ($i = 0; $i < 100; $i++) {
            $this->makeCandidate($owner, $date);
        }
        $this->makeReport($date, '4000');

        $this->actingAs($admin)->getJson('/api/admin/reconciliation')->assertOk()
            ->assertJsonPath('data.periods.0.preview_status', 'approved')
            ->assertJsonPath('data.periods.0.average_revenue_per_click_idr', '40.000000')
            ->assertJsonPath('data.periods.0.approved_quota_count', 100)
            ->assertJsonPath('data.periods.0.rejected_count', 0)
            ->assertJsonPath('data.periods.0.credit_per_click_idr', '35.000000')
            ->assertJsonPath('data.periods.0.total_credit_idr', '3500.000000');

        $this->actingAs($admin)->postJson('/api/admin/reconciliation/process', ['date' => $date])
            ->assertOk()
            ->assertJsonPath('data.status', 'approved')
            ->assertJsonPath('data.approved_count', 100)
            ->assertJsonPath('data.rejected_count', 0)
            ->assertJsonPath('data.credit_per_click_idr', '35.000000');
        $this->assertDatabaseHas('wallets', [
            'user_id' => $owner->id,
            'pending_balance' => '3500.000000',
        ]);
    }

    public function test_average_exactly_35_uses_partial_quota(): void
    {
        $admin = User::factory()->admin()->create();
        $owner = User::factory()->create();
        $date = '2026-12-28';
        for ($i = 0; $i < 100; $i++) {
            $this->makeCandidate($owner, $date);
        }
        $this->makeReport($date, '3500');

        $this->actingAs($admin)->getJson('/api/admin/reconciliation')->assertOk()
            ->assertJsonPath('data.periods.0.preview_status', 'partially_approved')
            ->assertJsonPath('data.periods.0.average_revenue_per_click_idr', '35.000000')
            ->assertJsonPath('data.periods.0.approved_quota_count', 50)
            ->assertJsonPath('data.periods.0.rejected_count', 50);

        $this->actingAs($admin)->postJson('/api/admin/reconciliation/process', ['date' => $date])
            ->assertOk()
            ->assertJsonPath('data.status', 'partially_approved')
            ->assertJsonPath('data.approved_count', 50)
            ->assertJsonPath('data.rejected_count', 50)
            ->assertJsonPath('data.credit_per_click_idr', '35.000000');
    }

    public function test_pool_7000_for_100_candidates_approves_all(): void
    {
        $admin = User::factory()->admin()->create();
        $owner = User::factory()->create();
        $date = '2026-12-23';
        for ($i = 0; $i < 100; $i++) {
            $this->makeCandidate($owner, $date);
        }
        $this->makeReport($date, '7000');

        $this->actingAs($admin)->postJson('/api/admin/reconciliation/process', ['date' => $date])
            ->assertOk()
            ->assertJsonPath('data.status', 'approved')
            ->assertJsonPath('data.approved_quota_count', 100)
            ->assertJsonPath('data.rejected_count', 0)
            ->assertJsonPath('data.credit_per_click_idr', '35.000000');
        $this->assertDatabaseHas('wallets', [
            'user_id' => $owner->id,
            'pending_balance' => '3500.000000',
        ]);
    }

    public function test_small_positive_pool_approves_at_least_one_and_zero_pool_approves_none(): void
    {
        $admin = User::factory()->admin()->create();
        $owner = User::factory()->create();

        $smallDate = '2026-12-24';
        $this->makeCandidate($owner, $smallDate);
        $this->makeCandidate($owner, $smallDate);
        $this->makeReport($smallDate, '1');
        $this->actingAs($admin)->postJson('/api/admin/reconciliation/process', ['date' => $smallDate])
            ->assertOk()
            ->assertJsonPath('data.status', 'partially_approved')
            ->assertJsonPath('data.approved_quota_count', 1)
            ->assertJsonPath('data.rejected_count', 1);
        $this->assertSame(1, EarningRecord::query()
            ->whereDate('reconciliation_date', $smallDate)
            ->where('status', 'estimated')->count());

        $zeroDate = '2026-12-25';
        $this->makeCandidate($owner, $zeroDate);
        $this->makeCandidate($owner, $zeroDate);
        $this->makeReport($zeroDate, '0');
        $this->actingAs($admin)->postJson('/api/admin/reconciliation/process', ['date' => $zeroDate])
            ->assertOk()
            ->assertJsonPath('data.status', 'rejected')
            ->assertJsonPath('data.approved_quota_count', 0)
            ->assertJsonPath('data.rejected_count', 2);
        $this->assertSame(0, EarningRecord::query()
            ->whereDate('reconciliation_date', $zeroDate)
            ->where('status', 'estimated')->count());
    }

    public function test_no_reports_means_awaiting_reports_and_landing_pool_is_opt_in(): void
    {
        $admin = User::factory()->admin()->create();
        $owner = User::factory()->create();
        $date = '2026-12-25';
        $earning = $this->makeCandidate($owner, $date);

        $this->actingAs($admin)->postJson('/api/admin/reconciliation/process', ['date' => $date])
            ->assertOk()->assertJsonPath('data.status', 'awaiting_reports');
        $this->assertSame('awaiting_reconciliation', $earning->fresh()->status);
        $this->assertSame(0, WalletTransaction::query()->count());

        // Laporan landing saja tidak masuk pool secara bawaan...
        $this->makeReport($date, '1000', placement: 'landing');
        $this->actingAs($admin)->postJson('/api/admin/reconciliation/process', ['date' => $date])
            ->assertOk()->assertJsonPath('data.status', 'awaiting_reports');

        // ...tetapi ikut bila admin memintanya.
        $this->actingAs($admin)->postJson('/api/admin/reconciliation/process', [
            'date' => $date, 'include_landing' => true,
        ])->assertOk()->assertJsonPath('data.status', 'approved');
        $this->assertSame('estimated', $earning->fresh()->status);
    }

    public function test_csv_import_skips_duplicates_and_invalid_rows(): void
    {
        $admin = User::factory()->admin()->create();
        $csv = implode("\n", [
            'platform,report_date,placement,impressions,provider_clicks,currency,revenue_amount,exchange_rate_idr,notes',
            'adsterra,2026-12-26,flow_total,10000,120,USD,4.50,16000,agregat',
            'adsterra,2026-12-26,flow_total,10000,120,USD,4.50,16000,duplikat persis',
            'hilltopads,2026-12-26,article_1,8000,90,IDR,45000,,',
            'salah,2026-12-26,placement-aneh,1,1,IDR,10,1,',
        ]);

        $this->actingAs($admin)->postJson('/api/admin/reconciliation/reports/import', ['csv' => $csv])
            ->assertOk()
            ->assertJsonPath('data.imported', 2)
            ->assertJsonPath('data.skipped_duplicates', 1)
            ->assertJsonPath('data.skipped_invalid', 1);

        $report = AdRevenueReport::query()->where('platform', 'adsterra')->firstOrFail();
        $this->assertSame('72000.000000', (string) $report->revenue_idr);
        $this->assertSame('csv', $report->source);

        // Impor ulang file yang sama: semua baris sah menjadi duplikat.
        $this->actingAs($admin)->postJson('/api/admin/reconciliation/reports/import', ['csv' => $csv])
            ->assertOk()
            ->assertJsonPath('data.imported', 0)
            ->assertJsonPath('data.skipped_duplicates', 3);
        $this->assertSame(2, AdRevenueReport::query()->count());

        // Header salah ditolak 422.
        $this->actingAs($admin)->postJson('/api/admin/reconciliation/reports/import', [
            'csv' => "platform,date\nadsterra,2026-12-26",
        ])->assertUnprocessable()->assertJsonValidationErrors('csv');

        // Duplikat manual juga 422.
        $payload = [
            'platform' => 'adsterra', 'report_date' => '2026-12-26',
            'placement' => 'flow_total', 'impressions' => 10000,
            'provider_clicks' => 120, 'currency' => 'USD',
            'revenue_amount' => 4.50, 'exchange_rate_idr' => 16000,
        ];
        $this->actingAs($admin)->postJson('/api/admin/reconciliation/reports', $payload)
            ->assertUnprocessable();
    }

    public function test_reverse_restores_awaiting_and_confirmed_blocks_reverse(): void
    {
        $admin = User::factory()->admin()->create();
        $owner = User::factory()->create();
        $date = '2026-12-27';
        $earning = $this->makeCandidate($owner, $date);
        $this->makeReport($date, '100');

        $publicId = $this->actingAs($admin)
            ->postJson('/api/admin/reconciliation/process', ['date' => $date])
            ->assertOk()->assertJsonPath('data.status', 'approved')
            ->json('data.id');
        $this->assertDatabaseHas('wallets', ['user_id' => $owner->id, 'pending_balance' => '35.000000']);

        // Reverse: debit pending, earning kembali awaiting.
        $this->actingAs($admin)->postJson("/api/admin/reconciliation/{$publicId}/reverse")
            ->assertOk()->assertJsonPath('data.status', 'reversed');
        $this->assertSame('awaiting_reconciliation', $earning->fresh()->status);
        $this->assertDatabaseHas('wallets', ['user_id' => $owner->id, 'pending_balance' => '0.000000']);
        $this->assertSame(1, WalletTransaction::query()
            ->where('type', 'earning_reconciliation_reversal')->count());
        $this->assertDatabaseHas('audit_logs', ['action' => 'reconciliation.reversed']);

        // Reverse ulang idempoten, proses ulang mengkredit lagi sekali.
        $this->actingAs($admin)->postJson("/api/admin/reconciliation/{$publicId}/reverse")
            ->assertOk()->assertJsonPath('data.status', 'reversed');
        $this->actingAs($admin)->postJson('/api/admin/reconciliation/process', ['date' => $date])
            ->assertOk()->assertJsonPath('data.status', 'approved');
        $this->assertDatabaseHas('wallets', ['user_id' => $owner->id, 'pending_balance' => '35.000000']);
        $this->assertSame(1, ShortlinkEvent::query()->where('status', 'billable_event')->count());

        // Setelah confirmed ke saldo tersedia, reversal diblokir.
        $this->actingAs($admin)->postJson('/api/admin/earnings/confirm', [
            'user_id' => $owner->public_id,
        ])->assertOk()->assertJsonPath('data.confirmed_count', 1);
        $this->actingAs($admin)->postJson("/api/admin/reconciliation/{$publicId}/reverse")
            ->assertUnprocessable()->assertJsonValidationErrors('reconciliation');
        $this->assertSame('confirmed', $earning->fresh()->status);
    }

    public function test_credentials_are_encrypted_masked_and_never_claim_connected(): void
    {
        $admin = User::factory()->admin()->create();
        $secret = 'kunci-rahasia-adsterra-123';

        $response = $this->actingAs($admin)->patchJson('/api/admin/reconciliation/credentials', [
            'platform' => 'adsterra',
            'api_key' => $secret,
        ])->assertOk()
            ->assertJsonPath('data.platform', 'adsterra')
            ->assertJsonPath('data.status', 'api_not_connected')
            ->assertJsonPath('data.has_api_key', true)
            ->assertJsonPath('data.api_key_masked', '********');
        $this->assertStringNotContainsString($secret, $response->getContent());

        $credential = ProviderApiCredential::query()->where('platform', 'adsterra')->firstOrFail();
        $this->assertSame($secret, $credential->api_key); // cast encrypted membuka kembali
        $raw = DB::table('provider_api_credentials')->where('id', $credential->id)->value('api_key');
        $this->assertStringNotContainsString($secret, (string) $raw);

        $index = $this->actingAs($admin)->getJson('/api/admin/reconciliation')->assertOk();
        $this->assertStringNotContainsString($secret, $index->getContent());
        $credentials = collect($index->json('data.credentials'));
        $this->assertSame('api_not_connected', $credentials->firstWhere('platform', 'adsterra')['status']);
        $this->assertSame('api_not_connected', $credentials->firstWhere('platform', 'hilltopads')['status']);
        $this->assertFalse($credentials->firstWhere('platform', 'hilltopads')['has_api_key']);
        $this->assertSame(
            ['platform', 'report_date', 'placement', 'impressions', 'provider_clicks', 'currency', 'revenue_amount', 'exchange_rate_idr', 'notes'],
            $index->json('data.csv_template.columns')
        );
    }

    public function test_member_cannot_use_reconciliation_endpoints(): void
    {
        $member = User::factory()->create();
        $this->actingAs($member);

        $this->getJson('/api/admin/reconciliation')->assertForbidden();
        $this->postJson('/api/admin/reconciliation/reports', [])->assertForbidden();
        $this->postJson('/api/admin/reconciliation/reports/import', ['csv' => 'x'])->assertForbidden();
        $this->postJson('/api/admin/reconciliation/process', ['date' => '2026-12-27'])->assertForbidden();
        $this->postJson('/api/admin/reconciliation/'.str_repeat('a', 36).'/reverse')->assertForbidden();
        $this->patchJson('/api/admin/reconciliation/credentials', [
            'platform' => 'adsterra', 'api_key' => 'x',
        ])->assertForbidden();
    }

    public function test_console_command_processes_given_date(): void
    {
        $owner = User::factory()->create();
        $date = '2026-12-19';
        $earning = $this->makeCandidate($owner, $date);
        $this->makeReport($date, '100');

        $this->artisan('dinozlink:reconcile-revenue', ['--date' => $date])
            ->expectsOutputToContain('status=approved')
            ->assertSuccessful();
        $this->assertSame('estimated', $earning->fresh()->status);

        $this->artisan('dinozlink:reconcile-revenue', ['--date' => 'bukan-tanggal'])
            ->assertFailed();
    }

    private function makeCandidate(
        User $owner,
        string $date,
        string $estimate = '35.000000',
        string $cpm = '35000.000000',
    ): EarningRecord {
        $link = Shortlink::factory()->for($owner)->create([
            'destination_url' => 'https://example.com/tujuan',
        ]);
        $event = ShortlinkEvent::query()->create([
            'shortlink_id' => $link->id,
            'user_id' => $owner->id,
            'status' => 'candidate_click',
            'visitor_hash' => hash('sha256', 'visitor-'.$link->id.'-'.uniqid()),
            'device_type' => 'desktop',
            'browser' => 'Chrome',
            'operating_system' => 'Linux',
        ]);

        return EarningRecord::query()->create([
            'user_id' => $owner->id,
            'shortlink_id' => $link->id,
            'shortlink_event_id' => $event->id,
            'amount' => $estimate,
            'estimated_amount' => $estimate,
            'currency' => 'IDR',
            'cpm_snapshot' => $cpm,
            'status' => 'awaiting_reconciliation',
            'reconciliation_date' => $date,
        ]);
    }

    private function makeReport(string $date, string $revenueIdr, string $placement = 'flow_total'): AdRevenueReport
    {
        return AdRevenueReport::query()->create([
            'platform' => 'manual-test',
            'report_date' => $date,
            'placement' => $placement,
            'impressions' => 1000,
            'provider_clicks' => 10,
            'currency' => 'IDR',
            'revenue_amount' => $revenueIdr,
            'exchange_rate_idr' => '1',
            'source' => 'manual',
            'status' => 'active',
        ]);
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
