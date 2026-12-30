<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\HelpChannel;
use App\Services\Presenter;
use App\Services\SettingsService;
use Illuminate\Http\JsonResponse;

/**
 * Halaman Bantuan member: teks dari pengaturan admin + kanal aktif saja.
 * Endpoint ini berada di grup member, jadi akun admin ditolak seperti
 * fitur publisher lain.
 */
class HelpController extends Controller
{
    public function __invoke(SettingsService $settings): JsonResponse
    {
        return response()->json([
            'success' => true,
            'data' => [
                'content' => [
                    'help_title' => $settings->get('help_title', 'Butuh bantuan?'),
                    'help_intro' => $settings->get('help_intro', ''),
                    'help_service_hours' => $settings->get('help_service_hours', ''),
                ],
                'channels' => HelpChannel::query()->activeOrdered()->get()
                    ->map(fn (HelpChannel $channel) => Presenter::helpChannel($channel))
                    ->values(),
            ],
        ]);
    }
}
