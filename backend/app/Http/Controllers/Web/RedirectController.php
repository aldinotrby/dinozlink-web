<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\ArticleCoverService;
use App\Models\Article;
use App\Models\MonetizationSession;
use App\Models\Shortlink;
use App\Models\ShortlinkEvent;
use App\Services\AdSlotService;
use App\Services\EarningService;
use App\Services\SettingsService;
use App\Services\UrlSafetyValidator;
use App\Services\VisitorIdentityService;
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
    public function __construct(private readonly VisitorIdentityService $identity) {}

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

        $identity = $this->identity->identity($request);
        $this->recordEvent($link, null, 'raw_visit', null, $identity, $request);
        $link->increment('raw_visits_count');

        $plainToken = Str::random(64);
        $session = MonetizationSession::query()->create([
            'shortlink_id' => $link->id,
            'token_hash' => hash('sha256', $plainToken),
            'nonce' => Str::random(48),
            'visitor_hash' => $identity['visitor_hash'],
            'ip_hash' => $identity['ip_hash'],
            'ip_prefix_hash' => $identity['ip_prefix_hash'],
            'device_hash' => $identity['device_hash'],
            'status' => 'pending',
            'current_stage' => 1,
            'total_stages' => $this->totalStages($settings),
            'stage_started_at' => now(),
            'issued_at' => now(),
            'min_wait_until' => now()->addSeconds($this->articleSeconds($settings, 1)),
            'expires_at' => now()->addMinutes(30),
        ]);

        $response = $this->renderArticle($link, $session, $plainToken, $settings, $adSlots);
        if ($cookie = $this->identity->deviceCookie($request)) {
            // Tanam cookie perangkat: kunjungan berikutnya dari browser
            // yang sama dikenali walau IP-nya berganti (VPN dsb.).
            $response->headers->setCookie($cookie);
            $session->forceFill([
                'device_hash' => $this->identity->hash('device|'.$cookie->getValue()),
            ])->save();
        }

        return $response;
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
            'device_fingerprint' => ['nullable', 'string', 'max:128'],
        ]);

        $link = Shortlink::query()->with('user')->where('code', $code)->first();
        if (! $link) {
            abort(404);
        }

        [$session, $errorResponse] = $this->resolveSession($request, $link, $data['token']);
        if ($errorResponse !== null) {
            return $errorResponse;
        }

        $this->rememberIdentity($request, $session, $data['device_fingerprint'] ?? null);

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
            $this->recordInvalid($link, $session, 'token_reused', $this->identity->identity($request), $request);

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
            'device_fingerprint' => ['nullable', 'string', 'max:128'],
        ]);

        $link = Shortlink::query()->with('user')->where('code', $code)->first();
        if (! $link) {
            abort(404);
        }

        [$session, $errorResponse] = $this->resolveSession($request, $link, $data['token']);
        if ($errorResponse !== null) {
            return $errorResponse;
        }

        $this->rememberIdentity($request, $session, $data['device_fingerprint'] ?? null);
        $identity = $this->sessionIdentity($request, $session, $data['device_fingerprint'] ?? null);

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
            $this->recordInvalid($link, $session, 'token_reused', $identity, $request);
            abort(410, 'Sesi sudah digunakan.');
        }
        $session->refresh();

        if ($link->status !== 'active' || $link->isExpired() || ! $link->user?->isActive()) {
            $session->forceFill(['invalid_reason' => 'link_inactive'])->save();
            $this->recordInvalid($link, $session, 'link_inactive', $identity, $request);

            return $this->errorPage('Tautan tidak aktif',
                'Shortlink ini dinonaktifkan atau kedaluwarsa.', 410);
        }

        try {
            $destination = $validator->validate($link->destination_url);
        } catch (ValidationException) {
            $session->forceFill(['invalid_reason' => 'destination_unsafe'])->save();
            $this->recordInvalid($link, $session, 'destination_unsafe', $identity, $request);

            return $this->errorPage('Tujuan diblokir',
                'URL tujuan tidak lagi memenuhi kebijakan keamanan DinozLink.', 403);
        }

        $invalidReason = $this->invalidReason($request, $link, $session, $identity, $settings);
        if ($invalidReason !== null) {
            $session->forceFill(['invalid_reason' => $invalidReason])->save();
            $this->recordInvalid($link, $session, $invalidReason, $identity, $request);

            return redirect()->away($destination, 302)
                ->header('X-Robots-Tag', 'noindex, nofollow')
                ->header('Referrer-Policy', 'no-referrer');
        }

        // Lolos anti-fraud hanya menjadi kandidat rekonsiliasi: belum
        // valid/billable dan belum ada kredit wallet sampai laporan
        // pendapatan provider tanggal ini direkonsiliasi.
        // Kunci baris link dan periksa duplikat sekali lagi di dalam
        // transaksi: dua sesi paralel dari pengunjung yang sama tidak
        // bisa sama-sama lolos pemeriksaan sebelum salah satunya
        // tercatat sebagai kandidat.
        $raceReason = DB::transaction(function () use ($link, $session, $identity, $request, $earnings, $settings): ?string {
            Shortlink::query()->whereKey($link->id)->lockForUpdate()->first();
            $duplicate = $this->duplicateReason($link, $identity, $settings);
            if ($duplicate !== null) {
                $session->forceFill(['invalid_reason' => $duplicate])->save();
                $this->recordInvalid($link, $session, $duplicate, $identity, $request);

                return $duplicate;
            }
            $candidate = $this->recordEvent($link, $session, 'candidate_click', null, $identity, $request);
            $link->increment('candidate_clicks_count');
            $earnings->recordCandidateClick($link, $candidate);

            return null;
        });
        if ($raceReason !== null) {
            return redirect()->away($destination, 302)
                ->header('X-Robots-Tag', 'noindex, nofollow')
                ->header('Referrer-Policy', 'no-referrer');
        }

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
        $identity = $this->identity->identity($request);
        $session = MonetizationSession::query()
            ->where('shortlink_id', $link->id)
            ->where('token_hash', hash('sha256', $plainToken))
            ->first();

        if (! $session) {
            $this->recordInvalid($link, null, 'token_invalid', $identity, $request);

            return [null, $this->errorPage('Token tidak valid',
                'Sesi halaman perantara tidak dikenali. Buka kembali shortlink dari awal.', 422)];
        }

        if ($session->status !== 'pending') {
            $this->recordInvalid($link, $session, 'token_reused', $identity, $request);

            return [null, $this->errorPage('Sesi sudah digunakan',
                'Token halaman perantara hanya dapat dipakai satu kali.', 410)];
        }

        if ($session->expires_at->isPast()) {
            $session->forceFill(['status' => 'expired', 'invalid_reason' => 'token_expired'])->save();
            $this->recordInvalid($link, $session, 'token_expired', $identity, $request);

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
                    'cover_url' => ArticleCoverService::displayUrl($article->cover_url),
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

    /**
     * Simpan sinyal identitas yang baru diketahui di tengah alur
     * (fingerprint dari JS, cookie perangkat) ke sesi, sekali saja.
     */
    private function rememberIdentity(Request $request, MonetizationSession $session, ?string $fingerprint): void
    {
        $identity = $this->identity->identity($request, $fingerprint);
        $updates = [];
        foreach (['device_hash', 'fingerprint_hash'] as $field) {
            if (! $session->{$field} && $identity[$field]) {
                $updates[$field] = $identity[$field];
            }
        }
        if ($updates !== []) {
            $session->forceFill($updates)->save();
        }
    }

    /**
     * Identitas final pengunjung: sinyal request saat ini digabung
     * sinyal yang tersimpan di sesi sejak awal alur, agar menghapus
     * cookie di tengah alur tidak menghilangkan jejak perangkatnya.
     *
     * @return array{visitor_hash: string, ip_hash: string, ip_prefix_hash: string, device_hash: ?string, fingerprint_hash: ?string}
     */
    private function sessionIdentity(Request $request, MonetizationSession $session, ?string $fingerprint): array
    {
        $identity = $this->identity->identity($request, $fingerprint);
        $identity['device_hash'] ??= $session->device_hash;
        $identity['fingerprint_hash'] ??= $session->fingerprint_hash;

        return $identity;
    }

    /**
     * @param  array{visitor_hash: string, ip_hash: string, ip_prefix_hash: string, device_hash: ?string, fingerprint_hash: ?string}  $identity
     */
    private function invalidReason(
        Request $request,
        Shortlink $link,
        MonetizationSession $session,
        array $identity,
        SettingsService $settings,
    ): ?string {
        // Sesi terikat pengunjung yang memulainya. IP boleh berganti di
        // tengah alur (jaringan seluler) asal cookie perangkatnya sama;
        // bila IP dan perangkat sama-sama beda, sesi dianggap dipindah
        // ke orang/alat lain.
        $sameDevice = $session->device_hash && $identity['device_hash']
            && hash_equals((string) $session->device_hash, (string) $identity['device_hash']);
        $sameIp = $session->ip_hash && hash_equals((string) $session->ip_hash, $identity['ip_hash']);
        if (! $sameIp && ! $sameDevice
            && ! hash_equals($session->visitor_hash, $identity['visitor_hash'])) {
            return 'visitor_mismatch';
        }

        // Self-click: pemilik sedang login, atau perangkat ini adalah
        // perangkat terakhir pemilik login (walau sudah logout).
        $user = Auth::guard('web')->user();
        if ($user && $user->id === $link->user_id) {
            return 'self_click';
        }
        if ($identity['device_hash'] && $link->user?->last_login_device_hash
            && hash_equals((string) $link->user->last_login_device_hash, (string) $identity['device_hash'])) {
            return 'self_click';
        }

        $ua = strtolower(trim((string) $request->userAgent()));
        if ($ua === '') {
            return 'bot_user_agent';
        }
        foreach (['bot', 'crawler', 'spider', 'headless', 'curl/', 'wget/', 'python', 'go-http', 'java/', 'libwww', 'scrapy', 'phantom', 'selenium', 'playwright', 'puppeteer'] as $needle) {
            if (str_contains($ua, $needle)) {
                return 'bot_user_agent';
            }
        }

        $duplicate = $this->duplicateReason($link, $identity, $settings);
        if ($duplicate !== null) {
            return $duplicate;
        }

        return $this->velocityReason($link, $identity);
    }

    /**
     * Aturan inti: 1 link hanya menghasilkan 1 klik terhitung per
     * pengunjung dalam jendela deduplikasi (bawaan 24 jam). Pengunjung
     * dikenali berlapis — cocok IP saja, cookie perangkat saja, atau
     * fingerprint saja sudah cukup dianggap orang yang sama, jadi
     * ganti browser, hapus cookie, atau pindah IP/VPN satu per satu
     * tidak membuka klik kedua.
     *
     * @param  array{visitor_hash: string, ip_hash: string, ip_prefix_hash: string, device_hash: ?string, fingerprint_hash: ?string}  $identity
     */
    private function duplicateReason(Shortlink $link, array $identity, SettingsService $settings): ?string
    {
        $windowHours = max(1, $settings->integer('duplicate_window_hours', 24));
        $base = ShortlinkEvent::query()
            ->where('shortlink_id', $link->id)
            ->whereIn('status', ['candidate_click', 'valid_click', 'billable_event'])
            ->where('created_at', '>=', now()->subHours($windowHours));

        if ((clone $base)->where('ip_hash', $identity['ip_hash'])->exists()) {
            return 'duplicate_ip';
        }
        if ($identity['device_hash']
            && (clone $base)->where('device_hash', $identity['device_hash'])->exists()) {
            return 'duplicate_device';
        }
        if ($identity['fingerprint_hash']
            && (clone $base)->where('fingerprint_hash', $identity['fingerprint_hash'])->exists()) {
            return 'duplicate_fingerprint';
        }
        // Event lama sebelum identitas berlapis hanya punya visitor_hash.
        if ((clone $base)->where('visitor_hash', $identity['visitor_hash'])->exists()) {
            return 'duplicate_visitor';
        }

        return null;
    }

    /**
     * Batas kecepatan: identitas yang sama menghasilkan terlalu banyak
     * klik kandidat dalam waktu singkat (pola click farming memakai
     * banyak link/IP bergantian) ditandai tidak valid.
     *
     * @param  array{visitor_hash: string, ip_hash: string, ip_prefix_hash: string, device_hash: ?string, fingerprint_hash: ?string}  $identity
     */
    private function velocityReason(Shortlink $link, array $identity): ?string
    {
        $matchIdentity = function ($query) use ($identity): void {
            $query->where('ip_hash', $identity['ip_hash']);
            if ($identity['device_hash']) {
                $query->orWhere('device_hash', $identity['device_hash']);
            }
            if ($identity['fingerprint_hash']) {
                $query->orWhere('fingerprint_hash', $identity['fingerprint_hash']);
            }
        };

        $perHour = max(1, (int) config('dinozlink.anticheat.max_candidates_per_hour', 60));
        $lastHour = ShortlinkEvent::query()
            ->whereIn('status', ['candidate_click', 'valid_click', 'billable_event'])
            ->where('created_at', '>=', now()->subHour())
            ->where($matchIdentity)
            ->count();
        if ($lastHour >= $perHour) {
            return 'velocity_limit';
        }

        $perPublisherDay = max(1, (int) config('dinozlink.anticheat.max_candidates_per_publisher_per_day', 30));
        $lastDayForPublisher = ShortlinkEvent::query()
            ->where('user_id', $link->user_id)
            ->whereIn('status', ['candidate_click', 'valid_click', 'billable_event'])
            ->where('created_at', '>=', now()->subDay())
            ->where($matchIdentity)
            ->count();

        return $lastDayForPublisher >= $perPublisherDay ? 'velocity_limit' : null;
    }

    /**
     * @param  array{visitor_hash: string, ip_hash: string, ip_prefix_hash: string, device_hash: ?string, fingerprint_hash: ?string}  $identity
     */
    private function recordInvalid(Shortlink $link, ?MonetizationSession $session, string $reason, array $identity, Request $request): ShortlinkEvent
    {
        $event = $this->recordEvent($link, $session, 'invalid_click', $reason, $identity, $request);
        $link->increment('invalid_clicks_count');

        return $event;
    }

    /**
     * @param  array{visitor_hash: string, ip_hash: string, ip_prefix_hash: string, device_hash: ?string, fingerprint_hash: ?string}  $identity
     */
    private function recordEvent(Shortlink $link, ?MonetizationSession $session, string $status, ?string $reason, array $identity, Request $request): ShortlinkEvent
    {
        return ShortlinkEvent::query()->create([
            'shortlink_id' => $link->id,
            'user_id' => $link->user_id,
            'monetization_session_id' => $session?->id,
            'status' => $status,
            'reason' => $reason,
            'visitor_hash' => $identity['visitor_hash'],
            'ip_hash' => $identity['ip_hash'],
            'ip_prefix_hash' => $identity['ip_prefix_hash'],
            'device_hash' => $identity['device_hash'] ?? $session?->device_hash,
            'fingerprint_hash' => $identity['fingerprint_hash'] ?? $session?->fingerprint_hash,
            'referrer_domain' => $this->referrerDomain($request),
            'device_type' => $this->deviceType($request),
            'browser' => $this->browser($request),
            'operating_system' => $this->operatingSystem($request),
            'country_code' => null,
        ]);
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
