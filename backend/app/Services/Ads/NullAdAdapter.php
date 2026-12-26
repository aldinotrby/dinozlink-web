<?php

namespace App\Services\Ads;

class NullAdAdapter implements AdAdapterInterface
{
    public function slot(string $placement): array
    {
        return [
            'mode' => 'null',
            'label' => 'Ruang iklan pengujian',
            'html' => null,
            'is_placeholder' => true,
        ];
    }
}
