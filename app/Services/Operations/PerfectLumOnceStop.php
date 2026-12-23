<?php

namespace App\Services\Operations;

use App\Models\ScheduleType;
use App\Models\Task;
use App\Models\Workstation;
use App\Services\OnceExecutionGuard;
use App\Support\IntegrationSafety;
use App\Support\PerfectLumStagingControls;
use App\Support\ViewerClock;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/** Optional repair of a display-wide time copied onto an already proven Once execution. */
final class PerfectLumOnceStop
{
    private function __construct(private Workstation $station, private array $scope) {}

    private static function settings(): ?array
    {
        $pilot = config('perfectlum.execution_pilot');
        $path = storage_path('app/pl-execution-pilot.json');
        if ($pilot === null && is_readable($path)) $pilot = json_decode(file_get_contents($path), true);
        $scope = $pilot['compact_finish'] ?? null;
        if (!is_array($scope) || !is_array($pilot['workstations'] ?? null)
            || ($scope['version'] ?? null) !== '4.1.7.b2612210_dev') return null;
        foreach (['station','display','operator','first_task'] as $key) {
            if (!is_int($scope[$key] ?? null) || $scope[$key] <= 0) return null;
        }
        return in_array($scope['station'], $pilot['workstations'], true) ? $scope : null;
    }

    public static function forStation(Workstation $station): ?self
    {
        if ($station->app !== 'PerfectLum' || $station->deleted_at) return null;
        $scope = self::settings();
        if (!$scope || $scope['station'] !== (int) $station->id
            || !PerfectLumStagingControls::permits($station) || !IntegrationSafety::permitsUser($scope['operator'])
            || $station->preference('appversion') !== $scope['version']) return null;
        return new self($station, $scope);
    }

    public static function forRequest(Request $request): ?self
    {
        if (!$request->hasSession() || $request->session()->get('platform','perfectlum') !== 'perfectlum') return null;
        $scope = self::settings();
        if (!$scope || (int) $request->session()->get('id') !== $scope['operator']) return null;
        $station = Workstation::find($scope['station']);
        return $station ? self::forStation($station) : null;
    }

    public function covers(Task $task): bool
    {
        return (int) $task->display_id === $this->scope['display'] && (int) $task->user_id === $this->scope['operator']
            && (int) $task->id >= $this->scope['first_task'] && IntegrationSafety::permitsTask((int) $task->id)
            && $task->type === 'con' && (int) $task->schtype === ScheduleType::ONCE;
    }

    /** A display recheck may send a still-pending sibling alone before Finish.
     * Its unchanged reminder is not proof of execution while another row is due. */
    public function pendingMirror(Task $task, array $row): bool
    {
        if (!$this->covers($task) || !$task->sync || $task->deleted || $task->deleted_at
            || $task->lastrun || !$task->client_id || count($row) !== 5) return false;
        foreach (['serverTaskId','taskId','displayId','lastrun','nextrun'] as $key) {
            if ((!is_int($row[$key] ?? null) && !is_string($row[$key] ?? null))
                || !preg_match('/^(0|[1-9][0-9]{0,10})$/D',(string) $row[$key])) return false;
        }
        if ((int) $row['serverTaskId'] !== (int) $task->id
            || (int) ($row['taskId'] ?? 0) !== (int) $task->client_id
            || (int) ($row['nextrun'] ?? 0) !== (int) $task->nextrun
            || (int) $row['lastrun'] <= 0 || (int) $row['displayId'] <= 0
            || (int) $row['displayId'] !== (int) $task->display?->client_id
            || (int) $task->display->workstation_id !== (int) $this->station->id) return false;

        // A retired Once can inherit the screen clock days after its stop was
        // acknowledged. Only ignore the compact clock, never a report or edit.
        if ($task->disabled) {
            if (!$task->activation_known || (int) $task->nextrun !== 0
                || DB::table('native_history_task_links')->where('task_id',$task->id)->exists()) return false;
            $receipt = DB::table('native_task_deliveries')->where('task_id',$task->id)
                ->where('display_id',$task->display_id)->where('workstation_id',$this->station->id)
                ->where('deleted',0)->whereNotNull('last_sent_at')->whereNotNull('observed_at')
                ->whereNull('execution_observed_at')->where('last_observed_lastrun',0)->value('payload');
            $stop = json_decode($receipt ?? '',true);
            return ($stop['disabled'] ?? null) === true && ($stop['deleted'] ?? null) === 0
                && ($stop['lastrun'] ?? null) === 0 && ($stop['nextrun'] ?? null) === 0
                && ($stop['type'] ?? null) === 'con' && (int) ($stop['schtype'] ?? 0) === ScheduleType::ONCE
                && (int) ($stop['displayId'] ?? 0) === (int) $row['displayId']
                && ($stop['taskId'] ?? null) === (int) $task->client_id && !isset($stop['serverTaskId']);
        }
        if (!$task->nextrun) return false;

        return DB::table('tasks')->where('display_id',$task->display_id)->where('id','!=',$task->id)
            ->where('user_id',$this->scope['operator'])->where('id','>=',$this->scope['first_task'])
            ->where('type','con')->where('schtype',ScheduleType::ONCE)->where('disabled',0)
            ->where('deleted',0)->whereNull('deleted_at')->whereBetween('nextrun',[1,(int) $row['lastrun']])->exists();
    }

    /** Project the effective stop onto read-only API rows, keeping the original schedule definition. */
    public function markStopped(Collection $rows): void
    {
        $tasks = $rows->filter(fn ($row) => ($row->record_type ?? 'task') === 'task'
            && (int) ($row->display_id ?? 0) === $this->scope['display'] && !empty($row->lastrun)
            && empty($row->nextrun))->keyBy('id');
        foreach ($this->verified($tasks->keys()->all()) as $id => $task) {
            if ((int) $tasks[$id]->lastrun === (int) $task->lastrun) $tasks[$id]->disabled = 1;
        }
    }

    public function calendarFinishes(Collection $histories): array
    {
        $ids = $histories->where('display_id', $this->scope['display'])->where('type', 3)->pluck('id');
        if ($ids->isEmpty()) return [];
        $tasks = DB::table('native_history_task_links')->whereIntegerInRaw('history_id', $ids)
            ->where('display_id', $this->scope['display'])->whereNotNull('task_id')->pluck('task_id');
        $finishes = [];
        foreach ($this->verified($tasks->all()) as $task) $finishes[$task->report_id] = (int) $task->lastrun;
        return $finishes;
    }

    /** Only a unique native binding, confirmed delivery and its own scored report can authorize a stop. */
    private function verified(array $ids): array
    {
        if (!$ids) return [];
        $scope = $this->scope;
        $cutoff = PerfectLumStagingControls::cutoff($this->station);
        $reports = Task::query()->join('displays as d', 'd.id', '=', 'tasks.display_id')
            ->join('native_task_deliveries as r', 'r.task_id', '=', 'tasks.id')
            ->join('native_history_task_links as l', 'l.task_id', '=', 'tasks.id')
            ->join('histories as h', 'h.id', '=', 'l.history_id')
            ->whereIntegerInRaw('tasks.id', $ids)->where('tasks.id','>=',$scope['first_task'])
            ->where('tasks.user_id',$scope['operator'])->where('tasks.display_id',$scope['display'])
            ->where('tasks.type','con')->where('tasks.schtype',ScheduleType::ONCE)->where('tasks.client_id','>',0)
            ->where('tasks.sync',1)->where('tasks.nextrun',0)->where('tasks.lastrun','>',0)
            ->where('tasks.deleted',0)->whereNull('tasks.deleted_at')->where('tasks.activation_known',1)
            ->where('d.workstation_id',$scope['station'])->whereNull('d.deleted_at')->where('d.is_deleted',0)
            ->where('r.workstation_id',$scope['station'])->where('r.display_id',$scope['display'])->where('r.deleted',0)
            ->whereNotNull('r.last_sent_at')->whereNotNull('r.observed_at')->whereNotNull('r.execution_observed_at')
            ->whereColumn('r.last_observed_lastrun','tasks.lastrun')
            ->where('l.display_id',$scope['display'])->where('h.display_id',$scope['display'])
            ->where('h.type',3)->where('h.disabled',0)->whereNull('h.deleted_at')->whereIn('h.result',[2,3])
            ->when($cutoff, fn ($q) => $q->where('tasks.created_at','>=',$cutoff))
            ->whereNotExists(fn ($q) => $q->selectRaw('1')->from('tasks as other')
                ->join('displays as screen','other.display_id','=','screen.id')
                ->where('screen.workstation_id',$scope['station'])->whereColumn('other.client_id','tasks.client_id')
                ->whereColumn('other.id','!=','tasks.id')->where('other.deleted',0)->whereNull('other.deleted_at'))
            ->get(['tasks.*','d.client_id as screen','h.id as report_id','h.time','h.header','h.result','r.revision'])
            ->groupBy('id');
        $zone = $this->station->workgroup?->facility?->timezone ?: 'UTC';
        $result = [];
        foreach ($reports as $id => $links) {
            if (!IntegrationSafety::permitsTask($id) || $links->count() !== 1) continue;
            $task = $links->first();
            $at = ViewerClock::historyTimestamp($task, $zone);
            $delay = (int) $task->lastrun - $at;
            if (!$task->created_at || $at < CarbonImmutable::parse($task->created_at,'UTC')->timestamp
                || $delay < 0 || $delay > OnceExecutionGuard::finishWindow('con')
                || (int) $task->status !== ((int) $task->result === 3 ? 1 : 0)) continue;
            $result[$id] = $task;
        }
        return $result;
    }

    /** Capture evidence before batch normalization. Never use the new measurement to infer a result. */
    public function candidates(array $incoming): array
    {
        $byServer = $byClient = $rows = [];
        foreach ($incoming as $row) {
            $byServer[(int) ($row['serverTaskId'] ?? 0)][] = $row;
            $byClient[(int) ($row['taskId'] ?? 0)][] = $row;
        }
        foreach ($byServer as $id => $batch) {
            $row = $batch[0];
            if (count($batch) !== 1 || count($row) !== 5 || !in_array($row['nextrun'] ?? null,[0,'0'],true)) continue;
            foreach (['serverTaskId','taskId','displayId','lastrun'] as $field) {
                if ((!is_int($row[$field] ?? null) && !is_string($row[$field] ?? null))
                    || !preg_match('/^[1-9][0-9]{0,10}$/D',(string) $row[$field])) continue 2;
            }
            if (count($byClient[(int) $row['taskId']]) !== 1 || $row['lastrun'] > now()->timestamp + 300) continue;
            $rows[$id] = $row;
        }
        $stops = [];
        foreach ($this->verified(array_keys($rows)) as $id => $task) {
            $row = $rows[$id];
            if ((int) $row['taskId'] !== (int) $task->client_id || (int) $row['displayId'] !== (int) $task->screen
                || (int) $row['lastrun'] <= (int) $task->lastrun || (int) $task->lastrun < now()->timestamp - 86400
                || DB::table('operations_native_schedule_targets')->where('task_id',$id)->exists()
                || !app(NativeDisplayProgram::class)->permitsDispatch($id)) continue;
            $stops[$id] = [$task, (int) $row['lastrun']];
        }
        return $stops;
    }

    public function corrections(array $candidates, array $pending, NativeTaskDelivery $delivery): array
    {
        $result = [];
        foreach ($this->verified(array_keys($candidates)) as $id => $task) {
            [$before, $copiedAt] = $candidates[$id];
            foreach (['client_id','report_id','revision','lastrun','status'] as $key) {
                if ($before->$key !== $task->$key) continue 2;
            }
            $wire = $delivery->payload($task);
            if ($wire['disabled'] !== true || $wire['nextrun'] !== 0 || empty($wire['taskId'])) continue;
            foreach ($pending as $packet) {
                if ((int) ($packet['taskId'] ?? 0) === $wire['taskId'] || (int) ($packet['serverTaskId'] ?? 0) === $id) continue 2;
            }
            $key = 'pl-once-stop:'.implode(':',[$this->station->id,$task->display_id,$id,$task->client_id,
                $task->revision,$task->lastrun,$task->report_id,$task->status,$copiedAt]);
            try {
                if (!Cache::add($key,1,120)) continue;
            } catch (\Throwable $e) {
                report($e);
                continue;
            }
            $result[] = $wire;
        }
        return $result;
    }
}
