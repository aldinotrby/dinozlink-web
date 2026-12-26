<?php

namespace App\Services\Ads;

interface AdAdapterInterface
{
    /** @return array{mode:string,label:string,html:?string,is_placeholder:bool} */
    public function slot(string $placement): array;
}
