<?php

namespace App\Http\Controllers;

use App\Services\Operations\ScopeAccess;
use App\Services\Operations\WorkstationWorkspace;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

final class WorkstationWorkspaceController extends Controller
{
    public function show(Request $request, int $id, WorkstationWorkspace $workspace): Response
    {
        $scope = ScopeAccess::fromRequest($request);
        $tab = $request->query('tab');
        $page = $workspace->forWorkstation($scope, $id, is_string($tab) ? $tab : 'overview');

        return response()->view('workstations.workspace', $page + [
            'scope' => $scope, 'user' => $scope->user(),
            'role' => $scope->isSuper() ? 'super' : ($page['canManage'] ? 'admin' : 'user'),
            'title' => $page['station']->name, 'activeMenu' => 'Workstations',
            'hideOperationsHeading' => true,
        ])->header('Cache-Control', 'private, no-store');
    }
}
