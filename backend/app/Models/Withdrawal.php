<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

class Withdrawal extends Model
{
    protected $fillable = [
        'public_id', 'user_id', 'wallet_id', 'amount', 'fee', 'net_amount',
        'currency', 'method', 'provider', 'account_name', 'account_number',
        'status', 'admin_notes', 'reviewed_by', 'reviewed_at', 'paid_at',
    ];

    protected $hidden = ['account_number'];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:6',
            'fee' => 'decimal:6',
            'net_amount' => 'decimal:6',
            'account_number' => 'encrypted',
            'reviewed_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Withdrawal $withdrawal): void {
            $withdrawal->public_id ??= (string) Str::uuid();
        });
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function wallet(): BelongsTo
    {
        return $this->belongsTo(Wallet::class);
    }

    public function maskedAccountNumber(): string
    {
        $number = (string) $this->account_number;
        if (strlen($number) <= 4) {
            return '****';
        }

        return str_repeat('*', max(4, strlen($number) - 4)).substr($number, -4);
    }
}
