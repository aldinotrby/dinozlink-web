<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Withdrawal;
use App\Services\Presenter;
use App\Services\SettingsService;
use App\Services\WalletService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class WithdrawalController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $withdrawals = $request->user()->withdrawals()->latest()->paginate(20);

        return response()->json([
            'success' => true,
            'data' => collect($withdrawals->items())->map(fn (Withdrawal $w) => Presenter::withdrawal($w))->values(),
            'meta' => [
                'current_page' => $withdrawals->currentPage(),
                'last_page' => $withdrawals->lastPage(),
                'total' => $withdrawals->total(),
            ],
        ]);
    }

    public function store(Request $request, SettingsService $settings, WalletService $wallets): JsonResponse
    {
        // Syarat keras withdrawal: email member wajib terverifikasi
        // (OTP email, login Google terverifikasi, atau verifikasi
        // manual admin). Ditolak sebelum validasi/reservasi saldo agar
        // dana tidak pernah terkunci untuk pengajuan yang tidak sah.
        // Withdrawal lama yang sudah pending tidak dibatalkan
        // retroaktif dan tetap dapat diproses admin.
        if (! $request->user()->fresh()->hasVerifiedEmail()) {
            return response()->json([
                'success' => false,
                'code' => 'email_verification_required',
                'message' => 'Verifikasi email dulu sebelum withdrawal. Buka Pengaturan → Keamanan akun, kirim kode OTP ke email Anda, lalu masukkan kodenya.',
            ], 403);
        }

        $data = $request->validate([
            'amount' => ['required', 'numeric', 'min:1'],
            'method' => ['required', Rule::in(['bank', 'ewallet'])],
            'provider' => ['required', 'string', 'max:50'],
            'account_name' => ['required', 'string', 'max:100'],
            'account_number' => ['required', 'string', 'min:4', 'max:50'],
            'idempotency_key' => ['nullable', 'string', 'max:100'],
        ]);

        $amount = number_format((float) $data['amount'], 6, '.', '');
        $minimum = $settings->decimal('minimum_withdrawal_idr', '20000.000000');
        if (bccomp($amount, $minimum, 6) < 0) {
            throw ValidationException::withMessages([
                'amount' => 'Nominal di bawah minimum withdrawal Rp'.number_format((float) $minimum, 0, ',', '.').'.',
            ]);
        }

        $fee = $settings->decimal('withdrawal_fee_idr', '0.000000');
        if (bccomp($fee, $amount, 6) >= 0) {
            throw ValidationException::withMessages(['amount' => 'Nominal harus lebih besar dari biaya withdrawal.']);
        }

        $user = $request->user();
        $wallet = $wallets->ensureWallet($user);
        $clientKey = $data['idempotency_key'] ?? (string) Str::uuid();
        $reservationKey = 'withdrawal-reservation:'.$user->id.':'.$clientKey;

        $existingTransaction = \App\Models\WalletTransaction::query()->where('idempotency_key', $reservationKey)->first();
        if ($existingTransaction && $existingTransaction->reference_id) {
            $existing = Withdrawal::query()->whereKey($existingTransaction->reference_id)->where('user_id', $user->id)->first();
            if ($existing) {
                return response()->json([
                    'success' => true,
                    'data' => Presenter::withdrawal($existing),
                    'message' => 'Pengajuan withdrawal sudah tercatat.',
                ]);
            }
        }

        $withdrawal = DB::transaction(function () use ($user, $wallet, $amount, $fee, $data, $wallets, $reservationKey): Withdrawal {
            $withdrawal = Withdrawal::query()->create([
                'user_id' => $user->id,
                'wallet_id' => $wallet->id,
                'amount' => $amount,
                'fee' => $fee,
                'net_amount' => bcsub($amount, $fee, 6),
                'currency' => 'IDR',
                'method' => $data['method'],
                'provider' => $data['provider'],
                'account_name' => $data['account_name'],
                'account_number' => preg_replace('/\s+/', '', $data['account_number']),
                'status' => 'pending',
            ]);

            $wallets->reserveWithdrawal($user, $amount, $reservationKey, $withdrawal->id);

            return $withdrawal;
        });

        return response()->json([
            'success' => true,
            'data' => Presenter::withdrawal($withdrawal),
            'message' => 'Withdrawal diajukan dan dana direservasi.',
        ], 201);
    }

    public function cancel(Request $request, string $publicId, WalletService $wallets): JsonResponse
    {
        $user = $request->user();
        $withdrawal = $user->withdrawals()->where('public_id', $publicId)->firstOrFail();

        $withdrawal = DB::transaction(function () use ($withdrawal, $user, $wallets): Withdrawal {
            $locked = Withdrawal::query()->whereKey($withdrawal->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'pending') {
                throw ValidationException::withMessages([
                    'status' => 'Withdrawal hanya dapat dibatalkan saat masih pending.',
                ]);
            }
            $wallets->refundWithdrawal(
                $user,
                number_format((float) $locked->amount, 6, '.', ''),
                'withdrawal-refund:'.$locked->id,
                $locked->id,
                'withdrawal_rejected'
            );
            $locked->forceFill(['status' => 'cancelled'])->save();

            return $locked;
        });

        return response()->json([
            'success' => true,
            'data' => Presenter::withdrawal($withdrawal),
            'message' => 'Withdrawal dibatalkan dan dana dikembalikan.',
        ]);
    }
}
