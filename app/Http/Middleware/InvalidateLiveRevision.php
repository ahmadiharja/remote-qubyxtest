<?php

namespace App\Http\Middleware;

use App\Services\Operations\LiveRevision;
use App\Services\Operations\ScopeAccess;
use Closure;
use Illuminate\Http\Request;

final class InvalidateLiveRevision
{
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);
        if (!config('live_refresh.enabled') || in_array($request->method(), ['GET', 'HEAD', 'OPTIONS'], true)
            || $request->is('session/*', 'fetch-*', 'update-sidebar', 'locale', 'release-welcome/*', 'api/notifications/*')
            || $response->getStatusCode() >= 400 || $request->session()->has('errors')) return $response;
        if ($response instanceof \Illuminate\Http\JsonResponse) {
            $data = $response->getData(true);
            if (isset($data['success']) && !$data['success']) return $response;
        }
        try {
            $scope = ScopeAccess::fromRequest($request);
            $scope->authorizeRead();
            if (app(LiveRevision::class)->touch($scope->isSuper() ? null : (int) $scope->user()->facility_id)) {
                $response->headers->set('X-Remote-Changed', '1');
            }
        } catch (\Throwable) { /* Refresh is optional; preserve the original response. */ }
        return $response;
    }
}
