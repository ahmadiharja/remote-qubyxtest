<?php

namespace App\Http\Controllers;

use App\Services\Operations\LiveRevision;
use App\Services\Operations\ScopeAccess;
use Illuminate\Http\Request;

final class LiveRefreshController extends Controller
{
    public function __invoke(Request $request, LiveRevision $revisions)
    {
        abort_unless(config('live_refresh.enabled'), 404);
        $snapshot = $revisions->snapshot(ScopeAccess::fromRequest($request));
        $etag = '"'.hash('sha256', json_encode($snapshot)).'"';
        $headers = ['Cache-Control' => 'private, no-store', 'ETag' => $etag, 'Vary' => 'Cookie'];
        if ($request->header('If-None-Match') === $etag) return response('', 304, $headers);
        return response()->json($snapshot, 200, $headers);
    }
}
