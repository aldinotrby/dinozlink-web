<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\AbuseReport;
use App\Models\Shortlink;
use App\Services\Presenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class AbuseReportController extends Controller
{
    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'reported_url' => ['required', 'string', 'max:2048'],
            'category' => ['required', Rule::in(['phishing', 'malware', 'gambling', 'copyright', 'illegal', 'spam', 'other'])],
            'reporter_email' => ['nullable', 'email', 'max:255'],
            'description' => ['required', 'string', 'min:10', 'max:3000'],
        ]);

        $code = $this->extractCode($data['reported_url']);
        $shortlink = $code ? Shortlink::query()->where('code', $code)->first() : null;

        $report = AbuseReport::query()->create([
            'shortlink_id' => $shortlink?->id,
            'reported_code' => $code,
            'reported_url' => $data['reported_url'],
            'category' => $data['category'],
            'reporter_email' => $data['reporter_email'] ?? null,
            'description' => $data['description'],
            'status' => 'open',
        ]);

        return response()->json([
            'success' => true,
            'data' => Presenter::abuseReport($report),
            'message' => 'Laporan diterima. Terima kasih.',
        ], 201);
    }

    private function extractCode(string $url): ?string
    {
        $path = parse_url(trim($url), PHP_URL_PATH);
        if (! is_string($path)) {
            return trim($url) ?: null;
        }
        $segments = array_values(array_filter(explode('/', trim($path, '/'))));

        return $segments[0] ?? null;
    }
}
