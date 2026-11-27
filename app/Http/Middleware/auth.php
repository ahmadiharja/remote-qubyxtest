<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;
use DB;
use App\Support\ClientSurface;
use App\Support\SessionActivity;

class auth
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next)
    {
        if (
            !$request->is('api/*') &&
            !$request->ajax() &&
            !$request->expectsJson()
        ) {
            ClientSurface::remember($request, ClientSurface::DESKTOP);
        }
        $id=$request->session()->get('id');
        if($id=='' OR $id==NULL) {
            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => 0,
                    'message' => 'Authentication required.',
                    'redirect' => ClientSurface::loginUrl($request),
                ], 401);
            }

            if (in_array($request->method(), ['GET', 'HEAD'], true)) {
                $url = $request->fullUrl();
                $request->session()->put('next', $url);
                $request->session()->put('url.intended', $url);
            }

            return redirect(ClientSurface::loginUrl($request));
        }

        if (SessionActivity::isExpired($request)) {
            $loginUrl = ClientSurface::loginUrl($request);
            $modalTarget=\App\Support\ModalNavigation::intended($request->fullUrl());
            SessionActivity::clearAuthenticatedState($request);
            if($modalTarget && in_array($request->method(), ['GET','HEAD'], true) && !$request->ajax() && !$request->expectsJson()) {
                $request->session()->put('next',$modalTarget);
                $request->session()->put('url.intended',$modalTarget);
            }

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => 0,
                    'message' => 'Your session expired due to inactivity.',
                    'redirect' => $loginUrl . (str_contains($loginUrl, '?') ? '&' : '?') . 'reason=inactive',
                ], 401);
            }

            $request->session()->flash('idle_logout_notice', 'Your session expired due to inactivity. Please sign in again.');
            return redirect($loginUrl);
        }
        
        $setting=\App\Models\Setting::pluck('value', 'title')->toArray();
        
        $user=\App\Models\User::find($id);
        if (!$user) {
            SessionActivity::clearAuthenticatedState($request);

            if ($request->expectsJson() || $request->ajax()) {
                return response()->json([
                    'success' => 0,
                    'message' => 'Authentication required.',
                    'redirect' => ClientSurface::loginUrl($request),
                ], 401);
            }

            return redirect(ClientSurface::loginUrl($request));
        }

        // Names and persisted facility membership are the authority, not numeric role IDs.
        $scope = \App\Services\Operations\ScopeAccess::fromRequest($request);
        $scope->authorizeRead();
        if (config('multi_product.enabled') && !$request->routeIs('product.*')) {
            $router = app(\App\Services\Products\ProductLoginRouter::class);
            if (!$router->isUnmappedLegacy($user)) {
                abort_unless(app(\App\Services\Products\ProductAuthorization::class)
                    ->decide($user, 'perfectlum', 'workspace:view')->allowed, 403);
            }
            // Existing routes are the PerfectLum workspace. Product pages use their URL as context.
            $request->session()->put('platform', 'perfectlum');
        }
        $role = $scope->isSuper() ? 'super' : ($scope->canWrite() ? 'admin' : 'user');

        $path=$request->path();
        if($role!='super' AND ($path=='site-settings' OR $path=='build-version')) {
            abort(403);
        }
        if($role=='user' AND $path=='alert-settings') {
            abort(403);
        }
        
        $request->session()->put('role',$role);
        // Background reads must not prolong an unattended browser session.
        // User interaction sends a separate CSRF-protected heartbeat.
        if (!$request->isMethod('GET') || (!$request->is('api/*') && !$request->ajax() && !$request->expectsJson())) {
            SessionActivity::touch($request);
        }
        view()->share(['id'=>$id, 'user'=>$user, 'role'=>$role, 'settings'=>$setting]);
        
        $response = $next($request);
        if ($request->attributes->get('perfectlum_sync_footer_rendered')) {
            $response->headers->set('Cache-Control', 'private, no-store');
        }

        return $response;
    }
}
