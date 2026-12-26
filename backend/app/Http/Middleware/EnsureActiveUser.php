<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureActiveUser
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user()?->fresh();
        if ($user && ! $user->isActive()) {
            abort(403, 'Akun Anda sedang ditangguhkan.');
        }

        return $next($request);
    }
}
