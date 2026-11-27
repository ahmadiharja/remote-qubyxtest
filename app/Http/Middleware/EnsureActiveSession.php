<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Support\ClientSurface;
use App\Support\SessionActivity;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnsureActiveSession
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->is('m', 'm/*')) {
            ClientSurface::remember($request, ClientSurface::MOBILE);
        }
        $id = $request->session()->get('id');
        if (!$id) {
            return $next($request);
        }

        $user = User::find($id);
        $fingerprint = (string) $request->session()->get('auth_fingerprint', '');
        if (!$user || !$user->enabled || !$user->status || SessionActivity::isExpired($request)
            || !hash_equals(SessionActivity::fingerprint($user), $fingerprint)) {
            $loginUrl = ClientSurface::loginUrl($request);
            SessionActivity::clearAuthenticatedState($request);

            if ($request->is('login', 'm/login', 'logout', 'signup', 'verify-user/*', 'password/reset*')) {
                return $next($request);
            }

            return $request->expectsJson()
                ? response()->json(['message' => 'Your session has ended. Please sign in again.'], 401)
                : redirect($loginUrl)->with('idle_logout_notice', 'Please sign in again.');
        }

        Auth::setUser($user);
        $request->session()->put('role', $user->role);

        return $next($request);
    }
}
