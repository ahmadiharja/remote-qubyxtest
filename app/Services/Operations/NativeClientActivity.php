<?php

namespace App\Services\Operations;

use Illuminate\Database\Query\Builder;

/** Keep archived integrations out of the installed PC client's active workflow. */
final class NativeClientActivity
{
    public static function incidents(Builder $query, string $table = 'operations_incidents'): Builder
    {
        return $query
            ->where($table.'.kind', 'not like', 'agent_%')
            ->where(fn ($q) => $q->whereNull($table.'.evidence_type')
                ->orWhereIn($table.'.evidence_type', ['legacy_qa_task', 'native_history', 'native_task', 'workstation', 'remote_action']))
            ->where(fn ($q) => $q->where($table.'.subject_type', '<>', 'remote_action')
                ->orWhereExists(fn ($action) => $action->selectRaw('1')->from('operations_remote_actions as native_action')
                    ->whereColumn('native_action.id', $table.'.subject_id')
                    ->whereColumn('native_action.facility_id', $table.'.facility_id')
                    ->where('native_action.transport', 'legacy')));
    }

    public static function events(Builder $query): Builder
    {
        return $query->where('operations_events.source', '<>', 'agent_v1')
            ->where('operations_events.event_type', 'not like', 'agent.%')
            ->whereNotIn('operations_events.subject_type', ['agent_installation', 'agent_result', 'enrollment_grant'])
            ->where(fn ($q) => $q->where('operations_events.subject_type', '<>', 'remote_action')
                ->orWhereExists(fn ($action) => $action->selectRaw('1')->from('operations_remote_actions as native_action')
                    ->whereColumn('native_action.id', 'operations_events.subject_id')
                    ->whereColumn('native_action.facility_id', 'operations_events.facility_id')
                    ->where('native_action.transport', 'legacy')))
            ->where(fn ($q) => $q->where('operations_events.subject_type', '<>', 'incident')
                ->orWhereExists(fn ($incident) => self::incidents($incident->selectRaw('1')->from('operations_incidents as native_incident'), 'native_incident')
                    ->whereColumn('native_incident.id', 'operations_events.subject_id')
                    ->whereColumn('native_incident.facility_id', 'operations_events.facility_id')));
    }
}
