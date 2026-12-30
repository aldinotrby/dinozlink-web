<?php

use App\Http\Middleware\EnsureActiveUser;
use App\Http\Middleware\EnsureAdminTwoFactorWhenRequired;
use App\Http\Middleware\EnsureEmailVerifiedWhenRequired;
use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\EnsureMember;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Hanya percaya header X-Forwarded-For dari proxy yang memang
        // kita pasang sendiri (TRUSTED_PROXIES di .env, pisah koma).
        // Kosong = header itu diabaikan, jadi IP tidak bisa dipalsukan
        // pengunjung dengan mengirim header sendiri.
        $trustedProxies = array_values(array_filter(array_map(
            'trim',
            explode(',', (string) env('TRUSTED_PROXIES', ''))
        )));
        if ($trustedProxies !== []) {
            $middleware->trustProxies(at: $trustedProxies);
        }
        // Cookie perangkat anti-fraud berisi nilai acak tanpa data
        // pribadi; dikecualikan dari enkripsi agar terbaca stabil.
        $middleware->encryptCookies(except: ['dinozlink_visitor']);
        $middleware->statefulApi();
        $middleware->alias([
            'admin' => EnsureAdmin::class,
            'member' => EnsureMember::class,
            'active.user' => EnsureActiveUser::class,
            'verified.when-required' => EnsureEmailVerifiedWhenRequired::class,
            'admin.two-factor' => EnsureAdminTwoFactorWhenRequired::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Database tidak terjangkau (mis. MySQL Laragon belum jalan) tidak
        // boleh membocorkan SQLSTATE/SQL/session id ke klien. Detail hanya
        // masuk log server; klien menerima pesan ramah + kode stabil.
        $exceptions->render(function (\PDOException|QueryException $e, Request $request) {
            $message = $e->getMessage();
            $isConnectionFailure = (bool) preg_match(
                '/SQLSTATE\[(HY000|08006|08001)\].*\[(2002|2003|2006|2013|2054)\]'
                .'|No connection could be made|Connection refused|could not connect'
                .'|Connection timed out|Lost connection|server has gone away'
                .'|php_network_getaddresses|Name or service not known|could not find driver/i',
                $message,
            );

            Log::error('Database error', [
                'connection_failure' => $isConnectionFailure,
                'exception' => $e::class,
                'message' => $message,
                'path' => $request->path(),
            ]);

            if (! $isConnectionFailure && config('app.debug')) {
                return null; // biarkan halaman debug lokal menampilkan detail
            }

            $friendly = $isConnectionFailure
                ? 'Server sedang tidak dapat terhubung ke database. Coba lagi beberapa saat.'
                : 'Terjadi kesalahan pada server. Coba lagi beberapa saat.';
            $status = $isConnectionFailure ? 503 : 500;
            $code = $isConnectionFailure ? 'database_unavailable' : 'server_error';

            if ($request->is('api/*') || $request->is('sanctum/*') || $request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $friendly,
                    'code' => $code,
                    'data' => null,
                ], $status);
            }

            return response(
                '<!doctype html><html lang="id"><head><meta charset="utf-8">'
                .'<meta name="viewport" content="width=device-width, initial-scale=1">'
                .'<title>DinozLink — Server sibuk</title></head>'
                .'<body style="font-family:system-ui,sans-serif;background:#f0f9fb;color:#0b2a3f;'
                .'display:grid;place-items:center;min-height:100vh;margin:0;padding:24px">'
                .'<main style="max-width:480px;text-align:center">'
                .'<h1 style="font-size:28px;margin:0 0 12px">DinozLink sedang tidak tersedia</h1>'
                .'<p style="line-height:1.7;color:#475569">'.e($friendly).'</p>'
                .'</main></body></html>',
                $status,
            )->header('Content-Type', 'text/html; charset=UTF-8');
        });
    })->create();
