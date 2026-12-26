<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdminTwoFactorWhenRequired
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user()?->fresh();

        if (
            config('dinozlink.security.require_admin_two_factor')
            && $user?->isAdmin()
            && ! $user->hasConfirmedTwoFactor()
        ) {
            return response()->json([
                'success' => false,
                'message' => 'Aktifkan 2FA admin sebelum membuka panel admin.',
                'code' => 'admin_two_factor_required',
            ], 403);
        }

        return $next($request);
    }
}
