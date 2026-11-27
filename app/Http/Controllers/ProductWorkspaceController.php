<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Products\ChromaClientConnection;
use App\Services\Products\ProductAuthorization;
use App\Services\Products\ProductLoginRouter;
use Illuminate\Http\Request;

final class ProductWorkspaceController extends Controller
{
    public function choose(Request $request, ProductLoginRouter $router)
    {
        $user = User::findOrFail($request->session()->get('id'));
        if ($router->isUnmappedLegacy($user)
            && (!\App\Support\IntegrationSafety::openProductTesting() || !(int) $user->facility_id)) {
            return redirect(url('dashboard'));
        }

        $products = $router->authorizedProducts($user);
        if (!$products) {
            return redirect()->route('product.activation', $user->registration_product ?: 'perfectlum');
        }
        if (count($products) === 1) {
            return redirect()->route('product.workspace', $products[0]);
        }

        return response()->view('product.choose', ['products' => $products])->header('Cache-Control', 'no-store');
    }

    public function workspace(Request $request, ProductAuthorization $authorization, string $product)
    {
        if ($product === 'perfectchroma') {
            $user = User::findOrFail($request->session()->get('id'));
            $credentials = app(ChromaClientConnection::class)->credentials($user, $authorization);
            if ($request->query('client_connection') === '1') {
                return response()->json($credentials ?? ['message' => 'Desktop connection is not available for this account.'],
                    $credentials ? 200 : 403)->header('Cache-Control', 'private, no-store');
            }
            $workspaceData = app(\App\Services\Products\ChromaWorkspace::class)->data($user, $request);
            $workstationId = $workspaceData['workstation']['id'] ?? null;
            if ($workstationId) {
                $canManage = ($user->hasRole('admin') || $user->hasRole('super'))
                    && $authorization->decide($user, $product, 'remote:manage')->allowed;
                $isPilot = \App\Services\Products\ChromaSyncPilot::isPilotAccount($user);
                $pilot = $isPilot ? \App\Services\Products\ChromaSyncPilot::forWebRequest($user, (int) $workstationId) : null;
                $isConnectionPreview = ChromaClientConnection::isPreviewStation((int) $workstationId);
                $canManageTargets = $canManage && !$isConnectionPreview && (!$isPilot || $pilot?->allowsGammaTargets());
                $canManageTasks = $canManage && !$isConnectionPreview && (!$isPilot || $pilot?->scheduleDisplayId() !== null);
                $workspaceData['targetEditor'] = app(\App\Services\Products\ChromaTargets::class)->snapshot($user, (int) $workstationId) + [
                    'canManage' => $canManageTargets,
                    'pilotGammaOnly' => $isPilot,
                    'endpoint' => $canManageTargets ? route('product.chroma.targets.update', [
                        'product' => 'perfectchroma', 'workstation' => $workstationId,
                    ]) : null,
                ];
                $taskData = $pilot?->scheduleDisplayId() !== null
                    ? app(\App\Services\Products\ChromaPilotSchedule::class)->snapshot($pilot, $user, (int) $workstationId)
                    : app(\App\Services\Products\ChromaTasks::class)->snapshot($user, (int) $workstationId);
                $workspaceData['taskWorkspace'] = ChromaTasksController::links($taskData, (int) $workstationId, $canManageTasks);
            }
            return response()->view('product.chroma.workspace', [
                'workspaceData' => $workspaceData,
                'footerCredentials' => $credentials,
                'syncAvailable' => $credentials !== null || $authorization->decide($user, $product, 'remote:sync')->allowed,
                'connectionUrl' => $credentials ? route('product.workspace', ['product' => $product, 'client_connection' => 1]) : null,
            ])->header('Cache-Control', 'private, no-store');
        }

        return redirect(\App\Support\ClientSurface::dashboardUrl($request))
            ->header('Cache-Control', 'no-store');
    }

    public function activation(Request $request, ProductAuthorization $authorization, string $product = 'perfectlum')
    {
        $user = User::findOrFail($request->session()->get('id'));
        if ($authorization->decide($user, $product, 'workspace:view')->allowed) {
            return redirect()->route('product.workspace', $product);
        }

        return response()->view('product.activation', ['product' => $product])->header('Cache-Control', 'no-store');
    }
}
