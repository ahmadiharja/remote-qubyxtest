<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

final class SecurityHeaders
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('Referrer-Policy', 'strict-origin-when-cross-origin');
        if (($request->hasSession() && ($request->session()->has('id') || $request->session()->has('remote_admin_id')))
            || $request->is('login*', 'password/*', 'forgot-password', 'reset-password/*', 'register/*', 'installation/*', 'logout')) {
            $response->headers->set('Cache-Control', 'no-store, private');
            $response->headers->set('Pragma', 'no-cache');
        }
        if ($request->is('password/reset/*', 'verify-user/*')) {
            $response->headers->set('Referrer-Policy', 'no-referrer');
        }
        if ($request->isSecure()) {
            $response->headers->set('Strict-Transport-Security', 'max-age=31536000');
        }
        return $response;
    }
}
