<?php

namespace App\Services\Ads;

class NullAdAdapter implements AdAdapterInterface
{
    public function slot(string $placement): array
    {
        return [
            'mode' => 'null',
            'label' => 'Konten tambahan',
            'html' => null,
            'is_placeholder' => true,
        ];
    }
}
