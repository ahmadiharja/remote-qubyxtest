<?php

namespace App\Http\Controllers;

use App\Services\Operations\ScopeAccess;
use App\Services\Products\ChromaClientConnection;
use App\Services\Products\ChromaTargets;
use Illuminate\Http\Request;

final class ChromaTargetsController extends Controller
{
    public function update(Request $request, ChromaTargets $targets, string $product, int $workstation)
    {
        abort_unless($product === 'perfectchroma', 404);
        $scope = ScopeAccess::fromRequest($request);
        $scope->authorizeWrite();
        abort_if(ChromaClientConnection::isPreviewStation($workstation), 403);
        $user = $scope->user();
        $snapshot = $targets->update($user, $workstation, $request->except('_token'));

        return response()->json(['ok' => true, 'targetEditor' => $snapshot + [
            'canManage' => true,
            'endpoint' => route('product.chroma.targets.update', ['product' => 'perfectchroma', 'workstation' => $workstation]),
        ]])->header('Cache-Control', 'private, no-store');
    }
}
