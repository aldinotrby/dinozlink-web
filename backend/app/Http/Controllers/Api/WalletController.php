<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\EarningRecord;
use App\Services\Presenter;
use App\Services\SettingsService;
use App\Services\WalletService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WalletController extends Controller
{
    public function __invoke(Request $request, WalletService $wallets, SettingsService $settings): JsonResponse
    {
        $user = $request->user();
        $wallet = $wallets->ensureWallet($user);

        return response()->json([
            'success' => true,
            'data' => [
                'wallet' => Presenter::wallet($wallet),
                'summary' => [
                    'candidate_earnings_count' => EarningRecord::query()->where('user_id', $user->id)->where('status', 'awaiting_reconciliation')->count(),
                    'candidate_earnings_amount' => Presenter::money(EarningRecord::query()->where('user_id', $user->id)->where('status', 'awaiting_reconciliation')->sum('amount')),
                    'awaiting_reconciliation_count' => EarningRecord::query()->where('user_id', $user->id)->where('status', 'awaiting_reconciliation')->count(),
                    'awaiting_reconciliation_amount' => Presenter::money(EarningRecord::query()->where('user_id', $user->id)->where('status', 'awaiting_reconciliation')->sum('amount')),
                    'reconciliation_rejected_count' => EarningRecord::query()->where('user_id', $user->id)->where('status', 'reconciliation_rejected')->count(),
                    'reconciliation_rejected_amount' => Presenter::money(EarningRecord::query()->where('user_id', $user->id)->where('status', 'reconciliation_rejected')->sum('amount')),
                    'estimated_earnings_count' => EarningRecord::query()->where('user_id', $user->id)->where('status', 'estimated')->count(),
                    'estimated_earnings_amount' => Presenter::money(EarningRecord::query()->where('user_id', $user->id)->where('status', 'estimated')->sum('amount')),
                    'confirmed_earnings_count' => EarningRecord::query()->where('user_id', $user->id)->where('status', 'confirmed')->count(),
                    'confirmed_earnings_amount' => Presenter::money(EarningRecord::query()->where('user_id', $user->id)->where('status', 'confirmed')->sum('amount')),
                ],
                'minimum_withdrawal_idr' => $settings->decimal('minimum_withdrawal_idr'),
                'withdrawal_fee_idr' => $settings->decimal('withdrawal_fee_idr'),
                'publisher_cpm_idr' => $settings->decimal('publisher_cpm_idr'),
                'cpm_is_sample' => false,
                'earnings' => $user->earningRecords()->with(['shortlink', 'revenueReconciliation'])->latest()->limit(50)->get()
                    ->map(fn ($earning) => Presenter::earning($earning))->values(),
                'transactions' => $wallet->transactions()->latest('id')->limit(50)->get()
                    ->map(fn ($transaction) => Presenter::transaction($transaction))->values(),
            ],
        ]);
    }
}
