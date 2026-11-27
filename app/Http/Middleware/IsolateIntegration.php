<?php

namespace App\Http\Middleware;

use App\Support\IntegrationSafety;
use Closure;
use Illuminate\Http\Request;

final class IsolateIntegration
{
    public function handle(Request $request, Closure $next)
    {
        if (IntegrationSafety::enabled()) {
            IntegrationSafety::verifyDatabase();
            // Web access can be opened independently of desktop sync and mail.
            $id = (int) $request->session()->get('id', 0);
            // Revoked test sessions must still be able to reach the logout
            // controller, which invalidates the session and returns to sign-in.
            $isLogout = in_array($request->method(), ['GET', 'POST'], true) && $request->is('logout');
            abort_if($id > 0 && !IntegrationSafety::permitsWebUser($id) && !$isLogout, 403, 'This development copy is restricted to test accounts.');
            $testRegistration = \App\Services\EmailAuthentication::registrationEnabled()
                && $request->is('signup', 'register/perfectlum', 'register/perfectlum/*', 'register/perfectchroma', 'register/perfectchroma/*');
            abort_if(!$testRegistration && $request->is('signup', 'register', 'register/*', 'create-account', 'registration*', 'installation/update/apply', 'installation/update/rollback'), 403);
        }
        return $next($request);
    }
}
