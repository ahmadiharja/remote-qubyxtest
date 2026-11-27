<?php

namespace App\Services\Operations;

use App\Models\Display;
use App\Models\Workstation;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/** Server-side v1 protocol. The desktop agent is a separate, future implementation. */
final class AgentProtocolService
{
    public const OPERATIONS = ['calibrate', 'run_qa', 'identify', 'capture_ambient'];

    public function __construct(private readonly PolicyResolver $policies, private readonly EventRecorder $events)
    {
    }

    public function issueGrant(int $facilityId, int $workgroupId, ?int $workstationId, ?string $proposedName, int $actorId, int $minutes = 30): array
    {
        $secret = bin2hex(random_bytes(32));
        $row = DB::table('operations_enrollment_grants')->insertGetId([
            'grant_hash' => hash('sha256', $secret), 'facility_id' => $facilityId,
            'workgroup_id' => $workgroupId, 'workstation_id' => $workstationId,
            'proposed_name' => $proposedName, 'issued_by' => $actorId,
            'expires_at' => now()->addMinutes(max(5, min(60, $minutes))),
            'created_at' => now(), 'updated_at' => now(),
        ]);
        $this->events->record($facilityId, $actorId, 'web', 'agent.grant_issued', 'enrollment_grant', $row, 'Enrollment grant issued', ['workgroup_id' => $workgroupId, 'workstation_id' => $workstationId]);

        return ['grant_id' => $row, 'secret' => $secret, 'expires_at' => now()->addMinutes(max(5, min(60, $minutes)))->toIso8601String()];
    }

    public function enroll(string $grantSecret, string $version): array
    {
        if (!preg_match('/\A[a-f0-9]{64}\z/', $grantSecret)) {
            abort(401, 'Invalid enrollment grant.');
        }
        $token = bin2hex(random_bytes(32));
        $result = DB::transaction(function () use ($grantSecret, $version, $token) {
            $grant = DB::table('operations_enrollment_grants')->where('grant_hash', hash('sha256', $grantSecret))->lockForUpdate()->first();
            abort_unless($grant && !$grant->consumed_at && CarbonImmutable::parse($grant->expires_at)->isFuture(), 401, 'Grant expired or already used.');

            $facility = DB::table('facilities')->where('id', $grant->facility_id)->whereNull('deleted_at')->lockForUpdate()->first();
            abort_unless($facility, 401, 'Grant facility is unavailable.');
            $group = DB::table('workgroups')->where('id', $grant->workgroup_id)->where('facility_id', $grant->facility_id)->whereNull('deleted_at')->lockForUpdate()->first();
            abort_unless($group, 401, 'Grant target is unavailable.');
            if ($grant->workstation_id) {
                $station = DB::table('workstations')->where('id', $grant->workstation_id)->where('workgroup_id', $grant->workgroup_id)->whereNull('deleted_at')->lockForUpdate()->first();
                abort_unless($station, 401, 'Grant workstation is unavailable.');
                $workstationId = (int) $station->id;
            } else {
                $sequence = DB::table('operations_id_sequences')->where('name', 'workstations')->lockForUpdate()->first();
                $workstationId = max((int) $sequence->next_id, ((int) DB::table('workstations')->max('id')) + 1);
                DB::table('operations_id_sequences')->where('name', 'workstations')->update(['next_id' => $workstationId + 1]);
                Workstation::create([
                    'id' => $workstationId, 'name' => $grant->proposed_name, 'workgroup_id' => $grant->workgroup_id,
                    'workstation_key' => (string) Str::uuid(), 'user_id' => $grant->issued_by,
                    'last_connected' => now(), 'created_at' => now(), 'updated_at' => now(),
                ]);
            }

            DB::table('operations_agent_installations')->where('workstation_id', $workstationId)->whereNull('revoked_at')->update(['revoked_at' => now(), 'updated_at' => now()]);
            $installationUuid = (string) Str::uuid();
            $id = DB::table('operations_agent_installations')->insertGetId([
                'installation_uuid' => $installationUuid, 'facility_id' => $grant->facility_id,
                'workstation_id' => $workstationId, 'token_hash' => hash('sha256', $token),
                'version' => $version, 'created_at' => now(), 'updated_at' => now(),
            ]);
            DB::table('operations_enrollment_grants')->where('id', $grant->id)->update(['consumed_at' => now(), 'updated_at' => now()]);
            $this->events->record((int) $grant->facility_id, null, 'agent_v1', 'agent.enrolled', 'agent_installation', $id, 'Agent installation enrolled', ['workstation_id' => $workstationId]);

            return ['installation_id' => $installationUuid, 'workstation_id' => $workstationId];
        });

        return $result + ['token' => $token, 'schema_version' => 1];
    }

    public function authenticate(Request $request): object
    {
        $token = $request->bearerToken();
        abort_unless($token && preg_match('/\A[a-f0-9]{64}\z/', $token), 401, 'Agent token required.');
        $installation = DB::table('operations_agent_installations')->where('token_hash', hash('sha256', $token))->whereNull('revoked_at')->first();
        abort_unless($installation, 401, 'Agent token invalid or revoked.');
        $station = DB::table('workstations as w')->join('workgroups as g', 'g.id', '=', 'w.workgroup_id')
            ->join('facilities as f', 'f.id', '=', 'g.facility_id')
            ->where('w.id', $installation->workstation_id)->where('f.id', $installation->facility_id)
            ->whereNull('w.deleted_at')->whereNull('g.deleted_at')->whereNull('f.deleted_at')->exists();
        abort_unless($station, 401, 'Agent target is unavailable.');

        return $installation;
    }

    public function heartbeat(object $agent, array $input): array
    {
        $data = validator($input, [
            'version' => ['required', 'string', 'max:80'],
            'operations' => ['present', 'array', 'max:4'],
            'operations.*' => ['string', 'in:calibrate,run_qa,identify,capture_ambient'],
            'display_operations' => ['sometimes', 'array', 'max:100'],
            'display_operations.*' => ['array', 'max:4'],
            'display_operations.*.*' => ['string', 'in:calibrate,run_qa,identify,capture_ambient'],
            'autonomous_qa_tests' => ['sometimes', 'array', 'max:100'],
            'autonomous_qa_tests.*' => ['array', 'max:32'],
            'autonomous_qa_tests.*.*' => ['string', 'alpha_dash:ascii', 'max:64'],
            'inventory' => ['sometimes', 'array'],
            'inventory.computer_manufacturer' => ['nullable', 'string', 'max:120'],
            'inventory.computer_model' => ['nullable', 'string', 'max:120'],
            'inventory.os' => ['nullable', 'string', 'max:120'],
            'inventory.cpu' => ['nullable', 'string', 'max:160'],
            'inventory.gpu' => ['nullable', 'string', 'max:160'],
            'inventory.displays' => ['sometimes', 'array', 'max:100'],
            'inventory.displays.*.display_id' => ['required', 'integer', 'min:1'],
            'inventory.displays.*.manufacturer' => ['nullable', 'string', 'max:120'],
            'inventory.displays.*.model' => ['nullable', 'string', 'max:120'],
            'inventory.displays.*.backlight_hours' => ['nullable', 'numeric', 'between:0,1000000'],
        ])->validate();
        foreach (array_keys($data['display_operations'] ?? []) as $displayId) {
            $this->requireOwnedDisplay($agent, $displayId);
        }
        foreach (array_keys($data['autonomous_qa_tests'] ?? []) as $displayId) {
            $this->requireOwnedDisplay($agent, $displayId);
        }
        foreach ($data['inventory']['displays'] ?? [] as $reported) {
            $this->requireOwnedDisplay($agent, $reported['display_id']);
        }
        $capabilities = [
            'operations' => array_values(array_unique($data['operations'])),
            'display_operations' => $data['display_operations'] ?? [],
            'autonomous_qa_tests' => $data['autonomous_qa_tests'] ?? [],
        ];
        $inventory = array_intersect_key($data['inventory'] ?? [], array_flip(['computer_manufacturer', 'computer_model', 'os', 'cpu', 'gpu', 'displays']));
        DB::transaction(function () use ($agent, $data, $capabilities, $inventory) {
            $this->lockCurrentAgent($agent);
            DB::table('operations_agent_installations')->where('id', $agent->id)->update([
                'version' => $data['version'], 'capabilities' => json_encode($capabilities),
                'inventory' => json_encode($inventory), 'last_seen_at' => now(), 'updated_at' => now(),
            ]);
        });

        return ['accepted' => true, 'server_time' => now()->toIso8601String()];
    }

    public function desiredState(object $agent): array
    {
        return DB::transaction(function () use ($agent) {
            $locked = $this->lockCurrentAgent($agent);
            $snapshot = $this->buildSnapshot($locked);
            $hash = hash('sha256', json_encode($snapshot, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
            $revision = (int) $locked->desired_revision;
            if (!hash_equals((string) $locked->desired_hash, $hash)) {
                $revision++;
            }
            DB::table('operations_agent_installations')->where('id', $locked->id)->update([
                'desired_revision' => $revision, 'desired_hash' => $hash,
                'desired_payload' => json_encode($snapshot), 'issued_revision' => $revision,
                'updated_at' => now(),
            ]);
            $issued = DB::table('operations_issued_states')->where('installation_id', $locked->id)->where('revision', $revision)->first();
            if (!$issued) {
                DB::table('operations_issued_states')->insert([
                    'installation_id' => $locked->id, 'revision' => $revision, 'hash' => $hash, 'issued_at' => now(),
                ]);
                foreach ($snapshot['displays'] as $display) {
                    foreach ($display['policies'] as $kind => $policy) {
                        if ($policy) {
                            DB::table('operations_issued_policy_targets')->insert([
                                'installation_id' => $locked->id, 'revision' => $revision,
                                'display_id' => $display['id'], 'kind' => $kind,
                                'policy_id' => $policy['policy_id'], 'policy_version' => $policy['version'],
                            ]);
                        }
                    }
                }
            }

            return ['schema_version' => 1, 'revision' => $revision, 'hash' => $hash, 'state' => $snapshot];
        });
    }

    public function currentSnapshotHash(object $agent): string
    {
        return hash('sha256', json_encode($this->buildSnapshot($agent), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    }

    public function acknowledge(object $agent, array $input): array
    {
        $data = validator($input, [
            'revision' => ['required', 'integer', 'min:1'], 'hash' => ['required', 'regex:/\A[a-f0-9]{64}\z/'],
            'policies' => ['present', 'array', 'max:300'],
            'policies.*.display_id' => ['required', 'integer'],
            'policies.*.kind' => ['required', 'in:qa,calibration,ambient'],
            'policies.*.policy_id' => ['required', 'integer'],
            'policies.*.version' => ['required', 'integer'],
            'policies.*.status' => ['required', 'in:applied,error,unsupported'],
        ])->validate();

        return DB::transaction(function () use ($agent, $data) {
            $locked = $this->lockCurrentAgent($agent);
            $currentHash = hash('sha256', json_encode($this->buildSnapshot($locked), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
            abort_unless(hash_equals((string) $locked->desired_hash, $currentHash), 409, 'Desired state has changed. Fetch it again.');
            abort_unless((int) $locked->issued_revision === (int) $data['revision']
                && (int) $locked->desired_revision === (int) $data['revision']
                && hash_equals((string) $locked->desired_hash, $data['hash']), 409, 'Desired state has changed. Fetch it again.');
            $snapshot = json_decode($locked->desired_payload, true);
            $expected = [];
            foreach ($snapshot['displays'] ?? [] as $display) {
                foreach ($display['policies'] as $kind => $policy) {
                    if ($policy) {
                        $expected[$display['id'].':'.$kind] = [$policy['policy_id'], $policy['version']];
                    }
                }
            }
            $acks = [];
            foreach ($data['policies'] as $policyAck) {
                $key = $policyAck['display_id'].':'.$policyAck['kind'];
                abort_unless(isset($expected[$key]) && $expected[$key] === [(int) $policyAck['policy_id'], (int) $policyAck['version']] && !isset($acks[$key]), 422, 'Policy ACK does not match issued state.');
                $acks[$key] = $policyAck['status'];
            }
            abort_unless(count($acks) === count($expected), 422, 'Report every issued policy, including unsupported or error states.');
            DB::table('operations_agent_installations')->where('id', $locked->id)->update([
                'observed_revision' => $data['revision'], 'observed_hash' => $data['hash'],
                'policy_ack' => json_encode($acks), 'updated_at' => now(),
            ]);
            $this->events->record((int) $locked->facility_id, null, 'agent_v1', 'agent.desired_ack', 'agent_installation', (int) $locked->id, 'Agent acknowledged desired state', ['revision' => (int) $data['revision']]);

            return ['accepted' => true, 'acknowledged_revision' => (int) $data['revision'], 'reported_policy_count' => count($acks)];
        });
    }

    public function recordResult(object $agent, array $input): array
    {
        $data = validator($input, [
            'result_id' => ['required', 'string', 'max:80', 'regex:/\A[a-zA-Z0-9_.:-]+\z/'],
            'display_id' => ['required', 'integer', 'min:1'], 'kind' => ['required', 'in:qa,calibration,ambient'],
            'test_key' => ['required_if:kind,qa', 'nullable', 'string', 'alpha_dash:ascii', 'max:64'],
            'result' => ['required', 'in:pass,failed,run_error'],
            'measured_value' => ['nullable', 'numeric', 'between:-1000000,1000000'],
            'policy_id' => ['nullable', 'integer', 'min:1'], 'policy_version' => ['required_with:policy_id', 'integer', 'min:1'],
            'observed_at' => ['required', 'date'],
        ])->validate();
        $this->requireOwnedDisplay($agent, $data['display_id']);
        $observed = CarbonImmutable::parse($data['observed_at'])->utc();
        abort_unless($observed->betweenIncluded(now()->subYears(2), now()->addMinutes(5)), 422, 'Observation time out of range.');
        if (isset($data['policy_id'])) {
            $revision = DB::table('operations_policy_revisions as r')
                ->join('operations_policies as p', 'p.id', '=', 'r.policy_id')
                ->where('r.policy_id', $data['policy_id'])->where('r.version', $data['policy_version'])
                ->where('p.facility_id', $agent->facility_id)->where('p.kind', $data['kind'])->first(['r.definition']);
            abort_unless($revision, 422, 'Policy revision does not belong to this facility.');
            if ($data['kind'] === 'qa') {
                $keys = array_column(json_decode($revision->definition, true)['tests'] ?? [], 'key');
                abort_unless(in_array($data['test_key'], $keys, true), 422, 'Unknown policy test key.');
            }
        }
        $canonical = [
            'display_id' => (int) $data['display_id'], 'kind' => $data['kind'],
            'test_key' => $data['test_key'] ?? null, 'result' => $data['result'],
            'measured_value' => isset($data['measured_value']) ? (float) $data['measured_value'] : null,
            'policy_id' => isset($data['policy_id']) ? (int) $data['policy_id'] : null,
            'policy_version' => isset($data['policy_version']) ? (int) $data['policy_version'] : null,
            'observed_at' => $observed->toIso8601String(),
        ];
        $hash = hash('sha256', json_encode($canonical));

        return DB::transaction(function () use ($agent, $data, $canonical, $hash, $observed) {
            $this->lockCurrentAgent($agent);
            $this->requireOwnedDisplay($agent, $data['display_id']);
            if ($canonical['policy_id']) {
                abort_unless(DB::table('operations_issued_policy_targets')
                    ->where('installation_id', $agent->id)->where('display_id', $canonical['display_id'])
                    ->where('kind', $canonical['kind'])->where('policy_id', $canonical['policy_id'])
                    ->where('policy_version', $canonical['policy_version'])->exists(), 422, 'Policy revision was never issued to this installation and display.');
            }
            $existing = DB::table('operations_agent_results')->where('installation_id', $agent->id)->where('result_id', $data['result_id'])->lockForUpdate()->first();
            if ($existing) {
                abort_unless(hash_equals($existing->payload_hash, $hash), 409, 'Result ID already used for different evidence.');
                return ['accepted' => true, 'duplicate' => true, 'id' => (int) $existing->id];
            }
            $id = DB::table('operations_agent_results')->insertGetId([
                'installation_id' => $agent->id, 'result_id' => $data['result_id'], 'payload_hash' => $hash,
                'facility_id' => $agent->facility_id, 'workstation_id' => $agent->workstation_id,
                'display_id' => $canonical['display_id'], 'kind' => $canonical['kind'],
                'test_key' => $canonical['test_key'], 'result' => $canonical['result'],
                'measured_value' => $canonical['measured_value'], 'policy_id' => $canonical['policy_id'],
                'policy_version' => $canonical['policy_version'], 'observed_at' => $observed,
                'received_at' => now(),
            ]);
            $this->events->record((int) $agent->facility_id, null, 'agent_v1', 'agent.result_received', 'agent_result', $id, 'Agent result received', ['display_id' => $canonical['display_id'], 'policy_id' => $canonical['policy_id']]);

            return ['accepted' => true, 'duplicate' => false, 'id' => $id];
        });
    }

    private function buildSnapshot(object $agent): array
    {
        $workstation = Workstation::query()->with('workgroup.facility')->findOrFail($agent->workstation_id);
        $preferences = DB::table('workstation_preferences')
            ->where('workstation_id', $workstation->id)
            ->whereIn('name', ['PutDisplaysToEnergySaveMode', 'StartEnergySaveMode', 'EndEnergySaveMode'])
            ->orderBy('name')->pluck('value', 'name')->all();
        $displays = Display::query()->where('workstation_id', $workstation->id)->whereNull('deleted_at')->where('is_deleted', 0)->orderBy('id')->get();
        $items = [];
        foreach ($displays as $display) {
            $policies = [];
            foreach (PolicyResolver::KINDS as $kind) {
                $policies[$kind] = $this->policies->effectiveForDisplay($display, $kind);
            }
            $items[] = [
                'id' => (int) $display->id, 'client_id' => (string) $display->client_id,
                'clinical_use' => $this->policies->clinicalUse($display),
                'policies' => $policies,
            ];
        }

        return [
            'full_replacement' => true,
            'workstation' => ['id' => (int) $workstation->id, 'workgroup_id' => (int) $workstation->workgroup_id, 'facility_id' => (int) $agent->facility_id],
            'preferences' => $preferences, 'displays' => $items,
        ];
    }

    private function requireOwnedDisplay(object $agent, int|string $displayId): void
    {
        abort_unless(filter_var($displayId, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
            && DB::table('displays')->where('id', (int) $displayId)->where('workstation_id', $agent->workstation_id)
                ->whereNull('deleted_at')->where('is_deleted', 0)->exists(), 422, 'Display is not owned by this installation.');
    }

    public function discoverDisplays(object $agent, array $input): array
    {
        $data = validator($input, [
            'displays' => ['present', 'array', 'max:100'],
            'displays.*.device_key' => ['required', 'string', 'max:120', 'regex:/\A[a-zA-Z0-9_.:-]+\z/'],
            'displays.*.existing_display_id' => ['nullable', 'integer', 'min:1'],
            'displays.*.manufacturer' => ['nullable', 'string', 'max:120'],
            'displays.*.model' => ['nullable', 'string', 'max:120'],
            'displays.*.serial' => ['nullable', 'string', 'max:120'],
            'displays.*.width' => ['nullable', 'integer', 'between:1,16000'],
            'displays.*.height' => ['nullable', 'integer', 'between:1,16000'],
            'displays.*.connected' => ['required', 'boolean'],
            'displays.*.internal_sensor' => ['nullable', 'boolean'],
        ])->validate();
        $keys = array_column($data['displays'], 'device_key');
        abort_unless(count($keys) === count(array_unique($keys)), 422, 'Duplicate device keys in one request.');
        $explicitIds = array_values(array_filter(array_column($data['displays'], 'existing_display_id')));
        abort_unless(count($explicitIds) === count(array_unique($explicitIds)), 422, 'Duplicate display targets in one request.');

        return DB::transaction(function () use ($agent, $data) {
            $this->lockCurrentAgent($agent);
            $mapped = [];
            foreach ($data['displays'] as $item) {
                $mapping = DB::table('operations_agent_display_mappings')
                    ->where('workstation_id', $agent->workstation_id)->where('device_key', $item['device_key'])->lockForUpdate()->first();
                if ($mapping) {
                    abort_if(isset($item['existing_display_id']) && (int) $item['existing_display_id'] !== (int) $mapping->display_id, 409, 'Device key is already bound to a different display.');
                    $displayId = (int) $mapping->display_id;
                    $this->requireOwnedDisplay($agent, $displayId);
                } elseif (isset($item['existing_display_id'])) {
                    $displayId = (int) $item['existing_display_id'];
                    $this->requireOwnedDisplay($agent, $displayId);
                    abort_if(DB::table('operations_agent_display_mappings')->where('display_id', $displayId)->exists(), 409, 'Display is already bound to a device key.');
                } else {
                    $sequence = DB::table('operations_id_sequences')->where('name', 'displays')->lockForUpdate()->first();
                    $displayId = max((int) $sequence->next_id, ((int) DB::table('displays')->max('id')) + 1);
                    DB::table('operations_id_sequences')->where('name', 'displays')->update(['next_id' => $displayId + 1]);
                    Display::create([
                        'id' => $displayId, 'workstation_id' => $agent->workstation_id,
                        'manufacturer' => $item['manufacturer'] ?? null, 'model' => $item['model'] ?? null,
                        'serial' => $item['serial'] ?? null, 'width' => $item['width'] ?? null,
                        'height' => $item['height'] ?? null, 'connected' => $item['connected'],
                        'active' => 1, 'app' => 'agent_v1', 'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
                if (!$mapping) {
                    DB::table('operations_agent_display_mappings')->insert([
                        'workstation_id' => $agent->workstation_id, 'device_key' => $item['device_key'],
                        'display_id' => $displayId, 'internal_sensor' => $item['internal_sensor'] ?? null,
                        'last_seen_at' => now(), 'created_at' => now(), 'updated_at' => now(),
                    ]);
                } else {
                    $mappingUpdate = ['last_seen_at' => now(), 'updated_at' => now()];
                    if (array_key_exists('internal_sensor', $item)) {
                        $mappingUpdate['internal_sensor'] = $item['internal_sensor'];
                    }
                    DB::table('operations_agent_display_mappings')->where('id', $mapping->id)->update($mappingUpdate);
                }
                $displayUpdate = ['connected' => $item['connected'], 'updated_at' => now()];
                foreach (['manufacturer', 'model', 'serial', 'width', 'height'] as $field) {
                    if (array_key_exists($field, $item)) {
                        $displayUpdate[$field] = $item[$field];
                    }
                }
                DB::table('displays')->where('id', $displayId)->update($displayUpdate);
                $mapped[] = ['device_key' => $item['device_key'], 'display_id' => $displayId];
            }
            return ['accepted' => true, 'mappings' => $mapped];
        });
    }

    private function lockCurrentAgent(object $agent): object
    {
        $workstation = DB::table('workstations')->where('id', $agent->workstation_id)->lockForUpdate()->first();
        $locked = DB::table('operations_agent_installations')->where('id', $agent->id)->lockForUpdate()->first();
        abort_unless($locked && !$locked->revoked_at && hash_equals((string) $locked->token_hash, (string) $agent->token_hash), 401, 'Agent credential changed or was revoked.');
        abort_unless($workstation && !$workstation->deleted_at && DB::table('workgroups as g')
            ->join('facilities as f', 'f.id', '=', 'g.facility_id')
            ->where('g.id', $workstation->workgroup_id)->where('f.id', $locked->facility_id)
            ->whereNull('g.deleted_at')->whereNull('f.deleted_at')->exists(), 401, 'Agent target is unavailable.');
        return $locked;
    }
}
