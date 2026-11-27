<?php

namespace App\Services\Operations;

use App\Models\Workstation;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** Converts bounded policy fields to the existing PerfectLum workstation preference names. */
final class NativePolicyMapper
{
    public const SCHEMA = 'perfectlum-native-v1';
    public const KINDS = ['calibration', 'qa'];

    public function validateDefinition(string $kind, array $settings, array $schedule): array
    {
        abort_unless(in_array($kind, self::KINDS, true), 422);
        if ($kind === 'qa') {
            $data = validator(['settings' => $settings], [
                'settings.regulation' => ['required', 'string', 'max:100'],
                'settings.classification' => ['required', 'string', 'max:100'],
                'settings.body_region' => ['nullable', 'string', 'max:120'],
                'settings.auto_daily_tests' => ['required', 'boolean'],
            ])->validate();
            return ['schema' => self::SCHEMA, 'settings' => [
                'regulation' => trim($data['settings']['regulation']),
                'classification' => trim($data['settings']['classification']),
                'body_region' => trim($data['settings']['body_region'] ?? ''),
                'auto_daily_tests' => (bool) $data['settings']['auto_daily_tests'],
            ], 'schedule' => ['type' => 'client_generated']];
        }

        $data = validator(['settings' => $settings, 'schedule' => $schedule], [
            'settings.response' => ['required', 'string', 'max:80'],
            'settings.gamma' => ['required_if:settings.response,Gamma', 'nullable', 'numeric', 'between:1,2.8'],
            'settings.gamut' => ['required', 'string', 'max:80'],
            'settings.icc' => ['required', 'boolean'],
            'settings.white_mode' => ['required', 'in:native,target'],
            'settings.white_value' => ['required_if:settings.white_mode,target', 'nullable', 'numeric', 'between:1,10000'],
            'settings.black_mode' => ['required', 'in:native,target'],
            'settings.black_value' => ['required_if:settings.black_mode,target', 'nullable', 'numeric', 'between:0,100'],
            'settings.temperature_mode' => ['required', 'in:native,preset,custom'],
            'settings.temperature_choice' => ['required_if:settings.temperature_mode,preset', 'nullable', 'string', 'max:20'],
            'settings.custom_kelvin' => ['required_if:settings.temperature_mode,custom', 'nullable', 'integer', 'between:4000,12000'],
            'settings.template_origin' => ['nullable', 'in:custom,dicom_gray,dicom_d65,cie_l_d65'],
            'schedule.type' => ['required', 'in:none,once,daily,weekly,monthly,quarterly,semiannual,annual'],
            'schedule.start_date' => ['required_unless:schedule.type,none', 'nullable', 'date_format:Y-m-d'],
            'schedule.start_time' => ['required_unless:schedule.type,none', 'nullable', 'date_format:H:i'],
            'schedule.day_of_week' => ['nullable', 'integer', 'between:1,7'],
            'schedule.day_of_month' => ['nullable', 'integer', 'between:1,31'],
        ])->validate();
        $s = $data['settings'];
        if ($s['response'] === 'Gamma' && !isset($s['gamma'])) {
            throw ValidationException::withMessages(['settings.gamma' => 'Gamma is required for Gamma response.']);
        }
        if ($s['white_mode'] === 'target' && $s['black_mode'] === 'target' && (float) $s['black_value'] >= (float) $s['white_value']) {
            throw ValidationException::withMessages(['settings.black_value' => 'Minimum luminance must be lower than maximum luminance.']);
        }
        $normalized = [
            'response' => $s['response'], 'gamma' => isset($s['gamma']) ? (float) $s['gamma'] : null,
            'gamut' => $s['gamut'], 'icc' => (bool) $s['icc'],
            'white_mode' => $s['white_mode'], 'white_value' => $s['white_mode'] === 'target' ? (float) $s['white_value'] : null,
            'black_mode' => $s['black_mode'], 'black_value' => $s['black_mode'] === 'target' ? (float) $s['black_value'] : null,
            'temperature_mode' => $s['temperature_mode'],
            'temperature_choice' => $s['temperature_mode'] === 'preset' ? (string) $s['temperature_choice'] : null,
            'custom_kelvin' => $s['temperature_mode'] === 'custom' ? (int) $s['custom_kelvin'] : null,
            'template_origin' => $s['template_origin'] ?? 'custom',
        ];
        $plan = ['type' => $data['schedule']['type']];
        if ($plan['type'] !== 'none') {
            $plan['start_date'] = $data['schedule']['start_date'];
            $plan['start_time'] = $data['schedule']['start_time'];
            $start = \Carbon\CarbonImmutable::createFromFormat('!Y-m-d', $plan['start_date'], 'UTC');
            if ($plan['type'] === 'weekly') $plan['day_of_week'] = (int) ($data['schedule']['day_of_week'] ?? $start->dayOfWeekIso);
            if ($plan['type'] === 'monthly') $plan['day_of_month'] = (int) ($data['schedule']['day_of_month'] ?? $start->day);
        }
        return ['schema' => self::SCHEMA, 'settings' => $normalized, 'schedule' => $plan];
    }

    public function catalogs(Workstation $workstation): array
    {
        $rows = DB::table('settings_names')->where('workstation_id', $workstation->id)
            ->get(['setting_name', 'setting_value']);
        $catalogs = [];
        foreach ($rows as $row) {
            if (array_key_exists($row->setting_name, $catalogs)) {
                $catalogs[$row->setting_name] = null; // Ambiguous catalogs cannot authorize a write.
                continue;
            }
            $values = json_decode((string) $row->setting_value, true);
            $catalogs[$row->setting_name] = is_array($values) && !array_is_list($values) ? $values : null;
        }
        return $catalogs;
    }

    /** @return array{ok:bool,bundle?:array,reason?:string} */
    public function forWorkstation(Workstation $workstation, string $kind, array $definition): array
    {
        if (($definition['schema'] ?? null) !== self::SCHEMA || !in_array($kind, self::KINDS, true)) {
            return ['ok' => false, 'reason' => 'This is not a configured native PerfectLum policy.'];
        }
        $s = $definition['settings'] ?? [];
        $catalogs = $this->catalogs($workstation);
        $require = function (string $catalog, string $key) use ($catalogs): ?string {
            if (!isset($catalogs[$catalog]) || !$catalogs[$catalog]) {
                return "Connect PerfectLum to load available settings ($catalog).";
            }
            return array_key_exists($key, $catalogs[$catalog]) ? null : "This workstation does not offer $catalog value '$key'.";
        };
        if ($kind === 'qa') {
            $regulation = (string) ($s['regulation'] ?? '');
            $class = (string) ($s['classification'] ?? '');
            if ($error = $require('UsedRegulation', $regulation)) return ['ok' => false, 'reason' => $error];
            if ($error = $require($regulation, $class)) return ['ok' => false, 'reason' => $error];
            $body = (string) ($s['body_region'] ?? '');
            if ($body !== '' && $regulation !== 'DIN 6868-157') {
                return ['ok' => false, 'reason' => 'Body region is supported only with DIN 6868-157.'];
            }
            if ($body !== '') {
                $known = DB::table('workstation_preferences')->where('workstation_id', $workstation->id)->where('name', 'bodyRegion')->pluck('value')->unique();
                if ($known->count() !== 1 || (string) $known->first() !== $body) {
                    return ['ok' => false, 'reason' => 'Body region encoding is not confirmed for this workstation. Keep its current value or leave it blank.'];
                }
            }
            return ['ok' => true, 'bundle' => [
                'UsedRegulation' => $regulation,
                'UsedClassification' => $class,
                // LastScheduling markers describe work the PC actually generated.
                // Writing them here can suppress the client's regulation refresh.
                // Blank means keep the PC's value; 4.1.27 omits empty optional fields.
                ...($body !== '' ? ['bodyRegion' => $body] : []),
                'AutoDailyTests' => !empty($s['auto_daily_tests']) ? '1' : '0',
            ]];
        }

        foreach (['CalibrationPresents' => '1', 'CalibrationType' => (string) ($s['response'] ?? ''), 'gamut_name' => (string) ($s['gamut'] ?? '')] as $catalog => $key) {
            if ($error = $require($catalog, $key)) return ['ok' => false, 'reason' => $error];
        }
        $bundle = [
            'CalibrationPresents' => '1', 'CalibrationType' => (string) $s['response'],
            'gamut_name' => (string) $s['gamut'],
            'AdjustGamut' => $s['gamut'] === 'native' ? 'false' : 'true',
            'CreateICCICMProfile' => !empty($s['icc']) ? 'true' : 'false',
            'SetWhiteLevel' => $s['white_mode'] === 'target' ? 'true' : 'false',
            'SetBlackLevel' => $s['black_mode'] === 'target' ? 'true' : 'false',
        ];
        if ($s['response'] === 'Gamma') $bundle['Gamma'] = (string) $s['gamma'];
        if ($s['white_mode'] === 'target') $bundle['WhiteLevel'] = (string) $s['white_value'];
        if ($s['black_mode'] === 'target') $bundle['BlackLevel'] = (string) $s['black_value'];
        // The 4.1.27 UI also reports Native/Custom through selected-value fields.
        // Keep both representations consistent; delivery still requires a matching echo.
        // Own a selector only when this PerfectLum client has actually reported
        // it; do not replace its *_u_extcombo option-history list or invent keys
        // for an older client that does not expose this representation.
        if (strtolower(trim((string) $workstation->app)) === 'perfectlum') {
            $selectors = DB::table('workstation_preferences')->where('workstation_id', $workstation->id)
                ->whereIn('name', ['WhiteLevel_u', 'BlackLevel_u'])->get()->groupBy('name');
            foreach (['WhiteLevel' => 'white', 'BlackLevel' => 'black'] as $name => $mode) {
                $rows = $selectors[$name.'_u'] ?? collect();
                if ($rows->count() > 1) return ['ok' => false, 'reason' => 'Duplicate native selector '.$name.'_u'];
                if ($rows->count() === 1) $bundle[$name.'_u'] = $s[$mode.'_mode'] === 'target' ? (string) $s[$mode.'_value'] : 'native';
            }
        }
        $mode = $s['temperature_mode'];
        if ($mode === 'native') {
            $bundle['AdjustColorTemperature'] = 'false';
            // Disabling color preserves the dormant numeric native target.
        } else {
            $choice = $mode === 'custom' ? '20' : (string) ($s['temperature_choice'] ?? '');
            if ($error = $require('ColorTemperatureAdjustment', $choice)) return ['ok' => false, 'reason' => $error];
            $kelvin = $mode === 'custom' ? (int) $s['custom_kelvin'] : (['0' => 5001, '1' => 5501, '2' => 6502, '3' => 7504, '4' => 9297][$choice] ?? null);
            if (!$kelvin) return ['ok' => false, 'reason' => 'Temperature preset mapping is not confirmed.'];
            [$x, $y] = $this->temperatureXy($kelvin);
            $bundle += [
                'AdjustColorTemperature' => 'true', 'ColorTemperatureAdjustment' => $mode === 'custom' ? (string) $kelvin : $choice,
                'ColorTemperature' => (string) $kelvin,
            ];
        }
        if ($mode !== 'native' && $mode !== 'custom') { $bundle['ColorX'] = (string) $x; $bundle['ColorY'] = (string) $y; }
        ksort($bundle);
        return ['ok' => true, 'bundle' => $bundle];
    }

    private function temperatureXy(int $kelvin): array
    {
        $t = (float) $kelvin;
        $x = $t <= 7000
            ? -4.6070e9 / ($t ** 3) + 2.9678e6 / ($t ** 2) + 99.11 / $t + 0.244063
            : -2.0064e9 / ($t ** 3) + 1.9018e6 / ($t ** 2) + 247.48 / $t + 0.237040;
        $y = -3 * $x * $x + 2.87 * $x - 0.275;
        return [round($x, 6), round($y, 6)];
    }
}
