<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Services\Operations\ScopeAccess;
use App\Services\Products\ChromaClientConnection;
use App\Services\Products\ChromaPilotSchedule;
use App\Services\Products\ChromaSyncPilot;
use App\Services\Products\ChromaTasks;
use App\Services\Products\ProductAuthorization;
use Illuminate\Http\Request;

final class ChromaTasksController extends Controller
{
    public function index(
        Request $request,
        ChromaTasks $tasks,
        ChromaPilotSchedule $pilotSchedule,
        ProductAuthorization $authorization,
        string $product,
        int $workstation,
    ) {
        abort_unless($product === 'perfectchroma', 404);
        $scope = ScopeAccess::fromRequest($request);
        $scope->authorizeRead();
        $user = $scope->user();
        $pilot = $this->pilot($user, $workstation);
        $data = $pilot
            ? $pilotSchedule->snapshot($pilot, $user, $workstation)
            : $tasks->snapshot($user, $workstation);

        return $this->response($data, $workstation,
            $scope->canWrite() && !ChromaClientConnection::isPreviewStation($workstation)
                && $authorization->decide($user, 'perfectchroma', 'remote:manage')->allowed);
    }

    public function store(Request $request, ChromaTasks $tasks, ChromaPilotSchedule $pilotSchedule, string $product, int $workstation)
    {
        abort_unless($product === 'perfectchroma', 404);
        $scope = ScopeAccess::fromRequest($request);
        $scope->authorizeWrite();
        abort_if(ChromaClientConnection::isPreviewStation($workstation), 403);
        $user = $scope->user();
        $pilot = $this->pilot($user, $workstation);
        $input = $request->except('_token');
        $data = $pilot
            ? $pilotSchedule->create($pilot, $user, $workstation, $input)
            : $tasks->create($user, $workstation, $input);

        return $this->response($data, $workstation, true);
    }

    public function update(Request $request, ChromaTasks $tasks, ChromaPilotSchedule $pilotSchedule, string $product, int $workstation, int $task)
    {
        abort_unless($product === 'perfectchroma', 404);
        $scope = ScopeAccess::fromRequest($request);
        $scope->authorizeWrite();
        abort_if(ChromaClientConnection::isPreviewStation($workstation), 403);
        $user = $scope->user();
        $pilot = $this->pilot($user, $workstation);
        $input = $request->except('_token');
        $data = $pilot
            ? $pilotSchedule->change($pilot, $user, $workstation, $task, $input)
            : $tasks->change($user, $workstation, $task, $input);

        return $this->response($data, $workstation, true);
    }

    private function pilot(User $user, int $workstation): ?ChromaSyncPilot
    {
        if (!ChromaSyncPilot::isPilotAccount($user)) {
            return null;
        }

        $pilot = ChromaSyncPilot::forWebRequest($user, $workstation);
        abort_unless($pilot?->scheduleDisplayId(), 403);

        return $pilot;
    }

    public static function links(array $data,int $workstation,bool $manage): array
    {
        $url=route('product.chroma.tasks.index',['product'=>'perfectchroma','workstation'=>$workstation]);
        return $data+['canManage'=>$manage,'endpoint'=>$url];
    }

    private function response(array $data,int $workstation,bool $manage)
    {
        return response()->json(['ok'=>true,'taskWorkspace'=>self::links($data,$workstation,$manage)])->header('Cache-Control','private, no-store');
    }
}
