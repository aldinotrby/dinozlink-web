<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Fitur member (dashboard, shortlink, wallet, withdrawal) hanya untuk
 * akun role user. Admin adalah akun kontrol platform, bukan publisher.
 */
class EnsureMember
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user()?->fresh();
        if ($user && $user->isAdmin()) {
            abort(403, 'Akun admin hanya untuk kontrol platform dan tidak dapat memakai fitur member.');
        }

        return $next($request);
    }
}
