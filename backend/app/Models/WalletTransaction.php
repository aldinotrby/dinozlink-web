<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;
use LogicException;

class WalletTransaction extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = [
        'public_id', 'wallet_id', 'user_id', 'type', 'direction', 'amount',
        'currency', 'balance_before', 'balance_after', 'pending_before',
        'pending_after', 'reserved_before', 'reserved_after', 'status',
        'reference_type', 'reference_id', 'idempotency_key', 'description',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:6',
            'balance_before' => 'decimal:6',
            'balance_after' => 'decimal:6',
            'pending_before' => 'decimal:6',
            'pending_after' => 'decimal:6',
            'reserved_before' => 'decimal:6',
            'reserved_after' => 'decimal:6',
            'created_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (WalletTransaction $transaction): void {
            $transaction->public_id ??= (string) Str::uuid();
        });
        static::updating(function (): void {
            throw new LogicException('Wallet transactions are append-only.');
        });
        static::deleting(function (): void {
            throw new LogicException('Wallet transactions are append-only.');
        });
    }

    public function wallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
