<?php

namespace App\Services\Operations;

use App\Models\Display;
use App\Models\Task;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;

/** Queues only operations with an observed supported delivery path. */
final class RemoteActionService
{
    public const TYPES = ['calibrate'];

    public function __construct(private readonly PolicyResolver $policies, private readonly EventRecorder $events)
    {
    }

    public function availability(Display $display, string $type, ?string $testKey = null): array
    {
        if (!in_array($type, self::TYPES, true)) {
            return ['available' => false, 'reason' => 'The installed PC client does not support this remote action.', 'transport' => null];
        }
        $display->loadMissing('workstation.workgroup.facility');
        $station = $display->workstation;
        if (!$display->active || !$display->connected || !$station || !$station->workgroup?->facility || $display->deleted_at || $display->is_deleted) {
            return ['available' => false, 'reason' => 'Target is inactive or unavailable.', 'transport' => null];
        }
        $lastSync = $station->getRawOriginal('last_connected');
        if ($type === 'calibrate' && $station->app === 'perfectlum' && $lastSync
            && CarbonImmutable::parse($lastSync, 'UTC')->greaterThanOrEqualTo(now()->subMinutes(15))) {
            return ['available' => true, 'reason' => 'PerfectLum task delivery is supported; execution is unconfirmed.', 'transport' => 'legacy'];
        }

        return ['available' => false, 'reason' => $type === 'calibrate'
            ? 'No recent PerfectLum sync is available for calibration task delivery.'
            : 'The installed PC client does not support this remote action.', 'transport' => null];
    }

    public function request(Display $display, string $type, ?string $testKey, string $idempotencyKey, int $actorId): object
    {
        abort_unless($type === 'calibrate', 422, 'The installed PC client does not support this remote action.');
        abort_unless(preg_match('/\A[a-zA-Z0-9_.:-]{8,80}\z/', $idempotencyKey), 422, 'Invalid request key.');
        $display->loadMissing('workstation.workgroup.facility');
        $facilityId = (int) $display->workstation->workgroup->facility_id;
        // CALTASKS delivers a one-shot task; native workstation settings remain client-owned.
        $payload = [
            'test_key' => null,
            'policy_kind' => 'calibration',
        ];
        $hash = hash('sha256', json_encode(['type' => $type, 'display_id' => (int) $display->id, 'test_key' => null]));

        return DB::transaction(function () use ($display, $type, $idempotencyKey, $actorId, $facilityId, $payload, $hash) {
            DB::table('facilities')->where('id', $facilityId)->lockForUpdate()->first();
            $existing = DB::table('operations_remote_actions')->where('facility_id', $facilityId)->where('idempotency_key', $idempotencyKey)->lockForUpdate()->first();
            if ($existing) {
                abort_unless(hash_equals($existing->payload_hash, $hash), 409, 'Request key already used for a different action.');
                abort_unless($existing->transport === 'legacy', 422, 'Historical agent actions are unavailable.');
                return $existing;
            }
            $availability = $this->availability($display, $type, $payload['test_key']);
            abort_unless($availability['available'], 422, $availability['reason']);
            $legacyTaskId = null;
            if ($availability['transport'] === 'legacy') {
                $timezone = $display->workstation->workgroup->facility->timezone ?: config('app.timezone', 'UTC');
                $nowLocal = now($timezone);
                $task = Task::create([
                    'display_id' => $display->id, 'type' => 'cal', 'testpattern' => 'SMPTE',
                    'schtype' => 1, 'startdate' => $nowLocal->format('Y.m.d'), 'starttime' => $nowLocal->format('H:i'),
                    'status' => 0, 'nextrun' => $nowLocal->timestamp, 'user_id' => $actorId,
                    'sync' => 0, 'deleted' => 0, 'created_at' => now(), 'updated_at' => now(),
                ]);
                $legacyTaskId = (int) $task->id;
            }
            $state = $availability['transport'] === 'legacy' ? 'awaiting_sync' : 'queued';
            $id = DB::table('operations_remote_actions')->insertGetId([
                'facility_id' => $facilityId, 'workstation_id' => $display->workstation_id,
                'display_id' => $display->id, 'action_type' => $type, 'idempotency_key' => $idempotencyKey,
                'payload_hash' => $hash, 'payload' => json_encode($payload), 'transport' => $availability['transport'],
                'state' => $state, 'requested_by' => $actorId, 'legacy_task_id' => $legacyTaskId,
                'expires_at' => $availability['transport'] === 'legacy' ? null : now()->addHours(24),
                'created_at' => now(), 'updated_at' => now(),
            ]);
            $this->transition($id, $state, 'web', 'Action requested');
            $this->events->record($facilityId, $actorId, 'web', 'action.requested', 'remote_action', $id, 'Remote action requested', ['display_id' => (int) $display->id, 'task_id' => $legacyTaskId, 'transport' => $availability['transport']]);

            return DB::table('operations_remote_actions')->where('id', $id)->first();
        });
    }

    public function cancel(object $action, int $actorId): void
    {
        $row = DB::table('operations_remote_actions')->where('id', $action->id)->first();
        abort_unless($row && (int) $row->facility_id === (int) $action->facility_id, 404);
        abort(422, $row->transport === 'legacy'
            ? 'PerfectLum task cancellation cannot be confirmed through native sync.'
            : 'Historical agent actions are unavailable.');
    }

    public function markLegacySent(int $taskId): void
    {
        DB::transaction(function () use ($taskId) {
            $row = DB::table('operations_remote_actions')->where('legacy_task_id', $taskId)
                ->where('transport', 'legacy')->where('state', 'awaiting_sync')->lockForUpdate()->first();
            if (!$row) {
                return;
            }
            DB::table('operations_remote_actions')->where('id', $row->id)->update(['state' => 'sent_unconfirmed', 'delivered_at' => now(), 'updated_at' => now()]);
            $this->transition($row->id, 'sent_unconfirmed', 'legacy_sync', 'Sent to PerfectLum; execution unconfirmed');
            $this->events->record((int) $row->facility_id, null, 'legacy_sync', 'action.sent', 'remote_action', (int) $row->id, 'Legacy calibration task sent', ['task_id' => $taskId, 'transport' => 'legacy']);
        });
    }

    public function poll(object $agent): array
    {
        $this->expirePending((int) $agent->workstation_id);
        return DB::transaction(function () use ($agent) {
            $this->lockAgent($agent);
            if (DB::table('operations_remote_actions')->where('workstation_id', $agent->workstation_id)
                ->where('transport', 'agent_v1')->whereIn('state', ['delivered', 'accepted', 'running', 'execution_unconfirmed'])->exists()) {
                $cancellations = DB::table('operations_remote_actions')->where('workstation_id', $agent->workstation_id)
                    ->where('lease_installation_id', $agent->id)->where('cancel_requested', 1)
                    ->whereIn('state', ['delivered', 'accepted', 'running'])->pluck('id')->map(fn ($id) => (int) $id)->all();
                return ['commands' => [], 'cancellation_requested_ids' => $cancellations];
            }
            $ids = DB::table('operations_remote_actions')
                ->where('workstation_id', $agent->workstation_id)->where('transport', 'agent_v1')
                ->where('expires_at', '>', now())->where('state', 'queued')
                ->orderBy('id')->limit(1)->pluck('id');
            $commands = [];
            foreach ($ids as $id) {
                $row = DB::table('operations_remote_actions')->where('id', $id)->lockForUpdate()->first();
                if (!$row || $row->state !== 'queued') {
                    continue;
                }
                $display = Display::query()->with('workstation.workgroup.facility')
                    ->where('workstation_id', $agent->workstation_id)->find($row->display_id);
                $payload = json_decode($row->payload, true) ?: [];
                $availability = $display ? $this->availability($display, $row->action_type, $payload['test_key'] ?? null) : ['available' => false];
                $currentPolicy = $display && !empty($payload['policy_kind'])
                    ? $this->policies->effectiveForDisplay($display, $payload['policy_kind']) : null;
                if (!$availability['available'] || $availability['transport'] !== 'agent_v1' || (int) ($currentPolicy['policy_id'] ?? 0) !== (int) ($payload['policy_id'] ?? 0)
                    || (int) ($currentPolicy['version'] ?? 0) !== (int) ($payload['policy_version'] ?? 0)) {
                    DB::table('operations_remote_actions')->where('id', $id)->update(['state' => 'failed', 'finished_at' => now(), 'updated_at' => now()]);
                    $this->transition((int) $id, 'failed', 'server', 'Target capability or policy changed before delivery');
                    continue;
                }
                $leaseToken = bin2hex(random_bytes(24));
                DB::table('operations_remote_actions')->where('id', $id)->update([
                    'state' => 'delivered', 'lease_installation_id' => $agent->id,
                    'lease_token_hash' => hash('sha256', $leaseToken),
                    'lease_until' => now()->addMinutes(5), 'delivery_attempts' => (int) $row->delivery_attempts + 1,
                    'delivered_at' => $row->delivered_at ?: now(), 'updated_at' => now(),
                ]);
                $this->transition((int) $id, 'delivered', 'agent_v1', 'Command leased to agent');
                $commands[] = [
                    'id' => (int) $id, 'action_type' => $row->action_type, 'display_id' => (int) $row->display_id,
                    'payload' => $payload, 'lease_token' => $leaseToken,
                    'expires_at' => $row->expires_at, 'cancel_requested' => (bool) $row->cancel_requested,
                ];
            }
            $cancellations = DB::table('operations_remote_actions')->where('workstation_id', $agent->workstation_id)
                ->where('lease_installation_id', $agent->id)->where('cancel_requested', 1)
                ->whereIn('state', ['delivered', 'accepted', 'running'])->pluck('id')->map(fn ($id) => (int) $id)->all();

            return ['commands' => $commands, 'cancellation_requested_ids' => $cancellations];
        });
    }

    public function acknowledge(object $agent, int $actionId, string $leaseToken, string $state): array
    {
        abort_unless(in_array($state, ['accepted', 'running', 'succeeded', 'failed', 'canceled'], true), 422, 'Unknown action state.');
        abort_unless(preg_match('/\A[a-f0-9]{48}\z/', $leaseToken), 422, 'Invalid lease token.');

        return DB::transaction(function () use ($agent, $actionId, $leaseToken, $state) {
            $this->lockAgent($agent);
            $row = DB::table('operations_remote_actions')->where('id', $actionId)->where('workstation_id', $agent->workstation_id)->where('transport', 'agent_v1')->lockForUpdate()->first();
            abort_unless($row && (int) $row->lease_installation_id === (int) $agent->id
                && $row->lease_token_hash && hash_equals($row->lease_token_hash, hash('sha256', $leaseToken)), 409, 'Command lease is no longer valid.');
            if ($row->state === $state) {
                if (in_array($state, ['accepted', 'running'], true) && $row->lease_until && CarbonImmutable::parse($row->lease_until)->isFuture()) {
                    DB::table('operations_remote_actions')->where('id', $row->id)->update(['lease_until' => now()->addHour(), 'updated_at' => now()]);
                }
                return ['accepted' => true, 'state' => $state, 'duplicate' => true];
            }
            if (in_array($row->state, ['execution_unconfirmed', 'unconfirmed_closed'], true) && in_array($state, ['succeeded', 'failed', 'canceled'], true)) {
                DB::table('operations_remote_actions')->where('id', $row->id)->update(['state' => $state, 'finished_at' => now(), 'updated_at' => now()]);
                $this->transition((int) $row->id, $state, 'agent_v1', 'Late agent outcome reconciled');
                return ['accepted' => true, 'state' => $state, 'late' => true];
            }
            if (in_array($state, ['succeeded', 'failed', 'canceled'], true)
                && $row->lease_until && CarbonImmutable::parse($row->lease_until)->isPast()
                && in_array($row->state, ['delivered', 'accepted', 'running'], true)) {
                DB::table('operations_remote_actions')->where('id', $row->id)->update(['state' => $state, 'finished_at' => now(), 'updated_at' => now()]);
                $this->transition((int) $row->id, $state, 'agent_v1', 'Late agent outcome after lease timeout');
                return ['accepted' => true, 'state' => $state, 'late' => true];
            }
            abort_unless($row->lease_until && CarbonImmutable::parse($row->lease_until)->isFuture(), 409, 'Command lease has expired; execution status is unknown.');
            $allowed = [
                'delivered' => ['accepted', 'running', 'succeeded', 'failed', 'canceled'],
                'accepted' => ['running', 'succeeded', 'failed', 'canceled'],
                'running' => ['succeeded', 'failed', 'canceled'],
            ];
            abort_unless(in_array($state, $allowed[$row->state] ?? [], true), 409, 'Invalid command transition.');
            abort_if($state === 'canceled' && !$row->cancel_requested, 409, 'Cancellation was not requested.');
            $terminal = in_array($state, ['succeeded', 'failed', 'canceled'], true);
            DB::table('operations_remote_actions')->where('id', $row->id)->update([
                'state' => $state, 'lease_until' => $terminal ? null : now()->addHour(),
                'finished_at' => $terminal ? now() : null, 'updated_at' => now(),
            ]);
            $this->transition((int) $row->id, $state, 'agent_v1', 'Agent reported command state');
            $this->events->record((int) $row->facility_id, null, 'agent_v1', 'action.transition', 'remote_action', (int) $row->id, 'Agent reported command state', ['action_id' => (int) $row->id, 'outcome' => in_array($state, ['accepted', 'succeeded', 'failed', 'canceled'], true) ? $state : 'updated']);

            return ['accepted' => true, 'state' => $state];
        });
    }

    public function expirePending(?int $workstationId = null): void
    {
        $query = DB::table('operations_remote_actions')->whereIn('state', ['queued', 'delivered', 'accepted', 'running'])
            ->where(fn ($q) => $q->where('expires_at', '<=', now())->orWhere(fn ($lease) => $lease->whereIn('state', ['delivered', 'accepted', 'running'])->where('lease_until', '<=', now())));
        if ($workstationId !== null) {
            $query->where('workstation_id', $workstationId);
        }
        foreach ($query->pluck('id') as $id) {
            DB::transaction(function () use ($id) {
                $row = DB::table('operations_remote_actions')->where('id', $id)->lockForUpdate()->first();
                if (!$row || !in_array($row->state, ['queued', 'delivered', 'accepted', 'running'], true)
                    || ($row->expires_at > now() && (!$row->lease_until || $row->lease_until > now()))) {
                    return;
                }
                $state = in_array($row->state, ['delivered', 'accepted', 'running'], true) ? 'execution_unconfirmed' : 'expired';
                DB::table('operations_remote_actions')->where('id', $id)->update(['state' => $state, 'finished_at' => now(), 'updated_at' => now()]);
                $this->transition((int) $id, $state, 'server', 'Action timeout; do not automatically execute again');
            });
        }
    }

    private function transition(int $actionId, string $state, string $source, string $note): void
    {
        DB::table('operations_action_transitions')->insert([
            'action_id' => $actionId, 'state' => $state, 'source' => $source,
            'note' => $note, 'created_at' => now(),
        ]);
    }

    public function closeUnconfirmed(object $action, int $actorId): void
    {
        abort(422, 'Historical agent actions are unavailable.');
    }

    private function lockAgent(object $agent): void
    {
        $workstation = DB::table('workstations')->where('id', $agent->workstation_id)->lockForUpdate()->first();
        $live = DB::table('operations_agent_installations')->where('id', $agent->id)->lockForUpdate()->first();
        abort_unless($live && !$live->revoked_at && hash_equals((string) $live->token_hash, (string) $agent->token_hash), 401, 'Agent credential changed.');
        abort_unless($workstation && !$workstation->deleted_at && DB::table('workgroups as g')
            ->join('facilities as f', 'f.id', '=', 'g.facility_id')
            ->where('g.id', $workstation->workgroup_id)->where('f.id', $live->facility_id)
            ->whereNull('g.deleted_at')->whereNull('f.deleted_at')->exists(), 401, 'Agent target is unavailable.');
    }
}
