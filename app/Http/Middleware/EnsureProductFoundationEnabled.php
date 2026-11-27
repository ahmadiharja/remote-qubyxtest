<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

final class EnsureProductFoundationEnabled
{
    public function handle(Request $request, Closure $next)
    {
        abort_unless(config('multi_product.enabled'), 404);

        return app(\App\Services\Administration\ProductPresentation::class)->intercept($request) ?: $next($request);
    }
}
