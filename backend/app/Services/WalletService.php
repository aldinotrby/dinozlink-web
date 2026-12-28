<?php

namespace App\Services;

use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class WalletService
{
    public function ensureWallet(User|int $user, string $currency = 'IDR'): Wallet
    {
        $userId = $user instanceof User ? $user->id : $user;

        return Wallet::query()->firstOrCreate(
            ['user_id' => $userId, 'currency' => $currency],
            ['available_balance' => '0.000000', 'pending_balance' => '0.000000', 'reserved_balance' => '0.000000']
        );
    }

    public function creditPendingEarning(User $user, string $amount, string $idempotencyKey, ?string $referenceType = null, ?int $referenceId = null): WalletTransaction
    {
        return $this->mutate($user, $amount, 'earning_pending', 'credit', $idempotencyKey, [
            'pending' => $amount,
        ], $referenceType, $referenceId, 'Estimasi earning masuk saldo pending');
    }

    /**
     * Debit saldo pending untuk membalik kredit rekonsiliasi. Ledger
     * tetap append-only: kredit lama tidak diubah, reversal adalah
     * baris debit baru yang idempoten lewat kuncinya.
     */
    public function reversePendingEarning(User $user, string $amount, string $idempotencyKey, ?int $referenceId = null, ?int $createdBy = null): WalletTransaction
    {
        return $this->mutate($user, $amount, 'earning_reconciliation_reversal', 'debit', $idempotencyKey, [
            'pending' => '-'.$amount,
        ], 'earning_record', $referenceId, 'Reversal rekonsiliasi: kredit pending ditarik kembali', $createdBy, true);
    }

    public function confirmEarning(User $user, string $amount, string $idempotencyKey, ?int $referenceId = null, ?int $createdBy = null): WalletTransaction
    {
        return $this->mutate($user, $amount, 'earning_credit', 'credit', $idempotencyKey, [
            'pending' => '-'.$amount,
            'available' => $amount,
        ], 'earning_record', $referenceId, 'Earning terkonfirmasi masuk saldo tersedia', $createdBy, true);
    }

    public function reserveWithdrawal(User $user, string $amount, string $idempotencyKey, ?int $referenceId = null): WalletTransaction
    {
        return $this->mutate($user, $amount, 'withdrawal_reservation', 'debit', $idempotencyKey, [
            'available' => '-'.$amount,
            'reserved' => $amount,
        ], 'withdrawal', $referenceId, 'Dana withdrawal direservasi', null, true);
    }

    public function refundWithdrawal(User $user, string $amount, string $idempotencyKey, int $referenceId, string $type = 'withdrawal_rejected'): WalletTransaction
    {
        return $this->mutate($user, $amount, $type, 'credit', $idempotencyKey, [
            'reserved' => '-'.$amount,
            'available' => $amount,
        ], 'withdrawal', $referenceId, 'Dana withdrawal dikembalikan', null, true);
    }

    public function completeWithdrawal(User $user, string $amount, string $idempotencyKey, int $referenceId, ?int $createdBy = null): WalletTransaction
    {
        return $this->mutate($user, $amount, 'withdrawal_completed', 'debit', $idempotencyKey, [
            'reserved' => '-'.$amount,
        ], 'withdrawal', $referenceId, 'Withdrawal dibayar manual', $createdBy, true);
    }

    /**
     * All balance mutations go through this method: row lock, non-negative
     * checks, idempotency, and an append-only ledger row.
     */
    public function mutate(
        User $user,
        string $amount,
        string $type,
        string $direction,
        string $idempotencyKey,
        array $deltas,
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?string $description = null,
        ?int $createdBy = null,
        bool $requireNonNegative = false,
    ): WalletTransaction {
        $amount = $this->normalize($amount);
        if (bccomp($amount, '0', 6) <= 0) {
            throw new InvalidArgumentException('Nominal mutasi harus lebih dari nol.');
        }

        $existing = WalletTransaction::query()->where('idempotency_key', $idempotencyKey)->first();
        if ($existing) {
            return $existing;
        }

        try {
            return DB::transaction(function () use ($user, $amount, $type, $direction, $idempotencyKey, $deltas, $referenceType, $referenceId, $description, $createdBy, $requireNonNegative): WalletTransaction {
                $existing = WalletTransaction::query()->where('idempotency_key', $idempotencyKey)->lockForUpdate()->first();
                if ($existing) {
                    return $existing;
                }

                $wallet = $this->ensureWallet($user);
                $wallet = Wallet::query()->whereKey($wallet->id)->lockForUpdate()->firstOrFail();

                $before = [
                    'available' => $this->normalize((string) $wallet->available_balance),
                    'pending' => $this->normalize((string) $wallet->pending_balance),
                    'reserved' => $this->normalize((string) $wallet->reserved_balance),
                ];
                $after = $before;

                foreach (['available', 'pending', 'reserved'] as $bucket) {
                    if (array_key_exists($bucket, $deltas)) {
                        $after[$bucket] = bcadd($before[$bucket], $this->normalize((string) $deltas[$bucket], true), 6);
                    }
                    if ($requireNonNegative && bccomp($after[$bucket], '0', 6) < 0) {
                        throw ValidationException::withMessages([
                            'amount' => 'Saldo tidak mencukupi untuk operasi ini.',
                        ]);
                    }
                }

                $wallet->forceFill([
                    'available_balance' => $after['available'],
                    'pending_balance' => $after['pending'],
                    'reserved_balance' => $after['reserved'],
                ])->save();

                return WalletTransaction::query()->create([
                    'wallet_id' => $wallet->id,
                    'user_id' => $user->id,
                    'type' => $type,
                    'direction' => $direction,
                    'amount' => $amount,
                    'currency' => $wallet->currency,
                    'balance_before' => $before['available'],
                    'balance_after' => $after['available'],
                    'pending_before' => $before['pending'],
                    'pending_after' => $after['pending'],
                    'reserved_before' => $before['reserved'],
                    'reserved_after' => $after['reserved'],
                    'status' => 'completed',
                    'reference_type' => $referenceType,
                    'reference_id' => $referenceId,
                    'idempotency_key' => $idempotencyKey,
                    'description' => $description,
                    'created_by' => $createdBy,
                ]);
            });
        } catch (QueryException $exception) {
            $existing = WalletTransaction::query()->where('idempotency_key', $idempotencyKey)->first();
            if ($existing) {
                return $existing;
            }
            throw $exception;
        }
    }

    public function normalize(string $amount, bool $allowNegative = false): string
    {
        if (! is_numeric($amount)) {
            throw new InvalidArgumentException('Nominal tidak valid.');
        }
        $normalized = number_format((float) $amount, 6, '.', '');
        if (! $allowNegative && str_starts_with($normalized, '-')) {
            throw new InvalidArgumentException('Nominal tidak boleh negatif.');
        }

        return $normalized;
    }
}
