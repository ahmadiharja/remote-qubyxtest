<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\Products\ProductAuthorization;
use Closure;
use Illuminate\Http\Request;

final class AuthorizeProductWorkspace
{
    public function handle(Request $request, Closure $next, string $capability = 'workspace:view')
    {
        $user = User::find($request->session()->get('id'));
        abort_unless($user, 401);
        abort_unless(app(ProductAuthorization::class)->decide($user, (string) $request->route('product'), $capability)->allowed, 403);

        return $next($request);
    }
}
