<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use App\Services\SettingsService;
use Illuminate\Contracts\View\View;

class PublicPageController extends Controller
{
    public function home(SettingsService $settings): View
    {
        return view('public.home', [
            'frontendUrl' => rtrim((string) config('dinozlink.frontend_url'), '/'),
            'cpmSample' => $settings->decimal('publisher_cpm_idr'),
            'minimumWithdrawal' => $settings->decimal('minimum_withdrawal_idr'),
        ]);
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
                    'Tarif CPM contoh pada MVP bukan janji penghasilan. Tarif final hanya berlaku setelah jaringan iklan atau pengiklan langsung terhubung dan diumumkan secara resmi.',
                ],
            ],
            'privacy' => [
                'title' => 'Kebijakan Privasi',
                'body' => [
                    'Kami menyimpan data akun, shortlink, statistik kunjungan, earning, wallet, dan withdrawal untuk menjalankan layanan.',
                    'Alamat IP pengunjung shortlink tidak disimpan mentah secara permanen pada tabel event MVP; sistem menyimpan hash HMAC untuk deduplikasi dan anti-fraud dasar.',
                    'Nomor rekening atau e-wallet withdrawal disimpan terenkripsi dan hanya ditampilkan penuh kepada admin yang memproses payout manual.',
                    'Pengguna dapat meminta akses, koreksi, atau penghapusan data melalui kontak resmi, dengan pengecualian catatan keuangan yang wajib disimpan untuk audit.',
                ],
            ],
            'payment' => [
                'title' => 'Kebijakan Pembayaran',
                'body' => [
                    'Earning awal berstatus estimasi dan masuk saldo pending. Saldo menjadi tersedia setelah dikonfirmasi admin berdasarkan rekonsiliasi pendapatan iklan.',
                    'Withdrawal MVP diproses manual ke bank atau e-wallet. Saat pengajuan dibuat, dana direservasi agar tidak dapat ditarik dua kali.',
                    'Withdrawal yang ditolak, gagal, atau dibatalkan saat pending akan dikembalikan ke saldo tersedia melalui ledger.',
                    'Minimum withdrawal dan biaya dapat berubah dan akan ditampilkan sebelum pengajuan dibuat.',
                ],
            ],
            'anti-fraud' => [
                'title' => 'Kebijakan Anti-Fraud',
                'body' => [
                    'Klik sendiri, bot, klik berulang dalam jendela deduplikasi, manipulasi token/countdown, click farming, dan trafik otomatis tidak dihitung sebagai billable event.',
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
