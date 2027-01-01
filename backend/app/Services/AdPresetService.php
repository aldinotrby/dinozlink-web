<?php

namespace App\Services;

use App\Models\AdSlot;

/**
 * Preset penempatan iklan DinozLink: 3 penyedia berbeda per artikel
 * dengan jenis iklan berbeda, TANPA popunder (keputusan popunder
 * belum diambil pemilik). Semua slot dibuat nonaktif dengan kode
 * placeholder; admin menempel script asli lalu mengaktifkan.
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
            .'tempel menggantikan placeholder ini, lalu aktifkan. Atur frequency cap secukupnya, '
            .'label "Iklan" harus tetap terlihat, dan jaga jarak aman dari tombol Lanjut/tujuan '
            .'agar iklan tidak menyerupai tombol navigasi.';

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
            // Artikel 1: overlay + notifikasi + konten
            $slot('article_1', 'Artikel 1', 'Monetag', 'vignette', 'Vignette', 'top', 10,
                'Monetag: Websites → pilih domain → buat zona Vignette, salin script zonanya.'),
            $slot('article_1', 'Artikel 1', 'HilltopAds', 'in_page_push', 'In-Page Push', 'bottom', 20,
                'HilltopAds: Sites → pilih domain → buat zona In-Page Push, salin script zonanya.'),
            $slot('article_1', 'Artikel 1', 'Adsterra', 'native', 'Native', 'middle', 30,
                'Adsterra: Websites → pilih domain → Add ad unit Native Banner, salin kodenya.'),

            // Artikel 2: rotasi penyedia agar frequency cap tidak cepat habis
            $slot('article_2', 'Artikel 2', 'Adsterra', 'social_bar', 'Social Bar', 'top', 10,
                'Adsterra: Websites → pilih domain → Add ad unit Social Bar, salin kodenya.'),
            $slot('article_2', 'Artikel 2', 'Monetag', 'in_page_push', 'In-Page Push', 'bottom', 20,
                'Monetag: Websites → pilih domain → buat zona In-Page Push, salin script zonanya.'),
            $slot('article_2', 'Artikel 2', 'HilltopAds', 'banner', 'Banner', 'middle', 30,
                'HilltopAds: Sites → pilih domain → buat zona Banner, salin script zonanya.'),

            // Artikel 3
            $slot('article_3', 'Artikel 3', 'HilltopAds', 'in_page_push', 'In-Page Push', 'bottom', 10,
                'HilltopAds: Sites → pilih domain → buat zona In-Page Push, salin script zonanya.'),
            $slot('article_3', 'Artikel 3', 'Adsterra', 'interstitial', 'Interstitial', 'top', 20,
                'Adsterra: Websites → pilih domain → Add ad unit Interstitial, salin kodenya.'),
            $slot('article_3', 'Artikel 3', 'Monetag', 'native', 'Native', 'middle', 30,
                'Monetag: Websites → pilih domain → buat zona Native/Banner, salin script zonanya.'),

            // Final: satu slot ringan saja, jangan menutup tombol tujuan
            $slot('final', 'Final', 'Monetag', 'in_page_push', 'In-Page Push', 'bottom', 10,
                'Monetag: buat zona In-Page Push khusus halaman final. Hanya satu slot ringan di final '
                .'agar tombol link tujuan tidak tertutup iklan.'),

            // Landing: tepat satu slot ringan untuk pengunjung halaman
            // utama; pendapatannya tambahan pemilik dan tidak masuk
            // pool rekonsiliasi klik secara bawaan.
            $slot('landing', 'Landing', 'Adsterra', 'native', 'Native', 'middle', 10,
                'Adsterra: Websites → pilih domain → Add ad unit Native Banner untuk landing, salin kodenya. '
                .'Hanya satu iklan ringan di landing agar hero dan tombol utama tidak terganggu.'),
        ];
    }

    /**
     * Buat slot preset yang belum ada. Idempotent: slot dengan
     * placement+platform+ad_type yang sama dianggap sudah ada dan
     * dilewati tanpa ditimpa, apa pun nama/script-nya.
     *
     * @return array{created: array<int, AdSlot>, skipped: array<int, array>}
     */
    public function createMissing(int $adminId): array
    {
        $created = [];
        $skipped = [];

        foreach (self::definitions() as $definition) {
            $exists = AdSlot::query()
                ->where('placement', $definition['placement'])
                ->where('platform', $definition['platform'])
                ->where('ad_type', $definition['ad_type'])
                ->exists();
            if ($exists) {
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
