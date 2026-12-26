<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureEmailVerifiedWhenRequired
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user()?->fresh();

        if (
            config('dinozlink.security.require_email_verification')
            && $user
            && ! $user->hasVerifiedEmail()
        ) {
            return response()->json([
                'success' => false,
                'message' => 'Verifikasi email diperlukan sebelum menggunakan fitur ini.',
                'code' => 'email_verification_required',
            ], 403);
        }

        return $next($request);
    }
}
