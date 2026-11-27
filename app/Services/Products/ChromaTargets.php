<?php

namespace App\Services\Products;

use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/** Only the calibration targets observed in PerfectChroma's native PREFERENCES payload. */
final class ChromaTargets
{
    private const FIELDS = ['CalibrationType', 'Gamma', 'gamut_name', 'WhiteLevel', 'ColorTemperatureAdjustment'];
    private const CATALOG_FIELDS = ['CalibrationType', 'gamut_name', 'ColorTemperatureAdjustment'];

    public function snapshot(User $user, int $workstationId): array
    {
        $this->requireStation($user, $workstationId);
        $rows = DB::table('workstation_preferences')->where('workstation_id', $workstationId)
            ->whereIn('name', self::FIELDS)->get(['name', 'value', 'sync']);
        $values = [];
        foreach ($rows as $row) $values[$row->name] = $row->value;
        $options = $this->catalog($workstationId);
        $pending = $rows->contains(fn ($row) => !(bool) $row->sync);

        return [
            'values' => $values,
            'options' => $options,
            'delivery' => [
                'state' => $pending ? 'pending' : 'observed',
                'note' => $pending
                    ? 'Saved on the server. Select Sync Now in PerfectChroma; the client value has not yet been echoed back.'
                    : 'These values were last reported by the PerfectChroma client. A future calibration run is a separate action.',
            ],
        ];
    }

    public function update(User $user, int $workstationId, array $input): array
    {
        if (ChromaSyncPilot::isPilotAccount($user)) {
            $pilot = ChromaSyncPilot::forWebRequest($user, $workstationId);
            abort_unless($pilot?->allowsGammaTargets(), 403);
            return $this->updatePilotGamma($user, $workstationId, $input);
        }

        $extra = array_diff(array_keys($input), self::FIELDS);
        if ($extra) {
            throw ValidationException::withMessages(['targets' => 'Only supported PerfectChroma calibration targets may be changed.']);
        }
        $data = Validator::make($input, [
            'CalibrationType' => ['required', 'string', 'max:64'],
            'Gamma' => ['required', 'numeric', 'between:1,2.8'],
            'gamut_name' => ['required', 'string', 'max:64'],
            'WhiteLevel' => ['required', 'integer', 'between:50,1000'],
            'ColorTemperatureAdjustment' => ['required', 'string', 'max:20'],
        ])->validate();

        DB::transaction(function () use ($user, $workstationId, $data) {
            $this->requireStation($user, $workstationId, true);
            $options = $this->catalog($workstationId);
            foreach (self::CATALOG_FIELDS as $field) {
                // Custom gamut and white point need additional native payload fields.
                $allowed = array_diff(array_keys($options[$field] ?? []), ['custom', '20']);
                if (!in_array((string) $data[$field], array_map('strval', $allowed), true)) {
                    throw ValidationException::withMessages([$field => 'Select a supported option reported by this PerfectChroma client.']);
                }
            }
            $existing = DB::table('workstation_preferences')->where('workstation_id', $workstationId)
                ->whereIn('name', self::FIELDS)->lockForUpdate()->get(['id', 'name', 'value']);
            foreach (self::FIELDS as $field) {
                $matches = $existing->where('name', $field);
                if ($matches->count() > 1) {
                    throw ValidationException::withMessages([$field => 'Duplicate native settings need review before editing.']);
                }
                $value = (string) $data[$field];
                $row = $matches->first();
                if ($row && (string) $row->value === $value) continue;
                if ($row) {
                    DB::table('workstation_preferences')->where('id', $row->id)
                        ->update(['value' => $value, 'sync' => 0, 'updated_at' => now()]);
                } else {
                    DB::table('workstation_preferences')->insert([
                        'workstation_id' => $workstationId, 'name' => $field, 'value' => $value,
                        'sync' => 0, 'created_at' => now(), 'updated_at' => now(),
                    ]);
                }
            }
        }, 3);

        return $this->snapshot($user, $workstationId);
    }

    private function updatePilotGamma(User $user, int $workstationId, array $input): array
    {
        if (array_diff(array_keys($input), ['Gamma'])) {
            throw ValidationException::withMessages(['targets' => 'Only Gamma can be changed in this pilot.']);
        }
        $data = Validator::make($input, ['Gamma' => ['required', 'numeric', 'between:1,2.8']])->validate();

        DB::transaction(function () use ($user, $workstationId, $data) {
            $this->requireStation($user, $workstationId, true);
            $rows = DB::table('workstation_preferences')->where('workstation_id', $workstationId)
                ->whereIn('name', ['CalibrationType', 'Gamma'])->lockForUpdate()->get()->groupBy('name');
            $curve = $rows->get('CalibrationType', collect());
            $gamma = $rows->get('Gamma', collect());
            if ($curve->count() !== 1 || $gamma->count() !== 1 || $curve->first()->value !== 'Gamma'
                || !(bool) $curve->first()->sync || !is_numeric($gamma->first()->value)) {
                throw ValidationException::withMessages(['Gamma' => 'The workstation must report an active Gamma response curve first.']);
            }
            $current = $gamma->first();
            if ((float) $current->value !== (float) $data['Gamma']) {
                abort_unless((bool) $current->sync, 409, 'Wait for the current Gamma value to be reported before editing it.');
                DB::table('workstation_preferences')->where('id', $current->id)
                    ->update(['value' => (string) $data['Gamma'], 'sync' => 0, 'updated_at' => now()]);
            }
        }, 3);

        return $this->snapshot($user, $workstationId) + ['pilotGammaOnly' => true];
    }

    private function requireStation(User $user, int $workstationId, bool $lock = false): object
    {
        $query = DB::table('workstations as w')->join('workgroups as g', 'g.id', '=', 'w.workgroup_id')
            ->join('facilities as f', 'f.id', '=', 'g.facility_id')
            ->where('w.id', $workstationId)->where('g.facility_id', (int) $user->facility_id)
            ->whereNull('w.deleted_at')->whereNull('g.deleted_at')->whereNull('f.deleted_at')
            ->whereRaw('LOWER(TRIM(w.app)) = ?', ['perfectchroma']);
        // Lock the workstation before changing native preferences, matching the sync path.
        if ($lock) $query->lockForUpdate();
        $station = $query->first(['w.id']);
        abort_unless($station, 404);
        return $station;
    }

    private function catalog(int $workstationId): array
    {
        $catalog = [];
        $rows = DB::table('settings_names')->where('workstation_id', $workstationId)
            ->whereIn('setting_name', self::CATALOG_FIELDS)->get(['setting_name', 'setting_value']);
        foreach ($rows as $row) {
            $decoded = json_decode((string) $row->setting_value, true);
            if (is_array($decoded)) {
                $catalog[$row->setting_name] = array_filter($decoded, fn ($label, $key) =>
                    !in_array((string) $key, ['custom', '20'], true) && is_scalar($label), ARRAY_FILTER_USE_BOTH);
            }
        }
        return $catalog;
    }
}
