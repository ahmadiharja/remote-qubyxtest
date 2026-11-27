<?php

namespace App\Services\Products;

use App\Models\Display;
use App\Models\History;
use App\Models\ScheduleType;
use App\Models\Task;
use App\Models\User;
use App\Models\Workstation;
use App\Services\Operations\NativeTaskDelivery;
use App\Support\IntegrationSafety;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class ChromaPilotSchedule
{
    public function __construct(private readonly ChromaTasks $tasks, private readonly NativeTaskDelivery $delivery)
    {
    }

    public function snapshot(ChromaSyncPilot $pilot, User $user, int $stationId): array
    {
        $display = $this->display($pilot, $stationId);
        abort_unless($display, 404);

        $data = $this->tasks->snapshot($user, $stationId);
        $ownedIds = $this->ownedTasks($display)->where('deleted', 0)->pluck('id');
        $data['items'] = array_values(array_filter($data['items'], fn ($task) => $ownedIds->contains($task['id'])));
        $data['pilotDisplayId'] = (int) $display->id;
        $data['types'] = array_intersect_key($data['types'], ['con' => true]);
        $data['schedules'] = array_intersect_key($data['schedules'], [ScheduleType::ONCE => true]);

        return $data;
    }

    public function create(ChromaSyncPilot $pilot, User $user, int $stationId, array $input): array
    {
        DB::transaction(function () use ($pilot, $user, $stationId, $input) {
            $display = $this->lockScope($pilot, $stationId);
            abort_if($this->ownedTasks($display)->exists(), 409, 'This pilot already has a test schedule.');
            $this->validateDisabledOnce($display, $input);
            $this->tasks->create($user, $stationId, $input);
            $task = $this->ownedTasks($display)->firstOrFail();
            abort_unless($this->isSafeTask($task) && IntegrationSafety::permitsTask((int) $task->id), 403);
        }, 3);

        return $this->snapshot($pilot, $user, $stationId);
    }

    public function change(ChromaSyncPilot $pilot, User $user, int $stationId, int $taskId, array $input): array
    {
        DB::transaction(function () use ($pilot, $user, $stationId, $taskId, $input) {
            $display = $this->lockScope($pilot, $stationId);
            $task = $this->ownedTasks($display)->whereKey($taskId)->where('deleted', 0)->lockForUpdate()->first();
            abort_unless($task && $this->isSafeTask($task) && IntegrationSafety::permitsTask($taskId), 404);
            $receipt = $this->receipt($task);
            $action = $input['action'] ?? null;
            abort_unless($receipt && $this->receiptMatchesScope($receipt, $task, $stationId)
                && (int) $task->client_id > 0 && $this->clientIdAvailable($task, $display, (int) $task->client_id)
                && (($receipt->observed_at && (int) $task->sync === 1)
                    || ($action === 'delete' && $this->canCancelUnconfirmedEdit($task, $display, $receipt))),
                409, 'Wait for the desktop to acknowledge this disabled schedule.');

            if ($action === 'edit') {
                $this->validateDisabledOnce($display, $input);
                if ($task->startdate === ($input['start_date'] ?? null)
                    && substr((string) $task->starttime, 0, 5) === ($input['start_time'] ?? null)) {
                    throw ValidationException::withMessages(['start_time' => 'Choose a different start for the test schedule.']);
                }
            } elseif ($action !== 'delete' || array_diff_key($input, ['action' => true, 'version' => true])) {
                throw ValidationException::withMessages(['action' => 'This pilot only allows editing or removing the disabled schedule.']);
            }

            $this->tasks->change($user, $stationId, $taskId, $input);
            abort_unless($this->isSafeTask($task->refresh()), 422);
        }, 3);

        return $this->snapshot($pilot, $user, $stationId);
    }

    /** Null rejects an unsupported batch. A successful empty response is an empty array. */
    public function exchange(ChromaSyncPilot $pilot, Workstation $workstation, array $incoming): ?array
    {
        return DB::transaction(function () use ($pilot, $workstation, $incoming) {
            $display = $this->display($pilot, (int) $workstation->id, lock: true);
            $rows = $incoming['tasks'] ?? [];
            if (array_diff_key($incoming, ['tasks' => true]) || !is_array($rows) || !array_is_list($rows) || count($rows) > 1) {
                return null;
            }
            if (!$display) {
                return $rows ? null : [];
            }
            $tasks = $this->ownedTasks($display)->limit(2)->lockForUpdate()->get();
            if ($tasks->count() !== 1) {
                return $rows || $tasks->isNotEmpty() ? null : [];
            }
            $task = $tasks->first();
            $echo = $rows[0] ?? null;
            if (!$this->isSafeTask($task) || !IntegrationSafety::permitsTask((int) $task->id)
                || ((int) $task->client_id > 0 && !$this->clientIdAvailable($task, $display, (int) $task->client_id))
                || ($rows && (!is_array($echo) || !$this->matchesIdentity($task, $display, $echo)
                    || !$this->isNonExecutingEcho($task, $display, $echo)))) {
                return null;
            }

            $stationId = (int) $workstation->id;
            $receipt = $this->receipt($task);
            if ($receipt && !$this->receiptMatchesScope($receipt, $task, $stationId)) {
                return null;
            }
            $cancelsEdit = $receipt && $task->deleted && $this->canCancelUnconfirmedEdit($task, $display, $receipt);
            if (!$receipt || ($receipt->observed_at && !(int) $task->sync) || $cancelsEdit) {
                if ((int) $task->sync === 1 || ($task->deleted && !$receipt)) {
                    return null;
                }
                if (!$task->deleted && $task->startdatetime->timestamp <= now()->timestamp + 60) {
                    return null;
                }
                $task->setRelation('display', $display);
                $payload = $this->delivery->payload($task);
                $this->sendRevision($task, $stationId, $payload, $receipt);
                return [$payload];
            }

            if ($receipt->observed_at || !$echo) {
                // An accepted revision never reopens. A lost response is not
                // permission to transmit another command automatically.
                return [];
            }

            if (!$receipt->last_sent_at || (bool) $receipt->deleted !== (bool) $task->deleted) {
                return null;
            }

            if (!$task->deleted && (int) $receipt->revision > 1 && $this->isCompactEditEcho($echo)) {
                // The bound client still reports a disabled schedule, but
                // this echo cannot confirm that it applied the new definition.
                return [];
            }

            if (!$this->matchesDefinition($task, $echo, (int) $receipt->revision)) {
                return null;
            }

            if (!(int) $task->client_id) {
                $task->client_id = (int) $echo['taskId'];
            }
            $task->sync = 1;
            $task->saveQuietly();
            DB::table('native_task_deliveries')->where('task_id', $task->id)->update([
                'observed_at' => now(), 'updated_at' => now(),
            ]);

            return [];
        });
    }

    private function lockScope(ChromaSyncPilot $pilot, int $stationId): Display
    {
        abort_unless((int) $pilot->workstation(true)?->id === $stationId, 404);
        $display = $this->display($pilot, $stationId, lock: true);
        abort_unless($display, 404);

        return $display;
    }

    private function display(ChromaSyncPilot $pilot, int $stationId, bool $lock = false): ?Display
    {
        $query = Display::query()->whereKey($pilot->scheduleDisplayId())
            ->where('workstation_id', $stationId)->where('is_deleted', 0)
            ->whereNull('deleted_at')->where('client_id', '>', 0);

        return ($lock ? $query->lockForUpdate() : $query)->first();
    }

    private function ownedTasks(Display $display): Builder
    {
        return Task::query()->where('display_id', $display->id)->whereNull('deleted_at')
            ->where('user_id', (int) config('chroma_sync_pilot.user_id'));
    }

    private function validateDisabledOnce(Display $display, array $input): void
    {
        $ids = $input['display_ids'] ?? null;
        if (!is_array($ids) || !array_is_list($ids) || count($ids) !== 1
            || !in_array($ids[0], [(int) $display->id, (string) $display->id], true)
            || ($input['type'] ?? null) !== 'con'
            || !in_array($input['schedule_type'] ?? null, [ScheduleType::ONCE, (string) ScheduleType::ONCE], true)
            || !in_array($input['enabled'] ?? null, [false, 0, '0'], true)) {
            throw ValidationException::withMessages(['task' => 'Only one disabled Once conformance schedule is available for the pilot display.']);
        }
    }

    private function isSafeTask(Task $task): bool
    {
        return $task->type === 'con' && (int) $task->schtype === ScheduleType::ONCE
            && (int) $task->disabled === 1 && (int) $task->activation_known === 1
            && (int) $task->lastrun === 0 && (int) $task->nextrun === 0;
    }

    private function receipt(Task $task): ?object
    {
        return DB::table('native_task_deliveries')->where('task_id', $task->id)->lockForUpdate()->first();
    }

    private function receiptMatchesScope(object $receipt, Task $task, int $stationId): bool
    {
        return (int) $receipt->workstation_id === $stationId
            && (int) $receipt->display_id === (int) $task->display_id;
    }

    private function canCancelUnconfirmedEdit(Task $task, Display $display, object $receipt): bool
    {
        // Revision 1 can bind client_id only through a matching receipt.
        // A later edit is safe to cancel even if its compact echo lacks the
        // new date/time. Require that sent revision to target the bound ID.
        if ((int) $receipt->revision < 2 || !$receipt->last_sent_at || $receipt->observed_at || $receipt->deleted
            || (int) $receipt->attempts !== 1 || (int) $task->sync !== 0 || (int) $task->client_id <= 0
            || !hash_equals((string) $receipt->fingerprint, hash('sha256', (string) $receipt->payload))) {
            return false;
        }

        $payload = json_decode((string) $receipt->payload, true);
        return (int) ($payload['taskId'] ?? 0) === (int) $task->client_id
            && !isset($payload['serverTaskId'])
            && (int) ($payload['displayId'] ?? 0) === (int) $display->client_id
            && ($payload['type'] ?? null) === $task->type
            && (int) ($payload['schtype'] ?? -1) === ScheduleType::ONCE
            && ($payload['disabled'] ?? null) === true && ($payload['deleted'] ?? null) === 0
            && ($payload['nextrun'] ?? null) === 0 && ($payload['lastrun'] ?? null) === 0
            && str_replace('.', '-', (string) ($payload['startdate'] ?? '')) === $task->startdate
            && substr((string) ($payload['starttime'] ?? ''), 0, 5) === substr((string) $task->starttime, 0, 5);
    }

    private function matchesIdentity(Task $task, Display $display, array $echo): bool
    {
        $id = (int) ($echo['taskId'] ?? 0);
        if ((int) ($echo['serverTaskId'] ?? 0) !== (int) $task->id
            || (int) ($echo['displayId'] ?? 0) !== (int) $display->client_id || $id <= 0
            || ($task->client_id && (int) $task->client_id !== $id)) {
            return false;
        }

        return (int) $task->client_id > 0 || $this->clientIdAvailable($task, $display, $id);
    }

    private function clientIdAvailable(Task $task, Display $display, int $id): bool
    {
        return !Task::query()->where('id', '!=', $task->id)->where('deleted', 0)->whereNull('deleted_at')
            ->whereHas('display', fn ($other) => $other->where('workstation_id', $display->workstation_id))
            ->where(function ($query) use ($id) {
                $query->where('client_id', $id)->orWhere(fn ($legacy) => $legacy->where('taskId', $id)
                    ->whereColumn('serverTaskId', 'id'));
            })->exists();
    }

    private function isNonExecutingEcho(Task $task, Display $display, array $echo): bool
    {
        $lastRun = $echo['lastrun'] ?? 0;
        return in_array($echo['nextrun'] ?? 0, [0, '0'], true)
            && (!array_key_exists('disabled', $echo) || in_array($echo['disabled'], [true, 1, '1', 'true'], true))
            && ($task->deleted || in_array($echo['deleted'] ?? 0, [false, 0, '0', 'false'], true))
            && (in_array($lastRun, [0, '0'], true) || $this->matchesPriorHistory($task, $display, $lastRun));
    }

    private function matchesPriorHistory(Task $task, Display $display, mixed $lastRun): bool
    {
        // PerfectChroma seeds a newly imported schedule from a previous result.
        // A timestamp alone is not evidence. Match the display, type and
        // performed time to an existing report from before the schedule existed.
        $created = $task->getRawOriginal('created_at');
        if (!is_scalar($lastRun) || !ctype_digit((string) $lastRun) || (int) $lastRun <= 0 || !$created) {
            return false;
        }
        $reported = (int) $lastRun;
        $createdAt = CarbonImmutable::parse($created, 'UTC')->timestamp;
        $histories = History::query()->where('display_id', $display->id)->where('type', 3)
            ->where('disabled', 0)->whereNull('deleted_at')->where('time', '>', 0)->where('time', '<', $createdAt)
            ->where(fn ($query) => $query->where('time', $reported)
                ->orWhereHas('syncResolution', fn ($resolution) => $resolution
                    ->where('workstation_id', $display->workstation_id)->where('resolved_display_id', $display->id)
                    ->where('method', 'exact')->where('context->timestamp->encoding', 'local_wall_clock')
                    ->where('context->timestamp->client_timestamp', $reported)))
            ->with('syncResolution')->get();

        return $histories->contains(function (History $history) use ($display, $reported, $task) {
            if ((ChromaReportCatalog::describe($history)['taskType'] ?? null) !== $task->type) {
                return false;
            }
            if ((int) $history->time === $reported) {
                return true;
            }
            $resolution = $history->syncResolution;
            $timing = $resolution?->context['timestamp'] ?? [];
            return $resolution?->method === 'exact'
                && (int) $resolution->workstation_id === (int) $display->workstation_id
                && (int) $resolution->resolved_display_id === (int) $display->id
                && ($timing['encoding'] ?? null) === 'local_wall_clock'
                && (int) ($timing['client_timestamp'] ?? 0) === $reported
                && (int) ($timing['timestamp'] ?? 0) === (int) $history->time;
        });
    }

    private function isCompactEditEcho(array $echo): bool
    {
        return isset($echo['nextrun'], $echo['lastrun'])
            && !array_diff_key($echo, array_flip(['serverTaskId', 'displayId', 'taskId', 'nextrun', 'lastrun']));
    }

    private function matchesDefinition(Task $task, array $echo, int $revision): bool
    {
        if ($task->deleted) {
            return in_array($echo['deleted'] ?? null, [true, 1, '1', 'true'], true);
        }
        if (!isset($echo['nextrun'], $echo['lastrun'])) {
            return false;
        }

        // A compact echo can bind a brand-new server task ID. An edit with
        // the same IDs and the same zero runtime needs its changed definition.
        $expected = ['type' => 'con', 'schtype' => '1', 'startdate' => $task->startdate,
            'starttime' => substr((string) $task->starttime, 0, 5)];
        foreach ($expected as $field => $value) {
            if (!array_key_exists($field, $echo)) {
                if ($revision > 1) return false;
                continue;
            }
            $reported = (string) $echo[$field];
            if ($field === 'startdate') $reported = str_replace('.', '-', $reported);
            if ($field === 'starttime') $reported = substr($reported, 0, 5);
            if ($reported !== $value) return false;
        }

        return true;
    }

    private function sendRevision(Task $task, int $stationId, array $payload, ?object $receipt): void
    {
        $encoded = json_encode($payload, JSON_THROW_ON_ERROR);
        $values = [
            'display_id' => $task->display_id, 'workstation_id' => $stationId,
            'revision' => $receipt ? (int) $receipt->revision + 1 : 1,
            'fingerprint' => hash('sha256', $encoded), 'payload' => $encoded,
            'superseded_next_runs' => '[]', 'deleted' => (bool) $task->deleted,
            'attempts' => 1, 'last_sent_at' => now(), 'observed_at' => null, 'updated_at' => now(),
        ];
        if ($receipt) {
            DB::table('native_task_deliveries')->where('task_id', $task->id)->update($values);
        } else {
            DB::table('native_task_deliveries')->insert($values + ['task_id' => $task->id, 'created_at' => now()]);
        }
    }
}
