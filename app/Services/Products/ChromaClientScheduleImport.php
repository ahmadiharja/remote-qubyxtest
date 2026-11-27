<?php

namespace App\Services\Products;

use App\Models\Task;
use App\Models\Workstation;
use App\Services\Operations\TaskSyncPresentation;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

/** Observe schedules from a bound Chroma connection. This never issues desktop commands. */
final class ChromaClientScheduleImport
{
    private const FIELDS = [
        'type', 'testpattern', 'schtype', 'startdate', 'starttime', 'dayofmonth',
        'daysofweek', 'everynday', 'everynweek', 'monthes', 'nthflag', 'weekofmonth',
        'status', 'nextrun', 'lastrun', 'deleted', 'disabled',
    ];

    private const RULES = [
        'displayId' => 'required|integer|min:1|max:2147483647',
        'taskId' => 'required|integer|min:1|max:2147483647',
        'serverTaskId' => 'sometimes|nullable|integer|in:0',
        'type' => 'sometimes|required|in:cal,con,awl,vwl,dtp',
        'schtype' => 'sometimes|required|integer|between:0,7',
        'testpattern' => 'sometimes|nullable|string|max:64',
        'startdate' => 'sometimes|nullable|date_format:Y-m-d',
        'starttime' => 'sometimes|nullable|date_format:H:i',
        'dayofmonth' => 'sometimes|nullable|integer|between:0,31',
        'daysofweek' => ['sometimes', 'nullable', 'string', 'max:40', 'regex:/\A[1-7](;[1-7])*\z/'],
        'everynday' => 'sometimes|nullable|integer|between:0,366',
        'everynweek' => 'sometimes|nullable|integer|between:0,53',
        'monthes' => ['sometimes', 'nullable', 'string', 'max:40', 'regex:/\A(?:[1-9]|1[0-2])(?:;(?:[1-9]|1[0-2]))*\z/'],
        'nthflag' => 'sometimes|nullable|boolean',
        'weekofmonth' => 'sometimes|nullable|integer|between:0,5',
        'status' => 'sometimes|required|integer|between:0,2',
        'nextrun' => 'sometimes|required|integer|min:0|max:2147483647',
        'lastrun' => 'sometimes|required|integer|min:0|max:2147483647',
        'deleted' => 'sometimes|boolean',
        'disabled' => 'sometimes|boolean',
    ];

    /** The sync caller holds the authenticated workstation and workgroup locks. */
    public function receive(Workstation $station, array $input): bool
    {
        if (!app()->environment('staging') || !str_starts_with((string) $station->workstation_key, 'pcstg-v1-')) {
            return false;
        }

        $rows = $input['tasks'] ?? [];
        if (array_diff_key($input, ['tasks' => true]) || !is_array($rows) || !array_is_list($rows) || count($rows) > 250) {
            return false;
        }
        if (!$rows) return true;

        $displayIds = [];
        foreach ($rows as &$row) {
            if (!is_array($row)) return false;
            foreach (['startdate', 'starttime', 'daysofweek', 'monthes', 'weekofmonth', 'dayofmonth', 'everynday', 'everynweek', 'nthflag', 'testpattern'] as $field) {
                if (($row[$field] ?? null) === '') $row[$field] = null;
            }
            if (is_string($row['startdate'] ?? null)) $row['startdate'] = str_replace('.', '-', $row['startdate']);
            foreach (['deleted', 'disabled', 'nthflag'] as $field) {
                if (($row[$field] ?? null) === 'true') $row[$field] = true;
                if (($row[$field] ?? null) === 'false') $row[$field] = false;
            }
            if (array_diff_key($row, self::RULES) || Validator::make($row, self::RULES)->fails()) return false;
            $displayIds[(int) $row['displayId']] = true;
        }
        unset($row);

        $displays = $station->displays()->whereIn('client_id', array_keys($displayIds))
            ->whereNull('deleted_at')->where('is_deleted', 0)->orderBy('id')->lockForUpdate()->get()->groupBy('client_id');
        $timezone = TaskSyncPresentation::timezone($station->workgroup?->facility?->timezone);
        $changes = [];
        foreach ($rows as $row) {
            $matches = $displays->get((int) $row['displayId']);
            if (!$matches || $matches->count() !== 1) return false;
            $displayId = (int) $matches->first()->id;
            $clientId = (int) $row['taskId'];
            $key = $displayId.':'.$clientId;
            if (array_key_exists($key, $changes)) return false;

            $records = Task::query()->where('display_id', $displayId)->where('client_id', $clientId)
                ->whereNull('deleted_at')->limit(2)->lockForUpdate()->get();
            if ($records->count() > 1) return false;
            $task = $records->first();
            // Web-owned schedules and their delivery receipts never enter this path.
            if ($task && ($task->user_id || $task->serverTaskId || !(int) $task->sync
                || DB::table('native_task_deliveries')->where('task_id', $task->id)->exists())) return false;

            if (!empty($row['deleted'])) {
                // A replay cannot recreate a task whose deletion we already saw.
                $changes[$key] = $task ? [$task, ['deleted' => 1, 'nextrun' => 0], $displayId, $clientId] : null;
                continue;
            }
            if ($task && (int) $task->deleted) {
                $changes[$key] = null;
                continue;
            }

            if (!$task && (!isset($row['type'], $row['schtype']) || !array_key_exists('nextrun', $row))) return false;
            $schedule = (int) ($row['schtype'] ?? $task->schtype);
            $date = $row['startdate'] ?? $task?->startdate;
            $time = $row['starttime'] ?? $task?->starttime;
            $start = null;
            if ($schedule !== 0) {
                if (!$date || !$time) return false;
                try {
                    $start = CarbonImmutable::createFromFormat('!Y-m-d H:i', $date.' '.$time, $timezone);
                } catch (\Throwable) {
                    return false;
                }
                if (!$start || $start->format('Y-m-d H:i') !== $date.' '.$time) return false;
            }

            $values = array_intersect_key($row, array_flip(self::FIELDS));
            if (array_key_exists('disabled', $values)) $values['activation_known'] = 1;
            elseif (!$task) $values['activation_known'] = 0;
            if (!empty($values['disabled']) || (!array_key_exists('disabled', $values) && $task?->activation_known && $task->disabled)) {
                $values['nextrun'] = 0;
            }

            // Chroma can seed lastrun from a prior run of the same display/type.
            // Keep reported execution only when it can belong to this schedule.
            if (isset($values['lastrun']) && ((int) $values['lastrun'] < (int) $task?->lastrun
                || ($start && (int) $values['lastrun'] > 0 && (int) $values['lastrun'] < $start->timestamp))) {
                unset($values['lastrun'], $values['status']);
            }
            $changes[$key] = [$task, $values, $displayId, $clientId];
        }

        // Validate the whole batch before saving: never acknowledge a partial import.
        foreach (array_filter($changes) as [$task, $values, $displayId, $clientId]) {
            $task ??= new Task([
                'display_id' => $displayId, 'client_id' => $clientId, 'taskId' => $clientId,
                'created_at' => now(), 'sync' => 1,
            ]);
            $task->fill($values);
            if ($task->exists && !$task->isDirty()) continue;
            $task->updated_at = now();
            // Store observations; TaskObserver would recalculate execution times.
            $task->saveQuietly();
        }

        return true;
    }
}
