<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\AdSlotService;
use App\Services\SettingsService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Response;

class PublicPageController extends Controller
{
    public function home(SettingsService $settings, AdSlotService $adSlots): View
    {
        return view('public.home', [
            'frontendUrl' => rtrim((string) config('dinozlink.frontend_url'), '/'),
            'cpmSample' => $settings->decimal('publisher_cpm_idr'),
            'minimumWithdrawal' => $settings->decimal('minimum_withdrawal_idr'),
            'adSlots' => $adSlots->activeSlots('landing'),
        ]);
    }

    /**
     * Pratinjau slot iklan aktif satu placement untuk admin. Tanpa auth
     * karena yang ditampilkan hanya iklan publik yang memang tampil ke
     * pengunjung; halaman diberi noindex agar tidak terindeks mesin pencari.
     */
    public function previewAds(string $placement, AdSlotService $adSlots): Response
    {
        $labels = [
            'landing' => 'Landing page',
            'article_1' => 'Artikel tahap 1',
            'article_2' => 'Artikel tahap 2',
            'article_3' => 'Artikel tahap 3',
            'final' => 'Halaman final',
        ];

        return response()->view('redirect.preview-ads', [
            'placement' => $placement,
            'placementLabel' => $labels[$placement] ?? $placement,
            'adSlots' => $adSlots->activeSlots($placement),
            'frontendUrl' => rtrim((string) config('dinozlink.frontend_url'), '/'),
        ])->header('X-Robots-Tag', 'noindex, nofollow');
    }

    public function legal(string $page): View
    {
        $pages = [
            'terms' => [
                'title' => 'Syarat Layanan',
                'body' => [
                    'DinozLink adalah layanan pemendek URL dengan halaman perantara monetisasi. Pengguna bertanggung jawab atas URL tujuan dan cara tautan dibagikan.',
                    'Dilarang memakai DinozLink untuk phishing, malware, perjudian ilegal, pelanggaran hak cipta, spam, penipuan, atau konten yang melanggar hukum Indonesia.',
                    'DinozLink dapat menonaktifkan tautan atau menangguhkan akun yang melanggar kebijakan, membahayakan pengguna, atau menghasilkan trafik tidak valid.',
                    'Tarif member adalah CPM Rp35.000 per 1.000 klik terverifikasi (Rp35 per klik) dan berlaku sama untuk trafik dari negara mana pun. Earning hanya masuk saldo pending setelah klik lolos tahap validasi; klik kandidat yang tidak lolos validasi tidak menghasilkan earning.',
                ],
            ],
            'privacy' => [
                'title' => 'Kebijakan Privasi',
                'body' => [
                    'Kami menyimpan data akun, shortlink, statistik kunjungan, earning, wallet, dan withdrawal untuk menjalankan layanan.',
                    'Alamat IP pengunjung shortlink tidak disimpan mentah secara permanen pada tabel event; sistem menyimpan hash HMAC dari IP, subnet, cookie perangkat acak, dan sinyal perangkat browser untuk deduplikasi satu klik terhitung per link per 24 jam dan anti-fraud.',
                    'Nomor rekening atau e-wallet withdrawal disimpan terenkripsi dan hanya ditampilkan penuh kepada admin yang memproses payout manual.',
                    'Pengguna dapat meminta akses, koreksi, atau penghapusan data melalui kontak resmi, dengan pengecualian catatan keuangan yang wajib disimpan untuk audit.',
                ],
            ],
            'payment' => [
                'title' => 'Kebijakan Pembayaran',
                'body' => [
                    'Tarif member CPM Rp35.000 per 1.000 klik terverifikasi (Rp35 per klik) berlaku sama untuk trafik dari negara mana pun.',
                    'Klik kandidat menunggu tahap validasi, biasanya H+1. Bila lolos, member menerima Rp35 per klik terverifikasi ke saldo pending; saldo menjadi tersedia setelah dikonfirmasi admin.',
                    'Sebagian klik dapat tidak lolos validasi apabila terdeteksi aktivitas pengeklik yang curang atau tidak wajar, sehingga klik tersebut tidak masuk saldo.',
                    'Withdrawal MVP diproses manual ke bank atau e-wallet. Saat pengajuan dibuat, dana direservasi agar tidak dapat ditarik dua kali.',
                    'Withdrawal yang ditolak, gagal, atau dibatalkan saat pending akan dikembalikan ke saldo tersedia melalui ledger.',
                    'Minimum withdrawal adalah Rp50.000. Admin dapat mengubah minimum dan biaya; nilai yang berlaku akan ditampilkan sebelum pengajuan dibuat.',
                ],
            ],
            'anti-fraud' => [
                'title' => 'Kebijakan Anti-Fraud',
                'body' => [
                    'Klik sendiri, bot, klik berulang dari IP/perangkat yang sama dalam 24 jam (termasuk lewat VPN, ganti browser, atau hapus cookie), manipulasi token/countdown, click farming, dan trafik otomatis tidak dihitung sebagai klik terhitung.',
                    'Sistem dapat menandai kunjungan tidak valid dan menahan konfirmasi earning untuk peninjauan manusia.',
                    'Pengguna yang merasa terkena keputusan otomatis dapat menghubungi admin untuk meminta peninjauan.',
                ],
            ],
        ];

        abort_unless(isset($pages[$page]), 404);

        return view('public.legal', [
            'page' => $pages[$page],
            'frontendUrl' => rtrim((string) config('dinozlink.frontend_url'), '/'),
        ]);
    }

    public function reportAbuse(): View
    {
        return view('public.report-abuse', [
            'frontendUrl' => rtrim((string) config('dinozlink.frontend_url'), '/'),
        ]);
    }
}
