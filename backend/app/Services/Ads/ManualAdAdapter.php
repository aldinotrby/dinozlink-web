<?php

namespace App\Services\Ads;

class ManualAdAdapter implements AdAdapterInterface
{
    public function slot(string $placement): array
    {
        $html = config('dinozlink.manual_ad_slot_html');

        return [
            'mode' => 'manual',
            'label' => 'Iklan sponsor',
            'html' => is_string($html) && trim($html) !== '' ? $html : null,
            'is_placeholder' => ! (is_string($html) && trim($html) !== ''),
        ];
    }
}
