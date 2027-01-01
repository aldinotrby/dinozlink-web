<?php

namespace App\Services;

use App\Models\AbuseReport;
use App\Models\AdRevenueReport;
use App\Models\AdSlot;
use App\Models\Article;
use App\Models\AuditLog;
use App\Models\EarningRecord;
use App\Models\HelpChannel;
use App\Models\ProviderApiCredential;
use App\Models\ProviderPayout;
use App\Models\RevenueReconciliation;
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
            'city' => $user->city,
            'auth_provider' => $user->google_id ? 'google' : 'email',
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
            'is_placeholder' => $slot->isPlaceholder(),
            'sort_order' => (int) $slot->sort_order,
            'notes' => $slot->notes,
            'created_at' => $slot->created_at?->toIso8601String(),
            'updated_at' => $slot->updated_at?->toIso8601String(),
        ];
    }

    public static function helpChannel(HelpChannel $channel, bool $admin = false): array
    {
        $data = [
            'id' => $channel->public_id,
            'type' => $channel->type,
            'label' => $channel->label,
            'description' => $channel->description,
            'button_text' => $channel->button_text,
            'display_value' => $channel->displayValue(),
            'action_url' => $channel->actionUrl(),
            'sort_order' => (int) $channel->sort_order,
            'is_active' => (bool) $channel->is_active,
        ];
        if ($admin) {
            // Field mentah hanya untuk formulir panel admin.
            $data['value'] = $channel->value;
            $data['url'] = $channel->url;
            $data['prefilled_message'] = $channel->prefilled_message;
            $data['created_at'] = $channel->created_at?->toIso8601String();
            $data['updated_at'] = $channel->updated_at?->toIso8601String();
        }

        return $data;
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
            'cover_url' => ArticleCoverService::displayUrl($article->cover_url),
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
            'candidate_clicks_count' => (int) ($link->candidate_clicks_count ?? 0),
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

    /**
     * Alasan penolakan versi member: bahasa validasi netral tanpa
     * menyebut sumber pendapatan. Baris lama yang tersimpan dengan
     * istilah internal diganti kalimat generik.
     */
    private static function publicRejectionReason(?string $reason): ?string
    {
        if ($reason === null || $reason === '') {
            return $reason;
        }

        if (preg_match('/iklan|provider|rekonsiliasi|penyedia|pengiklan/i', $reason)) {
            return 'Klik tidak lolos tahap validasi periode.';
        }

        return $reason;
    }

    public static function earning(EarningRecord $earning, bool $forAdmin = false): array
    {
        $data = [
            'id' => $earning->public_id,
            'amount' => self::money($earning->amount),
            'currency' => $earning->currency,
            'cpm_snapshot' => self::money($earning->cpm_snapshot),
            'status' => $earning->status,
            'estimated_amount' => $earning->estimated_amount !== null ? self::money($earning->estimated_amount) : null,
            'reconciliation_date' => $earning->reconciliation_date?->toDateString(),
            'revenue_reconciliation_id' => $earning->relationLoaded('revenueReconciliation') && $earning->revenueReconciliation
                ? $earning->revenueReconciliation->public_id
                : null,
            'provider_revenue_per_click_idr' => $earning->provider_revenue_per_click_idr !== null
                ? self::money($earning->provider_revenue_per_click_idr) : null,
            'publisher_cap_idr' => $earning->publisher_cap_idr !== null
                ? self::money($earning->publisher_cap_idr) : null,
            'reconciled_at' => $earning->reconciled_at?->toIso8601String(),
            'rejection_reason' => $forAdmin
                ? $earning->rejection_reason
                : self::publicRejectionReason($earning->rejection_reason),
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

    public static function adRevenueReport(AdRevenueReport $report): array
    {
        return [
            'id' => $report->public_id,
            'platform' => $report->platform,
            'report_date' => $report->report_date?->toDateString(),
            'placement' => $report->placement,
            'impressions' => (int) $report->impressions,
            'provider_clicks' => (int) $report->provider_clicks,
            'currency' => $report->currency,
            'revenue_amount' => self::money($report->revenue_amount),
            'exchange_rate_idr' => self::money($report->exchange_rate_idr),
            'revenue_idr' => self::money($report->revenue_idr),
            'notes' => $report->notes,
            'source' => $report->source,
            'status' => $report->status,
            'fingerprint' => $report->fingerprint,
            'created_at' => $report->created_at?->toIso8601String(),
            'updated_at' => $report->updated_at?->toIso8601String(),
        ];
    }

    public static function revenueReconciliation(RevenueReconciliation $reconciliation): array
    {
        return [
            'id' => $reconciliation->public_id,
            'reconciliation_date' => $reconciliation->reconciliation_date?->toDateString(),
            'date' => $reconciliation->reconciliation_date?->toDateString(),
            'status' => $reconciliation->status,
            'candidate_count' => (int) $reconciliation->candidate_count,
            'approved_quota_count' => (int) $reconciliation->approved_count,
            'approved_count' => (int) $reconciliation->approved_count,
            'rejected_count' => (int) $reconciliation->rejected_count,
            'held_count' => (int) $reconciliation->held_count,
            'reports_count' => (int) $reconciliation->reports_count,
            'report_count' => (int) $reconciliation->reports_count,
            'pool_revenue_idr' => self::money($reconciliation->pool_revenue_idr),
            'total_revenue_idr' => self::money($reconciliation->pool_revenue_idr),
            'average_revenue_per_click_idr' => self::money($reconciliation->average_revenue_per_click_idr),
            'average_per_click_idr' => self::money($reconciliation->average_revenue_per_click_idr),
            'provider_revenue_per_click_idr' => self::money($reconciliation->average_revenue_per_click_idr),
            'publisher_cap_idr' => self::money($reconciliation->publisher_cap_idr),
            'credit_per_click_idr' => self::money($reconciliation->credit_per_click_idr),
            'total_credit_idr' => self::money(bcmul((string) $reconciliation->credit_per_click_idr, (string) $reconciliation->approved_count, 6)),
            'total_credited_idr' => self::money(bcmul((string) $reconciliation->credit_per_click_idr, (string) $reconciliation->approved_count, 6)),
            'valid_threshold_idr' => self::money($reconciliation->valid_threshold_idr),
            'target_revenue_per_click_idr' => self::money($reconciliation->valid_threshold_idr),
            'publisher_revenue_share_percent' => self::money($reconciliation->publisher_revenue_share_percent),
            'include_landing' => (bool) $reconciliation->include_landing,
            'manual_decision' => $reconciliation->manual_decision,
            'processed_at' => $reconciliation->processed_at?->toIso8601String(),
            'reversed_at' => $reconciliation->reversed_at?->toIso8601String(),
            'created_at' => $reconciliation->created_at?->toIso8601String(),
            'updated_at' => $reconciliation->updated_at?->toIso8601String(),
        ];
    }

    /**
     * Status kredensial provider tanpa pernah mengembalikan kuncinya.
     * Status selalu api_not_connected sampai adapter resmi terverifikasi.
     */
    public static function providerCredential(string $platform, ?ProviderApiCredential $credential): array
    {
        $hasKey = $credential?->hasApiKey() ?? false;
        $isMonetag = $platform === 'monetag';

        return [
            'id' => $credential?->public_id,
            'platform' => $platform,
            'label' => ProviderApiCredential::LABELS[$platform] ?? ucfirst($platform),
            'status' => $isMonetag ? 'manual_csv' : 'api_not_connected',
            'api_status' => $isMonetag ? 'manual_csv' : 'api_not_connected',
            'reporting_mode' => $isMonetag ? 'manual_csv' : 'api_not_connected',
            'reporting_label' => $isMonetag ? 'Manual/CSV' : 'API belum terhubung',
            'has_api_key' => $hasKey,
            'api_key_masked' => $hasKey ? '********' : null,
            'last_checked_at' => $credential?->last_checked_at?->toIso8601String(),
            'updated_at' => $credential?->updated_at?->toIso8601String(),
        ];
    }

    public static function providerPayout(ProviderPayout $payout): array
    {
        return [
            'id' => $payout->public_id,
            'platform' => $payout->platform,
            'label' => ProviderApiCredential::LABELS[$payout->platform] ?? ucfirst($payout->platform),
            'received_date' => $payout->received_date?->toDateString(),
            'currency' => $payout->currency,
            'amount' => self::money($payout->amount),
            'exchange_rate_idr' => self::money($payout->exchange_rate_idr),
            'amount_idr' => self::money($payout->amount_idr),
            'method' => $payout->method,
            'period_start' => $payout->period_start?->toDateString(),
            'period_end' => $payout->period_end?->toDateString(),
            'notes' => $payout->notes,
            'created_at' => $payout->created_at?->toIso8601String(),
            'updated_at' => $payout->updated_at?->toIso8601String(),
        ];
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
