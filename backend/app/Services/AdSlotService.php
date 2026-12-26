<?php

namespace App\Services;

use App\Services\Ads\ManualAdAdapter;
use App\Services\Ads\NullAdAdapter;

class AdSlotService
{
    public function __construct(private readonly SettingsService $settings) {}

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
