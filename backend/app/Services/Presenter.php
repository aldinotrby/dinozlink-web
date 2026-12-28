<?php

namespace App\Services;

use App\Models\AbuseReport;
use App\Models\AdSlot;
use App\Models\Article;
use App\Models\AuditLog;
use App\Models\EarningRecord;
use App\Models\Shortlink;
use App\Models\User;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use App\Models\Withdrawal;

class Presenter
{
    public static function user(User $user): array
    {
        $data = [
            'id' => $user->public_id,
            'name' => $user->name,
            'email' => $user->email,
            'role' => $user->role,
            'status' => $user->status,
            'suspended_reason' => $user->suspended_reason,
            'timezone' => $user->timezone,
            'locale' => $user->locale,
            'email_verified_at' => $user->email_verified_at?->toIso8601String(),
            'email_verified' => $user->hasVerifiedEmail(),
            'two_factor_enabled' => $user->hasConfirmedTwoFactor(),
            'created_at' => $user->created_at?->toIso8601String(),
        ];
        if (isset($user->shortlinks_count)) {
            $data['links_count'] = (int) $user->shortlinks_count;
        }
        if ($user->relationLoaded('wallet')) {
            $data['wallet'] = $user->wallet ? self::wallet($user->wallet) : null;
        }

        return $data;
    }

    public static function adSlot(AdSlot $slot): array
    {
        return [
            'id' => $slot->public_id,
            'placement' => $slot->placement,
            'name' => $slot->name,
            'platform' => $slot->platform,
            'ad_type' => $slot->ad_type,
            'position' => $slot->position,
            'render_mode' => $slot->render_mode,
            'code' => $slot->code,
            'is_active' => (bool) $slot->is_active,
            'sort_order' => (int) $slot->sort_order,
            'notes' => $slot->notes,
            'created_at' => $slot->created_at?->toIso8601String(),
            'updated_at' => $slot->updated_at?->toIso8601String(),
        ];
    }

    public static function article(Article $article): array
    {
        return [
            'id' => $article->public_id,
            'stage' => (int) $article->stage,
            'slug' => $article->slug,
            'title' => $article->title,
            'excerpt' => $article->excerpt,
            'body' => $article->body,
            'cover_url' => $article->cover_url,
            'author_name' => $article->author_name,
            'is_published' => (bool) $article->is_published,
            'published_at' => $article->published_at?->toIso8601String(),
            'created_at' => $article->created_at?->toIso8601String(),
            'updated_at' => $article->updated_at?->toIso8601String(),
        ];
    }

    public static function auditLog(AuditLog $log): array
    {
        return [
            'id' => $log->id,
            'action' => $log->action,
            'target_type' => $log->target_type,
            'target_id' => $log->target_id,
            'old_values' => $log->old_values,
            'new_values' => $log->new_values,
            'actor' => $log->relationLoaded('actor') && $log->actor
                ? self::user($log->actor)
                : null,
            'created_at' => $log->created_at?->toIso8601String(),
        ];
    }

    public static function shortlink(Shortlink $link, bool $includeOwner = false): array
    {
        $data = [
            'id' => $link->public_id,
            'code' => $link->code,
            'short_url' => $link->shortUrl(),
            'destination_url' => $link->destination_url,
            'title' => $link->title,
            'notes' => $link->notes,
            'status' => $link->status,
            'is_expired' => $link->isExpired(),
            'expires_at' => $link->expires_at?->toIso8601String(),
            'raw_visits_count' => (int) $link->raw_visits_count,
            'valid_clicks_count' => (int) $link->valid_clicks_count,
            'invalid_clicks_count' => (int) $link->invalid_clicks_count,
            'billable_events_count' => (int) $link->billable_events_count,
            'created_at' => $link->created_at?->toIso8601String(),
            'updated_at' => $link->updated_at?->toIso8601String(),
        ];
        if ($includeOwner && $link->relationLoaded('user') && $link->user) {
            $data['owner'] = self::user($link->user);
        }

        return $data;
    }

    public static function wallet(Wallet $wallet): array
    {
        return [
            'currency' => $wallet->currency,
            'available_balance' => self::money($wallet->available_balance),
            'pending_balance' => self::money($wallet->pending_balance),
            'reserved_balance' => self::money($wallet->reserved_balance),
        ];
    }

    public static function transaction(WalletTransaction $transaction): array
    {
        return [
            'id' => $transaction->public_id,
            'type' => $transaction->type,
            'direction' => $transaction->direction,
            'amount' => self::money($transaction->amount),
            'currency' => $transaction->currency,
            'balance_before' => self::money($transaction->balance_before),
            'balance_after' => self::money($transaction->balance_after),
            'pending_before' => self::money($transaction->pending_before),
            'pending_after' => self::money($transaction->pending_after),
            'reserved_before' => self::money($transaction->reserved_before),
            'reserved_after' => self::money($transaction->reserved_after),
            'status' => $transaction->status,
            'description' => $transaction->description,
            'created_at' => $transaction->created_at?->toIso8601String(),
        ];
    }

    public static function earning(EarningRecord $earning): array
    {
        $data = [
            'id' => $earning->public_id,
            'amount' => self::money($earning->amount),
            'currency' => $earning->currency,
            'cpm_snapshot' => self::money($earning->cpm_snapshot),
            'status' => $earning->status,
            'shortlink' => $earning->relationLoaded('shortlink') && $earning->shortlink
                ? ['code' => $earning->shortlink->code, 'title' => $earning->shortlink->title]
                : null,
            'confirmed_at' => $earning->confirmed_at?->toIso8601String(),
            'created_at' => $earning->created_at?->toIso8601String(),
        ];
        if ($earning->relationLoaded('user')) {
            $data['user'] = $earning->user ? self::user($earning->user) : null;
        }

        return $data;
    }

    public static function withdrawal(Withdrawal $withdrawal, bool $admin = false): array
    {
        $data = [
            'id' => $withdrawal->public_id,
            'amount' => self::money($withdrawal->amount),
            'fee' => self::money($withdrawal->fee),
            'net_amount' => self::money($withdrawal->net_amount),
            'currency' => $withdrawal->currency,
            'method' => $withdrawal->method,
            'provider' => $withdrawal->provider,
            'account_name' => $withdrawal->account_name,
            'account_number_masked' => $withdrawal->maskedAccountNumber(),
            'status' => $withdrawal->status,
            'admin_notes' => $withdrawal->admin_notes,
            'reviewed_at' => $withdrawal->reviewed_at?->toIso8601String(),
            'paid_at' => $withdrawal->paid_at?->toIso8601String(),
            'created_at' => $withdrawal->created_at?->toIso8601String(),
        ];
        if ($admin) {
            $data['account_number'] = $withdrawal->account_number;
            if ($withdrawal->relationLoaded('user') && $withdrawal->user) {
                $data['user'] = self::user($withdrawal->user);
            }
        }

        return $data;
    }

    public static function abuseReport(AbuseReport $report): array
    {
        return [
            'id' => $report->public_id,
            'reported_code' => $report->reported_code,
            'reported_url' => $report->reported_url,
            'category' => $report->category,
            'reporter_email' => $report->reporter_email,
            'description' => $report->description,
            'status' => $report->status,
            'admin_notes' => $report->admin_notes,
            'shortlink' => $report->relationLoaded('shortlink') && $report->shortlink
                ? self::shortlink($report->shortlink)
                : null,
            'created_at' => $report->created_at?->toIso8601String(),
        ];
    }

    public static function money(mixed $value): string
    {
        return number_format((float) $value, 6, '.', '');
    }
}
