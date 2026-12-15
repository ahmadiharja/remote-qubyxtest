<?php

namespace App\Services\Operations;

use App\Models\Display;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/** Explicit observation pass. It never runs as a side effect of a page GET. */
final class IncidentService
{
    public function __construct(
        private readonly QaStatusService $qa,
        private readonly EventRecorder $events,
    ) {
    }

    public function refreshFacility(int $facilityId): array
    {
        return DB::transaction(function () use ($facilityId) {
        DB::table('facilities')->where('id', $facilityId)->lockForUpdate()->first();
        $findings = [];
        $displays = Display::query()->whereHas('workstation', fn ($q) => $q->whereNull('deleted_at'))
            ->whereHas('workstation.workgroup', fn ($q) => $q->where('facility_id', $facilityId)->whereNull('deleted_at'))
            ->whereNull('displays.deleted_at')->where('displays.is_deleted', 0)->where('displays.active', 1)
            ->with('workstation.workgroup.facility')->get();
        $this->qa->warm($displays);
        foreach ($displays as $display) {
            $findings = array_merge($findings, $this->displayFindings($display));
        }
        foreach (DB::table('workstations as w')->join('workgroups as g', 'g.id', '=', 'w.workgroup_id')
            ->where('g.facility_id', $facilityId)->whereNull('w.deleted_at')->whereNull('g.deleted_at')
            ->get(['w.id', 'w.last_connected']) as $station) {
            $lastSync = $station->last_connected ? CarbonImmutable::parse($station->last_connected, 'UTC') : null;
            if ($lastSync && $lastSync->lessThan(now()->subMinutes(15))) {
                $findings[] = $this->finding($facilityId, 'client_stale', 'warning', 'workstation', (int) $station->id,
                    'PC client has not synced within 15 minutes', 'workstation', (int) $station->id, (string) $station->last_connected);
            }
        }
        foreach (DB::table('operations_remote_actions')->where('facility_id', $facilityId)
            ->where('transport', 'legacy')->whereIn('state', ['failed', 'execution_unconfirmed'])->get() as $action) {
            $findings[] = $this->finding($facilityId, 'remote_action_'.$action->state, 'warning', 'remote_action', (int) $action->id,
                $action->state === 'failed' ? 'Remote action reported or blocked as failed' : 'Remote action execution outcome is unconfirmed',
                'remote_action', (int) $action->id, $action->state.':'.$action->updated_at);
        }

        DB::transaction(function () use ($facilityId, $findings) {
            $activeFingerprints = [];
            foreach ($findings as $finding) {
                $activeFingerprints[] = $finding['fingerprint'];
                $this->upsertFinding($finding);
            }
            $recoverable = ['qa_failed', 'qa_run_error', 'qa_overdue', 'client_stale'];
            $query = DB::table('operations_incidents')->where('facility_id', $facilityId)
                ->whereIn('kind', $recoverable)->whereIn('state', ['open', 'acknowledged']);
            if ($activeFingerprints) {
                $query->whereNotIn('fingerprint', $activeFingerprints);
            }
            foreach ($query->lockForUpdate()->get() as $incident) {
                if (!$this->hasPositiveRecovery($incident)) {
                    continue;
                }
                DB::table('operations_incidents')->where('id', $incident->id)->update([
                    'state' => 'resolved', 'resolved_at' => now(), 'resolution_note' => 'Recovery observed during reconciliation', 'updated_at' => now(),
                ]);
                $this->events->record($facilityId, null, 'reconcile', 'incident.recovered', 'incident', (int) $incident->id, 'Incident resolved after recovery observation', ['incident_id' => (int) $incident->id]);
            }
            DB::table('operations_reconciliations')->updateOrInsert(['facility_id' => $facilityId], ['observed_at' => now()]);
        });

        return ['observed' => count($findings), 'facility_id' => $facilityId];
        });
    }

    public function refreshDisplay(Display $display): void
    {
        $display->loadMissing('workstation.workgroup.facility');
        $facilityId = (int) $display->workstation->workgroup->facility_id;
        DB::transaction(function () use ($facilityId, $display) {
            DB::table('facilities')->where('id', $facilityId)->lockForUpdate()->first();
            $findings = $this->displayFindings($display);
            $fingerprints = [];
            foreach ($findings as $finding) {
                $fingerprints[] = $finding['fingerprint'];
                $this->upsertFinding($finding);
            }
            $query = DB::table('operations_incidents')->where('facility_id', $facilityId)
                ->where('subject_type', 'display')->where('subject_id', $display->id)
                ->whereIn('kind', ['qa_failed', 'qa_run_error', 'qa_overdue'])
                ->whereIn('state', ['open', 'acknowledged']);
            if ($fingerprints) {
                $query->whereNotIn('fingerprint', $fingerprints);
            }
            foreach ($query->lockForUpdate()->get() as $incident) {
                if (!$this->hasPositiveRecovery($incident)) {
                    continue;
                }
                DB::table('operations_incidents')->where('id', $incident->id)->update([
                    'state' => 'resolved', 'resolved_at' => now(), 'resolution_note' => 'New QA observation no longer shows this condition', 'updated_at' => now(),
                ]);
                $this->events->record($facilityId, null, 'reconcile', 'incident.recovered', 'incident', (int) $incident->id, 'Incident resolved after new QA observation', ['incident_id' => (int) $incident->id]);
            }
        });
    }

    private function displayFindings(Display $display): array
    {
        $status = $this->qa->forDisplay($display);
        $facilityId = (int) $display->workstation->workgroup->facility_id;
        $findings = [];
        if (in_array($status['result'], ['failed', 'run_error'], true)) {
            $kind = $status['result'] === 'failed' ? 'qa_failed' : 'qa_run_error';
            $evidence = $status['evidence'];
            $findings[] = $this->finding($facilityId, $kind, 'critical', 'display', (int) $display->id,
                $status['result'] === 'failed' ? 'Latest QA evidence includes a failed test' : 'Latest QA evidence includes a run error',
                $evidence['source'] ?? null, $evidence['id'] ?? null, ($evidence['source'] ?? '').':'.($evidence['id'] ?? '').':'.($evidence['observed_at'] ?? ''));
        }
        if ($status['schedule'] === 'overdue') {
            $findings[] = $this->finding($facilityId, 'qa_overdue', 'warning', 'display', (int) $display->id,
                'Recorded QA task due date is overdue', $status['next_check'] ? 'native_task' : 'legacy_qa_task',
                $status['next_check']['task_id'] ?? null, (string) $status['next_due_at']);
        }
        return $findings;
    }

    private function finding(int $facilityId, string $kind, string $severity, string $subjectType, int $subjectId, string $summary, ?string $evidenceType, ?int $evidenceId, string $evidenceKey): array
    {
        return [
            'facility_id' => $facilityId, 'kind' => $kind, 'severity' => $severity,
            'subject_type' => $subjectType, 'subject_id' => $subjectId,
            'fingerprint' => hash('sha256', "$facilityId:$kind:$subjectType:$subjectId"),
            'summary' => $summary, 'evidence_type' => $evidenceType, 'evidence_id' => $evidenceId,
            'evidence_hash' => hash('sha256', $evidenceKey),
        ];
    }

    private function upsertFinding(array $finding): void
    {
        $existing = DB::table('operations_incidents')->where('fingerprint', $finding['fingerprint'])->lockForUpdate()->first();
        if (!$existing) {
            $id = DB::table('operations_incidents')->insertGetId($finding + [
                'state' => 'open', 'first_seen_at' => now(), 'last_seen_at' => now(), 'created_at' => now(), 'updated_at' => now(),
            ]);
            $this->events->record($finding['facility_id'], null, 'reconcile', 'incident.opened', 'incident', $id, 'Incident opened', ['incident_id' => $id]);
            return;
        }
        $newEvidence = !hash_equals((string) $existing->evidence_hash, $finding['evidence_hash']);
        $update = [
            'severity' => $finding['severity'], 'summary' => $finding['summary'],
            'evidence_type' => $finding['evidence_type'], 'evidence_id' => $finding['evidence_id'],
            'evidence_hash' => $finding['evidence_hash'], 'last_seen_at' => now(), 'updated_at' => now(),
        ];
        if ($existing->state === 'resolved' && ($newEvidence || $existing->resolved_by === null)) {
            $update += ['state' => 'open', 'resolved_by' => null, 'resolved_at' => null, 'resolution_note' => null];
            $this->events->record($finding['facility_id'], null, 'reconcile', 'incident.reopened', 'incident', (int) $existing->id, 'Incident reopened on new evidence', ['incident_id' => (int) $existing->id]);
        }
        DB::table('operations_incidents')->where('id', $existing->id)->update($update);
    }

    private function hasPositiveRecovery(object $incident): bool
    {
        if (in_array($incident->kind, ['qa_failed', 'qa_run_error', 'qa_overdue'], true)) {
            $display = Display::query()->with('workstation.workgroup.facility')->find($incident->subject_id);
            if (!$display || $display->deleted_at || $display->is_deleted || !$display->workstation?->workgroup?->facility) {
                return false;
            }
            $status = $this->qa->forDisplay($display);
            return $incident->kind === 'qa_overdue'
                ? in_array($status['schedule'], ['on_time', 'due_today'], true)
                : $status['result'] === 'pass';
        }
        if ($incident->kind === 'client_stale' && $incident->subject_type === 'workstation') {
            $lastSync = DB::table('workstations')->where('id', $incident->subject_id)->whereNull('deleted_at')->value('last_connected');
            return $lastSync && CarbonImmutable::parse($lastSync, 'UTC')->greaterThanOrEqualTo(now()->subMinutes(15));
        }
        return false;
    }
}
