<?php

namespace App\Services;

use App\Models\AdSlot;

/**
 * Preset penempatan iklan DinozLink mengikuti rekomendasi pemilik
 * 2 Januari 2027: Monetag + Adsterra pada 3 artikel dan final,
 * ditambah tepat 1 Popunder ringan di landing. HilltopAds tidak
 * dipakai di preset ini, tetapi tetap tersedia sebagai pilihan
 * platform manual dan rekonsiliasi/payout. Semua slot dibuat
 * nonaktif dengan kode placeholder; admin menempel script asli
 * lalu mengaktifkan.
 */
class AdPresetService
{
    /**
     * Matriks preset. Urutan tampil mengikuti sort_order.
     *
     * @return array<int, array{placement:string,name:string,platform:string,ad_type:string,position:string,sort_order:int,notes:string}>
     */
    public static function definitions(): array
    {
        $panduan = 'Ambil script di dashboard penyedia setelah domain produksi terverifikasi, '
            .'tempel menggantikan placeholder ini, lalu aktifkan. Ungkapkan model 3 artikel + final dan '
            .'bagi hasil member ke jaringan sebelum script dipasang dan simpan persetujuannya. '
            .'Matikan kategori judi, dewasa, crypto, pinjaman, mVAS, dan APK. Atur frequency cap '
            .'seringan mungkin, jangan memasang popunder kedua dari jaringan lain sebelum hasil uji '
            .'popunder yang ada terukur, label publik "Konten tambahan" harus tetap terlihat, dan '
            .'jaga jarak aman dari tombol Lanjut/tujuan agar iklan tidak menyerupai tombol navigasi.';

        $slot = fn (string $placement, string $label, string $platform, string $type, string $typeLabel, string $position, int $order, string $langkah): array => [
            'placement' => $placement,
            'name' => "Preset · {$label} · {$platform} {$typeLabel}",
            'platform' => $platform,
            'ad_type' => $type,
            'position' => $position,
            'sort_order' => $order,
            'notes' => $langkah.' '.$panduan,
        ];

        return [
            // Artikel 1: satu-satunya popunder di alur shortlink.
            $slot('article_1', 'Artikel 1', 'Monetag', 'popunder', 'Popunder', 'top', 10,
                'Monetag: Websites → pilih domain → buat zona Popunder, salin script zonanya. '
                .'Ini satu-satunya popunder di alur artikel; gunakan frequency cap paling ringan '
                .'dan jangan menambah popunder jaringan lain sebelum hasil uji terukur.'),
            $slot('article_1', 'Artikel 1', 'Adsterra', 'social_bar', 'Social Bar', 'bottom', 20,
                'Adsterra: Websites → pilih domain → Add ad unit Social Bar, salin kodenya.'),
            $slot('article_1', 'Artikel 1', 'Adsterra', 'native', 'Native Banner', 'middle', 30,
                'Adsterra: Websites → pilih domain → Add ad unit Native Banner, salin kodenya.'),

            // Artikel 2
            $slot('article_2', 'Artikel 2', 'Monetag', 'vignette', 'Vignette', 'top', 10,
                'Monetag: Websites → pilih domain → buat zona Vignette, salin script zonanya.'),
            $slot('article_2', 'Artikel 2', 'Monetag', 'in_page_push', 'In-Page Push', 'bottom', 20,
                'Monetag: Websites → pilih domain → buat zona In-Page Push, salin script zonanya.'),
            $slot('article_2', 'Artikel 2', 'Adsterra', 'native', 'Native Banner', 'middle', 30,
                'Adsterra: Websites → pilih domain → Add ad unit Native Banner, salin kodenya.'),

            // Artikel 3
            $slot('article_3', 'Artikel 3', 'Monetag', 'in_page_push', 'In-Page Push', 'bottom', 10,
                'Monetag: Websites → pilih domain → buat zona In-Page Push, salin script zonanya.'),
            $slot('article_3', 'Artikel 3', 'Adsterra', 'social_bar', 'Social Bar', 'top', 20,
                'Adsterra: Websites → pilih domain → Add ad unit Social Bar, salin kodenya.'),
            $slot('article_3', 'Artikel 3', 'Adsterra', 'native', 'Native Banner', 'middle', 30,
                'Adsterra: Websites → pilih domain → Add ad unit Native Banner, salin kodenya.'),

            // Final: Direct Link/Smartlink hanya sebagai slot sponsor
            // terpisah di bawah tombol tujuan, tidak pernah menyamar
            // sebagai tombol Lanjutkan/tujuan.
            $slot('final', 'Final', 'Adsterra', 'direct_link', 'Direct Link/Smartlink', 'bottom', 10,
                'Adsterra: Websites → pilih domain → buat Direct Link/Smartlink, lalu tempel '
                .'kode/tautannya hanya pada slot sponsor terpisah ini. Slot final dirender di bawah '
                .'tombol tujuan dengan label publik "Konten tambahan" dan jarak aman; jangan '
                .'menyamarkannya sebagai tombol Lanjutkan atau tombol link tujuan.'),

            // Landing: tepat satu Popunder skala ringan untuk
            // pengunjung halaman utama; pendapatannya tambahan pemilik
            // dan tidak masuk pool validasi klik secara bawaan.
            $slot('landing', 'Landing', 'Monetag', 'popunder', 'Popunder', 'bottom', 10,
                'Monetag: Websites → pilih domain → buat zona Popunder khusus landing, salin script zonanya. '
                .'WAJIB skala ringan: frequency cap paling ringan, disarankan maksimal 1 kali per '
                .'pengunjung per 24 jam, dan jangan sampai mengganggu navigasi atau login. '
                .'Pendapatan landing tetap di luar pool validasi klik secara bawaan.'),
        ];
    }

    /**
     * Buat slot preset yang belum ada. Idempotent: slot dengan
     * placement+platform+ad_type yang sama dianggap sudah ada dan
     * dilewati. Slot preset yang masih placeholder disegarkan
     * nama/posisi/urutan/catatannya mengikuti definisi terbaru;
     * slot berisi script asli tidak pernah ditimpa.
     *
     * @return array{created: array<int, AdSlot>, skipped: array<int, array>}
     */
    public function createMissing(int $adminId): array
    {
        $created = [];
        $skipped = [];

        foreach (self::definitions() as $definition) {
            $existing = AdSlot::query()
                ->where('placement', $definition['placement'])
                ->where('platform', $definition['platform'])
                ->where('ad_type', $definition['ad_type'])
                ->first();
            if ($existing !== null) {
                if ($existing->isPlaceholder() && str_starts_with($existing->name, 'Preset ·')) {
                    $existing->update([
                        'name' => $definition['name'],
                        'position' => $definition['position'],
                        'sort_order' => $definition['sort_order'],
                        'notes' => $definition['notes'],
                        'is_active' => false,
                        'updated_by' => $adminId,
                    ]);
                }
                $skipped[] = $definition;
                continue;
            }
            $created[] = AdSlot::query()->create([
                ...$definition,
                'render_mode' => 'page_script',
                'code' => AdSlot::PLACEHOLDER_CODE,
                'is_active' => false,
                'created_by' => $adminId,
                'updated_by' => $adminId,
            ]);
        }

        return ['created' => $created, 'skipped' => $skipped];
    }

    /**
     * Status matriks preset untuk UI: tiap baris preset beserta
     * status slotnya (belum dibuat / menunggu script / terisi / aktif).
     *
     * @return array<int, array>
     */
    public static function status(): array
    {
        $slots = AdSlot::query()->get();

        return array_map(function (array $definition) use ($slots): array {
            $slot = $slots->first(fn (AdSlot $item): bool => $item->placement === $definition['placement']
                && $item->platform === $definition['platform']
                && $item->ad_type === $definition['ad_type']);

            return [
                ...$definition,
                'status' => match (true) {
                    $slot === null => 'missing',
                    $slot->isPlaceholder() => 'awaiting_script',
                    (bool) $slot->is_active => 'active',
                    default => 'filled',
                },
                'slot_id' => $slot?->public_id,
            ];
        }, self::definitions());
    }
}
