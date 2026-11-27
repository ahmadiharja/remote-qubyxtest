<?php

namespace App\Support;

use Illuminate\Http\Request;

class SessionActivity
{
    public const LAST_ACTIVITY_KEY = 'last_activity_at';

    public static function fingerprint(\App\Models\User $user): string
    {
        return hash_hmac('sha256', implode('|', [
            $user->id, $user->getAuthPassword(), $user->role, $user->facility_id,
        ]), (string) config('app.key'));
    }

    public static function establish(Request $request, \App\Models\User $user): void
    {
        $request->session()->put('id', $user->id);
        $request->session()->put('role', $user->role);
        $request->session()->put('auth_fingerprint', self::fingerprint($user));
        self::touch($request);
    }

    public static function timeoutMinutes(): int
    {
        return max(1, (int) config('session.idle_timeout', 30));
    }

    public static function heartbeatSeconds(): int
    {
        return max(15, (int) config('session.idle_heartbeat_seconds', 60));
    }

    public static function timeoutMilliseconds(): int
    {
        return self::timeoutMinutes() * 60 * 1000;
    }

    public static function isExpired(Request $request): bool
    {
        $lastActivity = (int) $request->session()->get(self::LAST_ACTIVITY_KEY, 0);
        if ($lastActivity <= 0) {
            return false;
        }

        return (time() - $lastActivity) >= (self::timeoutMinutes() * 60);
    }

    public static function touch(Request $request): void
    {
        $request->session()->put(self::LAST_ACTIVITY_KEY, time());
    }

    public static function clearAuthenticatedState(Request $request): void
    {
        $surface = ClientSurface::current($request);
        \Illuminate\Support\Facades\Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        ClientSurface::remember($request, $surface);
    }
}
