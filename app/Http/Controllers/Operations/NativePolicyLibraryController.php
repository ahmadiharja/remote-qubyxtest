<?php

namespace App\Http\Controllers\Operations;

use App\Http\Controllers\Controller;
use App\Models\OperationsPolicy;
use App\Models\OperationsPolicyRevision;
use App\Services\Operations\EventRecorder;
use App\Services\Operations\NativePolicyLibrary;
use App\Services\Operations\ScopeAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

final class NativePolicyLibraryController extends Controller
{
    private function context(Request $request, bool $write): array
    {
        $scope = ScopeAccess::fromRequest($request);
        $write ? $scope->authorizeWrite() : $scope->authorizeRead();
        $data = $request->validate(['workstation_id' => ['required', 'integer', 'min:1']]);
        $station = $scope->requireWorkstation($data['workstation_id']);
        abort_unless(strtolower(trim((string) $station->app)) === 'perfectlum', 422);
        $facility = $scope->requireFacility($station->workgroup->facility_id);
        return [$scope, $station, $facility];
    }

    public function index(Request $request)
    {
        [$scope, $station, $facility] = $this->context($request, false);
        return view('operations.policy-library', ['title' => 'Native policy template library', 'activeMenu' => 'Policies',
            'operationsHeaderIcon' => 'shield-check', 'station' => $station, 'facility' => $facility,
            'templates' => app(NativePolicyLibrary::class)->templates($station), 'canWrite' => $scope->canWrite()]);
    }

    public function store(Request $request)
    {
        [$scope, $station, $facility] = $this->context($request, true);
        $data = $request->validate(['templates' => ['required', 'array', 'min:1', 'max:200'],
            'templates.*' => ['required', 'string', 'size:64', 'distinct']]);
        $templates = app(NativePolicyLibrary::class)->templates($station);
        foreach ($data['templates'] as $key) abort_unless(isset($templates[$key]), 422, 'The client catalog changed. Reload the library.');
        $count = DB::transaction(function () use ($scope, $facility, $data, $templates) {
            DB::table('facilities')->where('id', $facility->id)->lockForUpdate()->first();
            $existing = OperationsPolicyRevision::query()->where('version', 1)->whereIn('policy_id', OperationsPolicy::query()
                ->where('facility_id', $facility->id)->where('native_mode', 1)->select('id'))->get()->pluck('definition')
                ->map(fn ($d) => $d['library_key'] ?? null)->filter()->all();
            $count = 0;
            foreach ($data['templates'] as $key) {
                if (in_array($key, $existing, true)) continue;
                $t = $templates[$key];
                $policy = OperationsPolicy::create(['facility_id' => $facility->id, 'kind' => $t['kind'], 'name' => mb_substr($t['name'], 0, 120),
                    'description' => 'Native client template. Review targets before assigning; no schedule or automatic assignment.',
                    'native_mode' => true, 'managed_default' => false, 'current_version' => 1, 'created_by' => $scope->user()->id]);
                OperationsPolicyRevision::create(['policy_id' => $policy->id, 'version' => 1, 'definition' => $t['definition'],
                    'created_by' => $scope->user()->id, 'created_at' => now()]);
                $count++;
            }
            app(EventRecorder::class)->record((int) $facility->id, (int) $scope->user()->id, 'web', 'policy.library_added',
                'facility', (int) $facility->id, 'Native templates added without assignments or default settings', ['affected_count' => $count]);
            return $count;
        }, 3);
        return redirect()->route('operations.policies', ['facility_id' => $facility->id])->with('status', $count.' native templates added. No device settings or schedules were changed.');
    }
}
