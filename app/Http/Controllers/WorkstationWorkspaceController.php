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

        $canPreviewScreens = app()->environment('staging') && $page['canManage']
            && $page['tab'] === 'overview' && $page['displays']->isNotEmpty();

        return response()->view('workstations.workspace', $page + [
            'scope' => $scope, 'user' => $scope->user(),
            'role' => $scope->isSuper() ? 'super' : ($page['canManage'] ? 'admin' : 'user'),
            'title' => $page['station']->name, 'activeMenu' => 'Workstations',
            'hideOperationsHeading' => true,
            // Visual preview only. Never add simulated devices to the scoped inventory or task targets.
            'canPreviewScreens' => $canPreviewScreens,
            'previewScreens' => $canPreviewScreens && $request->query('preview') === 'displays',
        ])->header('Cache-Control', 'private, no-store');
    }
}
