<?php

namespace App\Services;

use App\Models\AdSlot;
use App\Services\Ads\ManualAdAdapter;
use App\Services\Ads\NullAdAdapter;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

class AdSlotService
{
    public function __construct(private readonly SettingsService $settings) {}

    /**
     * Slot iklan AKTIF dari database untuk satu placement, terurut
     * sort_order lalu id. Menghormati saklar landing/final: bila
     * setting-nya '0', placement tersebut tidak menampilkan iklan.
     *
     * @return Collection<int, AdSlot>
     */
    public function activeSlots(string $placement): Collection
    {
        if ($placement === 'landing' && $this->settings->get('landing_ads_enabled', '1') === '0') {
            return collect();
        }
        if ($placement === 'final' && $this->settings->get('final_ads_enabled', '1') === '0') {
            return collect();
        }
        if (! Schema::hasTable('ad_slots')) {
            return collect();
        }

        // Slot placeholder preset tidak pernah tampil ke pengunjung,
        // sekalipun barisnya terlanjur aktif di database.
        return AdSlot::query()->activeForPlacement($placement)->get()
            ->reject(fn (AdSlot $slot): bool => $slot->isPlaceholder())
            ->values();
    }

    /**
     * Slot aktif dikelompokkan per position (top/middle/bottom/...).
     *
     * @return Collection<string, Collection<int, AdSlot>>
     */
    public function groupedByPosition(string $placement): Collection
    {
        return $this->activeSlots($placement)->groupBy('position');
    }

    /**
     * Jalur lama (adapter env/manual) dipertahankan agar halaman
     * interstitial existing tidak berubah perilaku.
     */
    public function slot(string $placement = 'interstitial'): array
    {
        $mode = $this->settings->get('ad_slot_mode', (string) config('dinozlink.ad_adapter', 'null'));
        $adapter = $mode === 'manual' ? new ManualAdAdapter : new NullAdAdapter;
        $slot = $adapter->slot($placement);
        $label = $this->settings->get('ad_slot_label');
        if ($label) {
            $slot['label'] = $label;
        }

        return $slot;
    }
}
