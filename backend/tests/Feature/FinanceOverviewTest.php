<?php

namespace Tests\Feature;

use App\Models\AdRevenueReport;
use App\Models\EarningRecord;
use App\Models\ProviderPayout;
use App\Models\Shortlink;
use App\Models\ShortlinkEvent;
use App\Models\User;
use App\Models\Wallet;
use App\Models\Withdrawal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FinanceOverviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_finance_overview_totals_traffic_revenue_cash_and_obligation(): void
    {
        $admin = User::factory()->admin()->create();
        $member = User::factory()->create();
        $link = Shortlink::factory()->for($member)->create();
        $date = '2026-12-20';

        foreach ([
            'raw_visit' => 10,
            'candidate_click' => 4,
            'valid_click' => 2,
            'billable_event' => 2,
            'invalid_click' => 3,
        ] as $status => $count) {
            for ($i = 0; $i < $count; $i++) {
                $event = ShortlinkEvent::query()->create([
                    'shortlink_id' => $link->id,
                    'user_id' => $member->id,
                    'status' => $status,
                    'visitor_hash' => hash('sha256', $status.'-'.$i),
                ]);
                $event->forceFill(['created_at' => $date.' 10:00:00'])->save();
            }
        }

        foreach (['estimated', 'confirmed'] as $status) {
            $this->earning($member, $link, $date, $status, '35');
        }
        $this->earning($member, $link, $date, 'reconciliation_rejected', '35');
        $this->earning($member, $link, $date, 'awaiting_reconciliation', '35');

        $this->report('monetag', $date, 'flow_total', '200', 1000, 20);
        $this->report('hilltopads', $date, 'article_1', '100', 500, 10);
        $this->report('adsterra', $date, 'landing', '50', 200, 2);

        $wallet = Wallet::query()->create([
            'user_id' => $member->id,
            'currency' => 'IDR',
            'pending_balance' => '70',
            'available_balance' => '100',
            'reserved_balance' => '50',
        ]);
        $this->withdrawal($member, $wallet, 'pending', '50', '49');
        $this->withdrawal($member, $wallet, 'paid', '81', '80', $date.' 12:00:00');

        ProviderPayout::query()->create([
            'platform' => 'monetag',
            'received_date' => '2026-12-21',
            'currency' => 'IDR',
            'amount' => '120',
            'exchange_rate_idr' => '1',
            'method' => 'PayPal',
            'period_start' => '2026-12-01',
            'period_end' => '2026-12-20',
            'created_by' => $admin->id,
        ]);

        $response = $this->actingAs($admin)->getJson(
            '/api/admin/reconciliation?finance_start=2026-12-19&finance_end=2026-12-21'
        )->assertOk();

        $response
            ->assertJsonPath('data.providers.0.platform', 'monetag')
            ->assertJsonPath('data.providers.0.reporting_label', 'Manual/CSV')
            ->assertJsonPath('data.providers.1.platform', 'hilltopads')
            ->assertJsonPath('data.providers.2.platform', 'adsterra')
            ->assertJsonPath('data.finance.range.start', '2026-12-19')
            ->assertJsonPath('data.finance.traffic.raw_visits', 10)
            ->assertJsonPath('data.finance.traffic.candidate_clicks', 4)
            ->assertJsonPath('data.finance.traffic.verified_clicks', 2)
            ->assertJsonPath('data.finance.traffic.rejected_clicks', 1)
            ->assertJsonPath('data.finance.traffic.invalid_clicks', 3)
            ->assertJsonPath('data.finance.traffic.awaiting_clicks', 1)
            ->assertJsonPath('data.finance.traffic.provider_impressions', 1700)
            ->assertJsonPath('data.finance.traffic.provider_clicks', 32)
            ->assertJsonPath('data.finance.traffic.candidate_ratio', '0.400000')
            ->assertJsonPath('data.finance.traffic.verified_ratio', '0.500000')
            ->assertJsonPath('data.finance.revenue.reported_total_idr', '350.000000')
            ->assertJsonPath('data.finance.revenue.reported_pool_idr', '300.000000')
            ->assertJsonPath('data.finance.revenue.reported_landing_idr', '50.000000')
            ->assertJsonPath('data.finance.revenue.per_candidate_click_idr', '75.000000')
            ->assertJsonPath('data.finance.revenue.per_verified_click_idr', '150.000000')
            ->assertJsonPath('data.finance.revenue.plan_status', 'above_threshold_below_plan')
            ->assertJsonPath('data.finance.revenue.member_earning_credited_idr', '70.000000')
            ->assertJsonPath('data.finance.revenue.owner_margin_reported_idr', '230.000000')
            ->assertJsonPath('data.finance.revenue.owner_margin_per_verified_click_idr', '115.000000')
            ->assertJsonPath('data.finance.member_obligation.earning_pending_idr', '70.000000')
            ->assertJsonPath('data.finance.member_obligation.available_confirmed_idr', '100.000000')
            ->assertJsonPath('data.finance.member_obligation.withdrawal_waiting_idr', '50.000000')
            ->assertJsonPath('data.finance.member_obligation.paid_in_range_idr', '80.000000')
            ->assertJsonPath('data.finance.member_obligation.total_obligation_idr', '220.000000')
            ->assertJsonPath('data.finance.provider_cash.payout_received_range_idr', '120.000000')
            ->assertJsonPath('data.finance.provider_cash.unpaid_reported_all_time_idr', '230.000000')
            ->assertJsonPath('data.finance.provider_cash.cash_margin_range_idr', '40.000000')
            ->assertJsonPath('data.finance.provider_cash.cash_needed_all_time_idr', '300.000000')
            ->assertJsonPath('data.finance.provider_cash.cash_shortfall_idr', '180.000000')
            ->assertJsonPath('data.finance.provider_cash.cash_coverage_ratio', '0.400000');

        $providers = collect($response->json('data.finance.providers'));
        $this->assertSame('200.000000', $providers->firstWhere('platform', 'monetag')['reported_range_idr']);
        $this->assertSame('120.000000', $providers->firstWhere('platform', 'monetag')['payout_received_all_time_idr']);
        $this->assertSame('80.000000', $providers->firstWhere('platform', 'monetag')['unpaid_reported_all_time_idr']);
        $this->assertSame('Manual/CSV', $providers->firstWhere('platform', 'monetag')['reporting_label']);
        $this->assertSame('API belum terhubung', $providers->firstWhere('platform', 'adsterra')['reporting_label']);

        $daily = collect($response->json('data.finance.daily'))->firstWhere('date', $date);
        $this->assertSame(4, $daily['candidate_clicks']);
        $this->assertSame('300.000000', $daily['revenue_pool_idr']);
        $this->assertSame('75.000000', $daily['average_per_candidate_idr']);
        $this->assertSame('230.000000', $daily['owner_margin_idr']);
        $this->assertSame('above_threshold_below_plan', $daily['threshold_status']);

        $warnings = collect($response->json('data.finance.warnings'));
        $this->assertTrue($warnings->contains('code', 'cash_shortfall'));
        $this->assertFalse($warnings->contains('code', 'reported_below_member_cost'));
    }

    public function test_provider_payout_crud_is_admin_only_and_audited(): void
    {
        $admin = User::factory()->admin()->create();
        $member = User::factory()->create();

        $this->actingAs($member)->postJson('/api/admin/reconciliation/payouts', [
            'platform' => 'monetag',
            'received_date' => '2027-01-01',
            'currency' => 'USD',
            'amount' => 10,
            'exchange_rate_idr' => 16000,
        ])->assertForbidden();

        $created = $this->actingAs($admin)->postJson('/api/admin/reconciliation/payouts', [
            'platform' => 'Monetag',
            'received_date' => '2027-01-01',
            'currency' => 'USD',
            'amount' => 10,
            'exchange_rate_idr' => 16000,
            'method' => 'PayPal',
            'period_start' => '2026-12-01',
            'period_end' => '2026-12-31',
            'notes' => 'Payout pertama',
        ])->assertCreated()
            ->assertJsonPath('data.platform', 'monetag')
            ->assertJsonPath('data.label', 'Monetag')
            ->assertJsonPath('data.amount_idr', '160000.000000');
        $id = $created->json('data.id');

        $this->actingAs($admin)->patchJson('/api/admin/reconciliation/payouts/'.$id, [
            'platform' => 'monetag',
            'received_date' => '2027-01-02',
            'currency' => 'USD',
            'amount' => 11,
            'exchange_rate_idr' => 16000,
            'method' => 'PayPal',
            'period_start' => '2026-12-01',
            'period_end' => '2026-12-31',
        ])->assertOk()->assertJsonPath('data.amount_idr', '176000.000000');

        $this->assertDatabaseHas('audit_logs', ['action' => 'reconciliation.payout_created']);
        $this->assertDatabaseHas('audit_logs', ['action' => 'reconciliation.payout_updated']);

        $this->actingAs($member)->deleteJson('/api/admin/reconciliation/payouts/'.$id)
            ->assertForbidden();
        $this->actingAs($admin)->deleteJson('/api/admin/reconciliation/payouts/'.$id)
            ->assertOk();
        $this->assertDatabaseMissing('provider_payouts', ['public_id' => $id]);
        $this->assertDatabaseHas('audit_logs', ['action' => 'reconciliation.payout_deleted']);
    }

    public function test_monetag_manual_report_and_status_are_exposed(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->postJson('/api/admin/reconciliation/reports', [
            'platform' => 'Monetag',
            'report_date' => '2026-12-31',
            'placement' => 'flow_total',
            'impressions' => 1000,
            'provider_clicks' => 25,
            'currency' => 'USD',
            'revenue_amount' => 2,
            'exchange_rate_idr' => 16000,
        ])->assertCreated()
            ->assertJsonPath('data.platform', 'monetag')
            ->assertJsonPath('data.revenue_idr', '32000.000000');

        $index = $this->actingAs($admin)->getJson('/api/admin/reconciliation')->assertOk();
        $credentials = collect($index->json('data.credentials'));
        $this->assertSame(['monetag', 'hilltopads', 'adsterra'], $credentials->pluck('platform')->all());
        $this->assertSame('manual_csv', $credentials->firstWhere('platform', 'monetag')['status']);
        $this->assertSame('Manual/CSV', $credentials->firstWhere('platform', 'monetag')['reporting_label']);
        $this->assertStringContainsString('monetag,', $index->json('data.csv_template.example'));
    }

    public function test_payout_and_finance_range_validation(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->postJson('/api/admin/reconciliation/payouts', [
            'platform' => 'adsterra',
            'received_date' => '2027-01-01',
            'currency' => 'USD',
            'amount' => 10,
        ])->assertUnprocessable()->assertJsonValidationErrors('exchange_rate_idr');

        $this->actingAs($admin)->postJson('/api/admin/reconciliation/payouts', [
            'platform' => 'adsterra',
            'received_date' => '2027-01-01',
            'currency' => 'IDR',
            'amount' => 1000,
            'period_start' => '2026-12-31',
            'period_end' => '2026-12-01',
        ])->assertUnprocessable()->assertJsonValidationErrors('period_end');

        $this->actingAs($admin)->getJson(
            '/api/admin/reconciliation?finance_start=2027-01-02&finance_end=2027-01-01'
        )->assertUnprocessable()->assertJsonValidationErrors('finance_start');
    }

    private function earning(User $member, Shortlink $link, string $date, string $status, string $amount): void
    {
        EarningRecord::query()->create([
            'user_id' => $member->id,
            'shortlink_id' => $link->id,
            'amount' => $amount,
            'estimated_amount' => $amount,
            'currency' => 'IDR',
            'cpm_snapshot' => '35000',
            'status' => $status,
            'reconciliation_date' => $date,
        ]);
    }

    private function report(
        string $platform,
        string $date,
        string $placement,
        string $revenue,
        int $impressions,
        int $clicks,
    ): void {
        AdRevenueReport::query()->create([
            'platform' => $platform,
            'report_date' => $date,
            'placement' => $placement,
            'impressions' => $impressions,
            'provider_clicks' => $clicks,
            'currency' => 'IDR',
            'revenue_amount' => $revenue,
            'exchange_rate_idr' => '1',
            'source' => 'manual',
            'status' => 'active',
        ]);
    }

    private function withdrawal(
        User $member,
        Wallet $wallet,
        string $status,
        string $amount,
        string $net,
        ?string $paidAt = null,
    ): void {
        Withdrawal::query()->create([
            'user_id' => $member->id,
            'wallet_id' => $wallet->id,
            'amount' => $amount,
            'fee' => bcsub($amount, $net, 6),
            'net_amount' => $net,
            'currency' => 'IDR',
            'method' => 'bank',
            'provider' => 'BCA',
            'account_name' => $member->name,
            'account_number' => '1234567890',
            'status' => $status,
            'paid_at' => $paidAt,
        ]);
    }
}
