<?php

namespace Tests\Feature;

use App\Models\Setting;
use App\Models\User;
use App\Models\Withdrawal;
use App\Services\SettingsService;
use App\Services\WalletService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MinimumWithdrawalTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        config([
            'dinozlink.frontend_url' => 'http://localhost:5173',
            'sanctum.stateful' => ['localhost:5173'],
        ]);
        $this->withHeaders(['Referer' => 'http://localhost:5173/login']);
    }

    public function test_default_minimum_withdrawal_is_50000(): void
    {
        $this->assertSame('50000', config('dinozlink.defaults.minimum_withdrawal_idr'));
        $this->assertSame('50000.000000', app(SettingsService::class)->decimal('minimum_withdrawal_idr'));

        $user = User::factory()->create();
        $this->actingAs($user)->getJson('/api/wallet')
            ->assertOk()
            ->assertJsonPath('data.minimum_withdrawal_idr', '50000.000000');
    }

    public function test_migration_updates_existing_minimum_withdrawal_to_50000(): void
    {
        Setting::query()->updateOrCreate(
            ['key' => 'minimum_withdrawal_idr'],
            ['value' => '12345']
        );

        $migration = require database_path('migrations/2027_01_01_180000_update_minimum_withdrawal_to_50000.php');
        $migration->up();

        $this->assertDatabaseHas('settings', [
            'key' => 'minimum_withdrawal_idr',
            'value' => '50000',
        ]);
    }

    public function test_withdrawal_below_50000_is_rejected_and_at_50000_is_created(): void
    {
        $user = User::factory()->create();
        $wallets = app(WalletService::class);
        $wallets->ensureWallet($user);
        $wallets->mutate($user, '100000', 'admin_adjustment_credit', 'credit', 'minimum-wd-seed', [
            'available' => '100000',
        ]);

        $payload = [
            'method' => 'ewallet',
            'provider' => 'DANA',
            'account_name' => 'Publisher Minimum',
            'account_number' => '081234567890',
        ];

        $this->actingAs($user)->postJson('/api/withdrawals', [
            ...$payload,
            'amount' => 49999,
            'idempotency_key' => 'minimum-wd-below',
        ])->assertUnprocessable()
            ->assertJsonValidationErrors('amount')
            ->assertJsonPath('errors.amount.0', 'Nominal di bawah minimum withdrawal Rp50.000.');

        $this->assertSame(0, Withdrawal::query()->count());
        $this->assertDatabaseHas('wallets', [
            'user_id' => $user->id,
            'available_balance' => '100000.000000',
            'reserved_balance' => '0.000000',
        ]);

        $this->actingAs($user)->postJson('/api/withdrawals', [
            ...$payload,
            'amount' => 50000,
            'idempotency_key' => 'minimum-wd-exact',
        ])->assertCreated()
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.amount', '50000.000000');

        $this->assertDatabaseHas('wallets', [
            'user_id' => $user->id,
            'available_balance' => '50000.000000',
            'reserved_balance' => '50000.000000',
        ]);
    }
}
