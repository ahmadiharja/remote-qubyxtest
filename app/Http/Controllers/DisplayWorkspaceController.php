<?php

namespace App\Http\Controllers;

use App\Services\Operations\DisplayWorkspace;
use App\Services\Operations\ScopeAccess;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

final class DisplayWorkspaceController extends Controller
{
    public function show(Request $request, int $id, DisplayWorkspace $workspace): Response
    {
        $scope = ScopeAccess::fromRequest($request);
        $tab = $request->query('tab');
        $page = $workspace->forDisplay($scope, $id, is_string($tab) ? $tab : 'overview');

        return response()->view('displays.workspace', $page + [
            'scope' => $scope, 'user' => $scope->user(),
            'role' => $scope->isSuper() ? 'super' : ($page['canManage'] ? 'admin' : 'user'),
            'title' => $page['identity']['model'], 'activeMenu' => 'Displays',
            'hideOperationsHeading' => true,
        ])->header('Cache-Control', 'private, no-store');
    }
}
