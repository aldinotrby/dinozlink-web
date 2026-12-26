<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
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
                'minimum_withdrawal_idr' => $settings->decimal('minimum_withdrawal_idr'),
                'withdrawal_fee_idr' => $settings->decimal('withdrawal_fee_idr'),
                'publisher_cpm_idr' => $settings->decimal('publisher_cpm_idr'),
                'cpm_is_sample' => true,
                'earnings' => $user->earningRecords()->with('shortlink')->latest()->limit(50)->get()
                    ->map(fn ($earning) => Presenter::earning($earning))->values(),
                'transactions' => $wallet->transactions()->latest('id')->limit(50)->get()
                    ->map(fn ($transaction) => Presenter::transaction($transaction))->values(),
            ],
        ]);
    }
}
