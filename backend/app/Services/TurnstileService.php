<?php

namespace App\Services;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class TurnstileService
{
    public function enabled(): bool
    {
        return (bool) config('services.turnstile.enabled', true)
            && filled(config('services.turnstile.secret_key'));
    }

    public function siteKey(): ?string
    {
        $siteKey = config('services.turnstile.site_key');

        return filled($siteKey) ? (string) $siteKey : null;
    }

    public function validate(Request $request, string $action): void
    {
        if (! $this->enabled()) {
            return;
        }

        $token = $request->input('turnstile_token');
        if (! is_string($token) || trim($token) === '') {
            throw ValidationException::withMessages([
                'turnstile_token' => 'Selesaikan verifikasi keamanan terlebih dahulu.',
            ]);
        }

        try {
            $response = Http::asForm()
                ->timeout(5)
                ->acceptJson()
                ->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                    'secret' => config('services.turnstile.secret_key'),
                    'response' => $token,
                    'remoteip' => $request->ip(),
                ]);
        } catch (ConnectionException $exception) {
            Log::warning('Turnstile verification connection failed.', [
                'action' => $action,
                'error' => $exception->getMessage(),
            ]);
            throw ValidationException::withMessages([
                'turnstile_token' => 'Verifikasi keamanan sedang tidak tersedia. Coba lagi.',
            ]);
        }

        $payload = $response->json();
        $valid = $response->successful()
            && is_array($payload)
            && ($payload['success'] ?? false) === true;

        // If the widget was rendered with an action, Cloudflare echoes it.
        // Reject a token minted for a different form when action is present.
        if ($valid && isset($payload['action']) && $payload['action'] !== $action) {
            $valid = false;
        }

        if (! $valid) {
            throw ValidationException::withMessages([
                'turnstile_token' => 'Verifikasi keamanan gagal. Muat ulang dan coba lagi.',
            ]);
        }
    }
}
