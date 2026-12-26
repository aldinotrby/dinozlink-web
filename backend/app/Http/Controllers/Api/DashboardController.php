<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\EarningRecord;
use App\Models\ShortlinkEvent;
use App\Services\Presenter;
use App\Services\SettingsService;
use App\Services\WalletService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    public function __invoke(Request $request, WalletService $wallets, SettingsService $settings): JsonResponse
    {
        $user = $request->user();
        $wallet = $wallets->ensureWallet($user);

        $counts = ShortlinkEvent::query()
            ->where('user_id', $user->id)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $todayStart = Carbon::now($user->timezone ?: 'Asia/Jakarta')->startOfDay()->utc();
        $todayCounts = ShortlinkEvent::query()
            ->where('user_id', $user->id)
            ->where('created_at', '>=', $todayStart)
            ->selectRaw('status, COUNT(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status');

        $estimated = EarningRecord::query()->where('user_id', $user->id)->where('status', 'estimated')->sum('amount');
        $confirmed = EarningRecord::query()->where('user_id', $user->id)->where('status', 'confirmed')->sum('amount');
        $lifetime = EarningRecord::query()->where('user_id', $user->id)->whereIn('status', ['estimated', 'confirmed'])->sum('amount');

        $series = [];
        for ($i = 13; $i >= 0; $i--) {
            $day = Carbon::now($user->timezone ?: 'Asia/Jakarta')->subDays($i);
            $start = $day->copy()->startOfDay()->utc();
            $end = $day->copy()->endOfDay()->utc();
            $series[] = [
                'date' => $day->toDateString(),
                'valid_clicks' => ShortlinkEvent::query()->where('user_id', $user->id)->where('status', 'valid_click')->whereBetween('created_at', [$start, $end])->count(),
                'invalid_clicks' => ShortlinkEvent::query()->where('user_id', $user->id)->where('status', 'invalid_click')->whereBetween('created_at', [$start, $end])->count(),
                'billable_events' => ShortlinkEvent::query()->where('user_id', $user->id)->where('status', 'billable_event')->whereBetween('created_at', [$start, $end])->count(),
            ];
        }

        return response()->json([
            'success' => true,
            'data' => [
                'summary' => [
                    'total_links' => $user->shortlinks()->count(),
                    'raw_visits' => (int) ($counts['raw_visit'] ?? 0),
                    'valid_clicks' => (int) ($counts['valid_click'] ?? 0),
                    'invalid_clicks' => (int) ($counts['invalid_click'] ?? 0),
                    'billable_events' => (int) ($counts['billable_event'] ?? 0),
                    'today_valid_clicks' => (int) ($todayCounts['valid_click'] ?? 0),
                    'today_billable_events' => (int) ($todayCounts['billable_event'] ?? 0),
                    'estimated_earnings' => Presenter::money($estimated),
                    'confirmed_earnings' => Presenter::money($confirmed),
                    'lifetime_earnings' => Presenter::money($lifetime),
                    'publisher_cpm_idr' => $settings->decimal('publisher_cpm_idr'),
                    'cpm_is_sample' => true,
                ],
                'wallet' => Presenter::wallet($wallet),
                'series' => $series,
                'recent_links' => $user->shortlinks()->latest()->limit(5)->get()
                    ->map(fn ($link) => Presenter::shortlink($link))->values(),
            ],
        ]);
    }
}
