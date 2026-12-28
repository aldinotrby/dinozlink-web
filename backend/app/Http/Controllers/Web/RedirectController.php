<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\MonetizationSession;
use App\Models\Shortlink;
use App\Models\ShortlinkEvent;
use App\Services\AdSlotService;
use App\Services\EarningService;
use App\Services\SettingsService;
use App\Services\UrlSafetyValidator;
use App\Support\DefaultArticles;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * Alur publik DinozLink:
 *
 *   GET  /{code}          -> artikel tahap 1 (sesi monetisasi dibuat)
 *   POST /{code}/lanjut   -> artikel tahap berikut, atau halaman final
 *   POST /{code}/tujuan   -> validasi akhir + redirect 302 ke tujuan
 *   POST /{code}/continue -> alias lama dari /lanjut (kompatibilitas)
 *
 * Tidak ada URL GET tahap/final yang bisa ditebak untuk melompat: semua
 * transisi adalah POST bertoken, token dirotasi setiap tahap berhasil
 * sehingga token tahap lama tidak dapat dipakai ulang, dan waktu tunggu
 * minimum ditegakkan server lewat min_wait_until di setiap tahap.
 * Syarat scroll adalah gate UX di browser (scroll_completed dari JS);
 * yang mengikat secara server adalah token berurutan + min-time.
 */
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

        $plainToken = Str::random(64);
        $session = MonetizationSession::query()->create([
            'shortlink_id' => $link->id,
            'token_hash' => hash('sha256', $plainToken),
            'nonce' => Str::random(48),
            'visitor_hash' => $visitorHash,
            'status' => 'pending',
            'current_stage' => 1,
            'total_stages' => $this->totalStages($settings),
            'stage_started_at' => now(),
            'issued_at' => now(),
            'min_wait_until' => now()->addSeconds($this->articleSeconds($settings, 1)),
            'expires_at' => now()->addMinutes(30),
        ]);

        return $this->renderArticle($link, $session, $plainToken, $settings, $adSlots);
    }

    /**
     * Maju satu tahap artikel, atau masuk halaman final bila tahap yang
     * diselesaikan adalah tahap artikel terakhir.
     */
    public function advance(
        Request $request,
        string $code,
        SettingsService $settings,
        AdSlotService $adSlots,
    ): View|RedirectResponse|Response {
        $data = $request->validate([
            'token' => ['required', 'string', 'max:200'],
            'stage' => ['nullable', 'integer', 'min:1', 'max:10'],
            'scroll_completed' => ['nullable'],
        ]);

        $link = Shortlink::query()->with('user')->where('code', $code)->first();
        if (! $link) {
            abort(404);
        }

        [$session, $errorResponse] = $this->resolveSession($request, $link, $data['token']);
        if ($errorResponse !== null) {
            return $errorResponse;
        }

        $currentStage = max(1, (int) $session->current_stage);
        $totalStages = max(1, (int) $session->total_stages);

        if ($currentStage > $totalStages) {
            return $this->renderFinal($link, $session, $data['token'], $settings, $adSlots,
                'Anda sudah berada di langkah terakhir. Gunakan tombol di halaman ini untuk menuju tautan tujuan.', 422);
        }

        // Form artikel selalu mengirim stage. Alias lama /continue boleh
        // tanpa stage (klien lama hanya mengirim token); token berotasi
        // tetap menegakkan urutan tahapnya.
        $stageRequired = $request->route()?->getName() === 'shortlink.advance';
        if (($stageRequired && ! isset($data['stage']))
            || (isset($data['stage']) && (int) $data['stage'] !== $currentStage)) {
            return $this->renderArticle($link, $session, $data['token'], $settings, $adSlots,
                'Langkah tidak berurutan. Selesaikan langkah yang sedang ditampilkan terlebih dahulu.', 422);
        }

        if (now()->lt($session->min_wait_until)) {
            $remaining = max(1, (int) ceil(now()->diffInSeconds($session->min_wait_until, false)));

            return $this->renderArticle($link, $session, $data['token'], $settings, $adSlots,
                "Tunggu {$remaining} detik lagi sebelum melanjutkan.", 422);
        }

        if ($this->scrollRequired($settings) && (string) ($data['scroll_completed'] ?? '0') !== '1') {
            return $this->renderArticle($link, $session, $data['token'], $settings, $adSlots,
                'Scroll ke bawah sampai hampir akhir artikel untuk melanjutkan.', 422);
        }

        $nextStage = $currentStage + 1;
        $isFinal = $nextStage > $totalStages;
        $waitSeconds = $isFinal
            ? $this->finalCountdownSeconds($settings)
            : $this->articleSeconds($settings, $nextStage);

        $plainToken = $this->rotateToken($session, $nextStage, $waitSeconds);
        if ($plainToken === null) {
            $this->recordInvalid($link, $session, 'token_reused', $this->visitorHash($request), $request);

            return $this->errorPage('Sesi sudah digunakan',
                'Token langkah ini hanya dapat dipakai satu kali. Buka kembali shortlink dari awal.', 410);
        }
        $session->refresh();

        return $isFinal
            ? $this->renderFinal($link, $session, $plainToken, $settings, $adSlots)
            : $this->renderArticle($link, $session, $plainToken, $settings, $adSlots);
    }

    /**
     * Langkah terakhir: hanya diterima dari halaman final
     * (current_stage == total_stages + 1) setelah countdown final lewat.
     */
    public function destination(
        Request $request,
        string $code,
        SettingsService $settings,
        EarningService $earnings,
        UrlSafetyValidator $validator,
        AdSlotService $adSlots,
    ): RedirectResponse|View|Response {
        $data = $request->validate([
            'token' => ['required', 'string', 'max:200'],
        ]);

        $link = Shortlink::query()->with('user')->where('code', $code)->first();
        if (! $link) {
            abort(404);
        }

        $visitorHash = $this->visitorHash($request);
        [$session, $errorResponse] = $this->resolveSession($request, $link, $data['token']);
        if ($errorResponse !== null) {
            return $errorResponse;
        }

        $currentStage = max(1, (int) $session->current_stage);
        $totalStages = max(1, (int) $session->total_stages);

        if ($currentStage <= $totalStages) {
            return $this->renderArticle($link, $session, $data['token'], $settings, $adSlots,
                'Selesaikan semua langkah artikel terlebih dahulu sebelum menuju tautan tujuan.', 422);
        }

        if (now()->lt($session->min_wait_until)) {
            $remaining = max(1, (int) ceil(now()->diffInSeconds($session->min_wait_until, false)));

            return $this->renderFinal($link, $session, $data['token'], $settings, $adSlots,
                "Tunggu {$remaining} detik lagi sebelum menuju tautan tujuan.", 422, showDestination: true);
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

            return $this->errorPage('Tautan tidak aktif',
                'Shortlink ini dinonaktifkan atau kedaluwarsa.', 410);
        }

        try {
            $destination = $validator->validate($link->destination_url);
        } catch (ValidationException) {
            $session->forceFill(['invalid_reason' => 'destination_unsafe'])->save();
            $this->recordInvalid($link, $session, 'destination_unsafe', $visitorHash, $request);

            return $this->errorPage('Tujuan diblokir',
                'URL tujuan tidak lagi memenuhi kebijakan keamanan DinozLink.', 403);
        }

        $invalidReason = $this->invalidReason($request, $link, $session, $visitorHash, $settings);
        if ($invalidReason !== null) {
            $session->forceFill(['invalid_reason' => $invalidReason])->save();
            $this->recordInvalid($link, $session, $invalidReason, $visitorHash, $request);

            return redirect()->away($destination, 302)
                ->header('X-Robots-Tag', 'noindex, nofollow')
                ->header('Referrer-Policy', 'no-referrer');
        }

        // Lolos anti-fraud hanya menjadi kandidat rekonsiliasi: belum
        // valid/billable dan belum ada kredit wallet sampai laporan
        // pendapatan provider tanggal ini direkonsiliasi.
        DB::transaction(function () use ($link, $session, $visitorHash, $request, $earnings): void {
            $candidate = $this->recordEvent($link, $session, 'candidate_click', null, $visitorHash, $request);
            $link->increment('candidate_clicks_count');
            $earnings->recordCandidateClick($link, $candidate);
        });

        return redirect()->away($destination, 302)
            ->header('X-Robots-Tag', 'noindex, nofollow')
            ->header('Referrer-Policy', 'no-referrer');
    }

    /**
     * Cari sesi dari token plain dan tegakkan status pending + belum
     * kedaluwarsa. Token yang tidak ditemukan (termasuk token tahap lama
     * setelah rotasi) dicatat sebagai invalid_click token_invalid.
     *
     * @return array{0: ?MonetizationSession, 1: ?Response}
     */
    private function resolveSession(Request $request, Shortlink $link, string $plainToken): array
    {
        $visitorHash = $this->visitorHash($request);
        $session = MonetizationSession::query()
            ->where('shortlink_id', $link->id)
            ->where('token_hash', hash('sha256', $plainToken))
            ->first();

        if (! $session) {
            $this->recordInvalid($link, null, 'token_invalid', $visitorHash, $request);

            return [null, $this->errorPage('Token tidak valid',
                'Sesi halaman perantara tidak dikenali. Buka kembali shortlink dari awal.', 422)];
        }

        if ($session->status !== 'pending') {
            $this->recordInvalid($link, $session, 'token_reused', $visitorHash, $request);

            return [null, $this->errorPage('Sesi sudah digunakan',
                'Token halaman perantara hanya dapat dipakai satu kali.', 410)];
        }

        if ($session->expires_at->isPast()) {
            $session->forceFill(['status' => 'expired', 'invalid_reason' => 'token_expired'])->save();
            $this->recordInvalid($link, $session, 'token_expired', $visitorHash, $request);

            return [null, $this->errorPage('Sesi kedaluwarsa',
                'Buka kembali shortlink untuk membuat sesi baru.', 410)];
        }

        return [$session, null];
    }

    /**
     * Rotasi token secara atomik: hanya berhasil bila token lama masih
     * yang tersimpan dan sesi masih pending. Mengembalikan token plain
     * baru, atau null bila token lama sudah tidak berlaku.
     */
    private function rotateToken(MonetizationSession $session, int $nextStage, int $waitSeconds): ?string
    {
        $plainToken = Str::random(64);
        $updated = MonetizationSession::query()
            ->whereKey($session->id)
            ->where('status', 'pending')
            ->where('token_hash', $session->token_hash)
            ->update([
                'token_hash' => hash('sha256', $plainToken),
                'nonce' => Str::random(48),
                'current_stage' => $nextStage,
                'stage_started_at' => now(),
                'min_wait_until' => now()->addSeconds($waitSeconds),
                'updated_at' => now(),
            ]);

        return $updated === 1 ? $plainToken : null;
    }

    private function renderArticle(
        Shortlink $link,
        MonetizationSession $session,
        string $plainToken,
        SettingsService $settings,
        AdSlotService $adSlots,
        ?string $error = null,
        int $status = 200,
    ): Response {
        $stage = max(1, min((int) $session->current_stage, max(1, (int) $session->total_stages)));
        $totalStages = max(1, (int) $session->total_stages);
        $article = $this->articleForStage($stage);
        $blocks = $this->parseBody($article['body']);

        return response()->view('redirect.article', [
            'link' => $link,
            'article' => $article,
            'blocks' => $blocks,
            'middleAfterIndex' => $this->middleAfterIndex($blocks),
            'stage' => $stage,
            'totalStages' => $totalStages,
            'stepNumber' => $stage,
            'totalSteps' => $totalStages + 1,
            'token' => $plainToken,
            'minWaitTimestamp' => $session->min_wait_until->timestamp,
            'remainingSeconds' => max(0, (int) ceil(now()->diffInSeconds($session->min_wait_until, false))),
            'stageSeconds' => $this->articleSeconds($settings, $stage),
            'scrollRequired' => $this->scrollRequired($settings),
            'adSlots' => $adSlots->activeSlots('article_'.$stage),
            'error' => $error,
            'frontendUrl' => rtrim((string) config('dinozlink.frontend_url'), '/'),
        ], $status)->header('X-Robots-Tag', 'noindex, nofollow')
            ->header('Referrer-Policy', 'no-referrer');
    }

    private function renderFinal(
        Shortlink $link,
        MonetizationSession $session,
        string $plainToken,
        SettingsService $settings,
        AdSlotService $adSlots,
        ?string $error = null,
        int $status = 200,
        bool $showDestination = false,
    ): Response {
        $totalStages = max(1, (int) $session->total_stages);

        return response()->view('redirect.final', [
            'link' => $link,
            'totalStages' => $totalStages,
            'stepNumber' => $totalStages + 1,
            'totalSteps' => $totalStages + 1,
            'token' => $plainToken,
            'minWaitTimestamp' => $session->min_wait_until->timestamp,
            'remainingSeconds' => max(0, (int) ceil(now()->diffInSeconds($session->min_wait_until, false))),
            'finalSeconds' => $this->finalCountdownSeconds($settings),
            'adSlots' => $adSlots->activeSlots('final'),
            'error' => $error,
            'showDestination' => $showDestination,
            'frontendUrl' => rtrim((string) config('dinozlink.frontend_url'), '/'),
        ], $status)->header('X-Robots-Tag', 'noindex, nofollow')
            ->header('Referrer-Policy', 'no-referrer');
    }

    private function errorPage(string $title, string $message, int $status): Response
    {
        return response()->view('redirect.error', [
            'title' => $title,
            'message' => $message,
        ], $status)->header('X-Robots-Tag', 'noindex, nofollow');
    }

    /**
     * Artikel terbit untuk tahap ini. Bila admin belum menerbitkan artikel
     * tahap tersebut, pakai artikel bawaan agar alur tidak pernah macet.
     *
     * @return array{title: string, excerpt: ?string, body: string, cover_url: ?string, author_name: ?string, published_at: mixed}
     */
    private function articleForStage(int $stage): array
    {
        if (Schema::hasTable('articles')) {
            $article = Article::query()
                ->where('stage', $stage)
                ->where('is_published', true)
                ->first();
            if ($article !== null) {
                return [
                    'title' => $article->title,
                    'excerpt' => $article->excerpt,
                    'body' => $article->body,
                    'cover_url' => $article->cover_url,
                    'author_name' => $article->author_name,
                    'published_at' => $article->published_at ?? $article->updated_at,
                ];
            }
        }

        foreach (DefaultArticles::all() as $fallback) {
            if ((int) $fallback['stage'] === $stage) {
                return [
                    'title' => $fallback['title'],
                    'excerpt' => $fallback['excerpt'],
                    'body' => $fallback['body'],
                    'cover_url' => null,
                    'author_name' => $fallback['author_name'],
                    'published_at' => null,
                ];
            }
        }

        return [
            'title' => 'Artikel DinozLink',
            'excerpt' => null,
            'body' => "Terima kasih sudah berkunjung melalui DinozLink.\n\nScroll ke bawah lalu tekan tombol Lanjutkan untuk meneruskan perjalanan Anda menuju tautan tujuan.",
            'cover_url' => null,
            'author_name' => 'Redaksi DinozLink',
            'published_at' => null,
        ];
    }

    /**
     * Parse body artikel dengan aman: baris "## " menjadi heading,
     * paragraf dipisah baris kosong. Teks di-escape di Blade, jadi HTML
     * dari admin tidak pernah dirender sebagai markup.
     *
     * @return array<int, array{type: string, text: string}>
     */
    private function parseBody(string $body): array
    {
        $blocks = [];
        $paragraph = [];
        $flush = function () use (&$blocks, &$paragraph): void {
            if ($paragraph !== []) {
                $blocks[] = ['type' => 'p', 'text' => implode(' ', $paragraph)];
                $paragraph = [];
            }
        };

        foreach (preg_split('/\R/', $body) ?: [] as $line) {
            $line = trim($line);
            if ($line === '') {
                $flush();
            } elseif (str_starts_with($line, '## ')) {
                $flush();
                $blocks[] = ['type' => 'h2', 'text' => trim(substr($line, 3))];
            } else {
                $paragraph[] = $line;
            }
        }
        $flush();

        return $blocks;
    }

    /**
     * Indeks blok setelah mana slot iklan posisi middle disisipkan:
     * setelah separuh paragraf isi artikel.
     *
     * @param  array<int, array{type: string, text: string}>  $blocks
     */
    private function middleAfterIndex(array $blocks): int
    {
        $paragraphIndexes = [];
        foreach ($blocks as $index => $block) {
            if ($block['type'] === 'p') {
                $paragraphIndexes[] = $index;
            }
        }

        if ($paragraphIndexes === []) {
            return intdiv(count($blocks), 2) - 1;
        }

        return $paragraphIndexes[(int) ceil(count($paragraphIndexes) / 2) - 1];
    }

    private function totalStages(SettingsService $settings): int
    {
        return max(1, min(3, $settings->integer('article_stages_count', 3)));
    }

    /**
     * Timer minimum per tahap artikel: tahap 1/2/3 punya setting
     * sendiri (bawaan 25/15/15 detik) dan ditegakkan server lewat
     * min_wait_until, bukan hanya hitung mundur di browser.
     */
    private function articleSeconds(SettingsService $settings, int $stage): int
    {
        $defaults = [1 => 25, 2 => 15, 3 => 15];
        $stage = max(1, min(3, $stage));

        return max(0, min(300, $settings->integer("article_{$stage}_seconds", $defaults[$stage])));
    }

    private function finalCountdownSeconds(SettingsService $settings): int
    {
        return max(0, min(300, $settings->integer('final_countdown_seconds', 5)));
    }

    private function scrollRequired(SettingsService $settings): bool
    {
        return $settings->get('scroll_required', '1') === '1';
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
            ->whereIn('status', ['candidate_click', 'valid_click', 'billable_event'])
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
