<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\MonetizationSession;
use App\Models\Shortlink;
use App\Models\ShortlinkEvent;
use App\Services\AdSlotService;
use App\Services\EarningService;
use App\Services\SettingsService;
use App\Services\UrlSafetyValidator;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Response;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class RedirectController extends Controller
{
    public function show(
        Request $request,
        string $code,
        SettingsService $settings,
        AdSlotService $adSlots,
    ): View|RedirectResponse|Response {
        $link = Shortlink::query()->with('user')->where('code', $code)->first();
        if (! $link) {
            return response()->view('redirect.error', [
                'title' => 'Tautan tidak ditemukan',
                'message' => 'Shortlink yang Anda buka tidak tersedia.',
            ], 404)->header('X-Robots-Tag', 'noindex, nofollow');
        }

        if ($link->status !== 'active' || $link->isExpired() || ! $link->user?->isActive()) {
            return response()->view('redirect.error', [
                'title' => 'Tautan tidak aktif',
                'message' => 'Shortlink ini dinonaktifkan, kedaluwarsa, atau sedang ditinjau.',
            ], 410)->header('X-Robots-Tag', 'noindex, nofollow');
        }

        $visitorHash = $this->visitorHash($request);
        $this->recordEvent($link, null, 'raw_visit', null, $visitorHash, $request);
        $link->increment('raw_visits_count');

        $countdown = max(0, $settings->integer('countdown_seconds', 5));
        $plainToken = Str::random(64);
        $session = MonetizationSession::query()->create([
            'shortlink_id' => $link->id,
            'token_hash' => hash('sha256', $plainToken),
            'nonce' => Str::random(48),
            'visitor_hash' => $visitorHash,
            'status' => 'pending',
            'issued_at' => now(),
            'min_wait_until' => now()->addSeconds($countdown),
            'expires_at' => now()->addMinutes(10),
        ]);

        return response()->view('redirect.interstitial', [
            'link' => $link,
            'token' => $plainToken,
            'countdown' => $countdown,
            'minWaitTimestamp' => $session->min_wait_until->timestamp,
            'adSlot' => $adSlots->slot('interstitial'),
            'frontendUrl' => rtrim((string) config('dinozlink.frontend_url'), '/'),
        ])->header('X-Robots-Tag', 'noindex, nofollow')
            ->header('Referrer-Policy', 'no-referrer');
    }

    public function continue(
        Request $request,
        string $code,
        SettingsService $settings,
        EarningService $earnings,
        UrlSafetyValidator $validator,
    ): RedirectResponse|View|Response {
        $data = $request->validate([
            'token' => ['required', 'string', 'max:200'],
        ]);

        $link = Shortlink::query()->with('user')->where('code', $code)->first();
        if (! $link) {
            abort(404);
        }

        $visitorHash = $this->visitorHash($request);
        $session = MonetizationSession::query()
            ->where('shortlink_id', $link->id)
            ->where('token_hash', hash('sha256', $data['token']))
            ->first();

        if (! $session) {
            $this->recordInvalid($link, null, 'token_invalid', $visitorHash, $request);

            return response()->view('redirect.error', [
                'title' => 'Token tidak valid',
                'message' => 'Sesi halaman perantara tidak dikenali. Buka kembali shortlink dari awal.',
            ], 422)->header('X-Robots-Tag', 'noindex, nofollow');
        }

        if ($session->status !== 'pending') {
            $this->recordInvalid($link, $session, 'token_reused', $visitorHash, $request);

            return response()->view('redirect.error', [
                'title' => 'Sesi sudah digunakan',
                'message' => 'Token halaman perantara hanya dapat dipakai satu kali.',
            ], 410)->header('X-Robots-Tag', 'noindex, nofollow');
        }

        if ($session->expires_at->isPast()) {
            $session->forceFill(['status' => 'expired', 'invalid_reason' => 'token_expired'])->save();
            $this->recordInvalid($link, $session, 'token_expired', $visitorHash, $request);

            return response()->view('redirect.error', [
                'title' => 'Sesi kedaluwarsa',
                'message' => 'Buka kembali shortlink untuk membuat sesi baru.',
            ], 410)->header('X-Robots-Tag', 'noindex, nofollow');
        }

        if (now()->lt($session->min_wait_until)) {
            $remaining = max(1, now()->diffInSeconds($session->min_wait_until, false));

            return back()->withErrors([
                'countdown' => "Tunggu {$remaining} detik lagi sebelum melanjutkan.",
            ])->withInput();
        }

        // Atomically consume the one-time token.
        $consumed = MonetizationSession::query()
            ->whereKey($session->id)
            ->where('status', 'pending')
            ->update([
                'status' => 'completed',
                'completed_at' => now(),
                'updated_at' => now(),
            ]);
        if ($consumed !== 1) {
            $this->recordInvalid($link, $session, 'token_reused', $visitorHash, $request);
            abort(410, 'Sesi sudah digunakan.');
        }
        $session->refresh();

        if ($link->status !== 'active' || $link->isExpired() || ! $link->user?->isActive()) {
            $session->forceFill(['invalid_reason' => 'link_inactive'])->save();
            $this->recordInvalid($link, $session, 'link_inactive', $visitorHash, $request);

            return response()->view('redirect.error', [
                'title' => 'Tautan tidak aktif',
                'message' => 'Shortlink ini dinonaktifkan atau kedaluwarsa.',
            ], 410)->header('X-Robots-Tag', 'noindex, nofollow');
        }

        try {
            $destination = $validator->validate($link->destination_url);
        } catch (ValidationException) {
            $session->forceFill(['invalid_reason' => 'destination_unsafe'])->save();
            $this->recordInvalid($link, $session, 'destination_unsafe', $visitorHash, $request);

            return response()->view('redirect.error', [
                'title' => 'Tujuan diblokir',
                'message' => 'URL tujuan tidak lagi memenuhi kebijakan keamanan DinozLink.',
            ], 403)->header('X-Robots-Tag', 'noindex, nofollow');
        }

        $invalidReason = $this->invalidReason($request, $link, $session, $visitorHash, $settings);
        if ($invalidReason !== null) {
            $session->forceFill(['invalid_reason' => $invalidReason])->save();
            $this->recordInvalid($link, $session, $invalidReason, $visitorHash, $request);

            return redirect()->away($destination, 302)
                ->header('X-Robots-Tag', 'noindex, nofollow')
                ->header('Referrer-Policy', 'no-referrer');
        }

        DB::transaction(function () use ($link, $session, $visitorHash, $request, $earnings): void {
            $this->recordEvent($link, $session, 'valid_click', null, $visitorHash, $request);
            $billable = $this->recordEvent($link, $session, 'billable_event', null, $visitorHash, $request);
            $link->increment('valid_clicks_count');
            $link->increment('billable_events_count');
            $earnings->recordBillableEvent($link, $billable);
        });

        return redirect()->away($destination, 302)
            ->header('X-Robots-Tag', 'noindex, nofollow')
            ->header('Referrer-Policy', 'no-referrer');
    }

    private function invalidReason(
        Request $request,
        Shortlink $link,
        MonetizationSession $session,
        string $visitorHash,
        SettingsService $settings,
    ): ?string {
        if (! hash_equals($session->visitor_hash, $visitorHash)) {
            return 'visitor_mismatch';
        }

        $user = Auth::guard('web')->user();
        if ($user && $user->id === $link->user_id) {
            return 'self_click';
        }

        $ua = strtolower((string) $request->userAgent());
        foreach (['bot', 'crawler', 'spider', 'headless', 'curl/', 'wget/', 'python-requests'] as $needle) {
            if (str_contains($ua, $needle)) {
                return 'bot_user_agent';
            }
        }

        $windowHours = max(1, $settings->integer('duplicate_window_hours', 24));
        $duplicate = ShortlinkEvent::query()
            ->where('shortlink_id', $link->id)
            ->where('visitor_hash', $visitorHash)
            ->where('status', 'billable_event')
            ->where('created_at', '>=', now()->subHours($windowHours))
            ->exists();

        return $duplicate ? 'duplicate_visitor' : null;
    }

    private function recordInvalid(Shortlink $link, ?MonetizationSession $session, string $reason, string $visitorHash, Request $request): ShortlinkEvent
    {
        $event = $this->recordEvent($link, $session, 'invalid_click', $reason, $visitorHash, $request);
        $link->increment('invalid_clicks_count');

        return $event;
    }

    private function recordEvent(Shortlink $link, ?MonetizationSession $session, string $status, ?string $reason, string $visitorHash, Request $request): ShortlinkEvent
    {
        return ShortlinkEvent::query()->create([
            'shortlink_id' => $link->id,
            'user_id' => $link->user_id,
            'monetization_session_id' => $session?->id,
            'status' => $status,
            'reason' => $reason,
            'visitor_hash' => $visitorHash,
            'referrer_domain' => $this->referrerDomain($request),
            'device_type' => $this->deviceType($request),
            'browser' => $this->browser($request),
            'operating_system' => $this->operatingSystem($request),
            'country_code' => null,
        ]);
    }

    private function visitorHash(Request $request): string
    {
        $key = (string) config('dinozlink.visitor_hash_key');
        $material = implode('|', [
            (string) $request->ip(),
            (string) $request->userAgent(),
            now()->format('Y-m'),
        ]);

        return hash_hmac('sha256', $material, $key);
    }

    private function referrerDomain(Request $request): ?string
    {
        $referrer = $request->headers->get('referer');
        if (! $referrer) {
            return null;
        }
        $host = parse_url($referrer, PHP_URL_HOST);

        return is_string($host) ? strtolower($host) : null;
    }

    private function deviceType(Request $request): string
    {
        $ua = strtolower((string) $request->userAgent());
        if (str_contains($ua, 'tablet') || str_contains($ua, 'ipad')) {
            return 'tablet';
        }
        if (str_contains($ua, 'mobile') || str_contains($ua, 'android') || str_contains($ua, 'iphone')) {
            return 'mobile';
        }

        return 'desktop';
    }

    private function browser(Request $request): string
    {
        $ua = (string) $request->userAgent();

        return match (true) {
            str_contains($ua, 'Edg/') => 'Edge',
            str_contains($ua, 'OPR/') || str_contains($ua, 'Opera') => 'Opera',
            str_contains($ua, 'Firefox/') => 'Firefox',
            str_contains($ua, 'Chrome/') => 'Chrome',
            str_contains($ua, 'Safari/') => 'Safari',
            default => 'Lainnya',
        };
    }

    private function operatingSystem(Request $request): string
    {
        $ua = (string) $request->userAgent();

        return match (true) {
            str_contains($ua, 'Android') => 'Android',
            str_contains($ua, 'iPhone') || str_contains($ua, 'iPad') => 'iOS',
            str_contains($ua, 'Windows') => 'Windows',
            str_contains($ua, 'Mac OS') => 'macOS',
            str_contains($ua, 'Linux') => 'Linux',
            default => 'Lainnya',
        };
    }
}
