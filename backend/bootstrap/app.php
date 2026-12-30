<?php

use App\Http\Middleware\EnsureActiveUser;
use App\Http\Middleware\EnsureAdminTwoFactorWhenRequired;
use App\Http\Middleware\EnsureEmailVerifiedWhenRequired;
use App\Http\Middleware\EnsureAdmin;
use App\Http\Middleware\EnsureMember;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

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
    })->create();
