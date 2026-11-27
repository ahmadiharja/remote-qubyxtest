<?php

namespace App\Support;

use Illuminate\Validation\ValidationException;

/** Editor representations are separate from the native client's option-history preferences. */
final class CalibrationSettings
{
    public static function boolean($value): bool
    {
        return in_array(strtolower(trim((string) $value)), ['true', '1', 'yes', 'on'], true);
    }

    public static function editorData(array $data): array
    {
        foreach (['WhiteLevel', 'BlackLevel'] as $name) {
            $flag = $name === 'WhiteLevel' ? 'SetWhiteLevel' : 'SetBlackLevel';
            $value = trim((string) ($data[$name] ?? ''));
            // NULL is unknown, not an instruction to choose Native or a numeric default.
            $selected = $value;
            if ($value !== '' && array_key_exists($flag, $data) && !self::boolean($data[$flag])) {
                $selected = 'native';
            }
            $data[$name.'_u_extcombo'] = $selected;
            $data[$name.'_u_input'] = '';
        }
        $color = trim((string) ($data['ColorTemperatureAdjustment'] ?? ''));
        if (array_key_exists('AdjustColorTemperature', $data) && !self::boolean($data['AdjustColorTemperature'])) {
            $data['ColorTemperatureAdjustment'] = 'native';
            $data['ColorTemperatureAdjustment_ext'] = '';
        } elseif ($color === '20' || (is_numeric($color) && (float) $color > 4)) {
            $data['ColorTemperatureAdjustment'] = '20';
            $data['ColorTemperatureAdjustment_ext'] = $color === '20'
                ? ($data['ColorTemperature'] ?? '') : $color;
        } else {
            $data['ColorTemperatureAdjustment_ext'] = '';
        }
        return $data;
    }

    public static function editorOptions(array $options, array $data): array
    {
        $decode = static function ($raw): array {
            $result = is_array($raw) ? $raw : json_decode((string) $raw, true);
            if (!is_array($result)) return [];
            return array_filter($result, static fn ($label, $key) => is_scalar($label)
                && trim((string) $key) !== '' && trim((string) $label) !== '', ARRAY_FILTER_USE_BOTH);
        };
        // These native PerfectLum keys are stable across supported client builds.
        // Missing option metadata is not a capability or permission restriction.
        if (stripos((string) ($data['appname'] ?? ''), 'chroma') === false) {
            foreach ([
                'CalibrationPresents' => ['1'=>'Custom','2'=>'DICOM Gray','3'=>'DICOM + D65','4'=>'CIE L* + D65'],
                'CalibrationType' => ['DICOM'=>'DICOM','Gamma'=>'Gamma (1.0 to 2.8)','CIE L*'=>'CIE L*','REC709'=>'BT.709 / BT.2020','BT1886'=>'BT.1886'],
                'gamut_name' => ['native'=>'Native','custom'=>'Custom'],
            ] as $key => $fallback) {
                $options[$key] = json_encode(array_replace($fallback, $decode($options[$key] ?? null)), JSON_UNESCAPED_UNICODE);
            }
        }
        foreach (['WhiteLevel', 'BlackLevel'] as $name) {
            $key = $name.'_u_extcombo';
            $values = $decode($options[$key] ?? null);
            $current = trim((string) ($data[$name] ?? ''));
            if ($current !== '' && is_numeric($current) && !isset($values[$current])) $values[$current] = $current;
            $values['custom'] = 'Custom';
            $values['native'] = 'Native';
            $options[$key] = json_encode($values, JSON_UNESCAPED_UNICODE);
        }
        $colors = array_replace(['0'=>'CIE D50','1'=>'CIE D55','2'=>'CIE D65','3'=>'CIE D75','4'=>'CIE P93'], $decode($options['ColorTemperatureAdjustment'] ?? null));
        foreach ($decode($options['ColorTemperatureAdjustment_extcombo'] ?? null) as $key => $label) {
            if (is_numeric($key) && (float) $key > 4 && (string) $key !== '20') $colors[$key] = $label;
        }
        unset($colors['custom']);
        $colors['20'] = 'Custom';
        $colors['native'] = 'No color (Native)';
        $options['ColorTemperatureAdjustment'] = json_encode($colors, JSON_UNESCAPED_UNICODE);
        $options['ColorTemperatureAdjustment_extcombo'] = $options['ColorTemperatureAdjustment'];
        return $options;
    }

    public static function changes(array $input, array $stored): array
    {
        $changes = [];
        $error = static function (string $field, string $message): void {
            throw ValidationException::withMessages([$field => $message]);
        };
        foreach (['CalibrationPresents', 'CalibrationType', 'Gamma', 'gamut_name'] as $key) {
            if (!array_key_exists($key, $input)) continue;
            $value = $input[$key];
            if (!is_scalar($value) && $value !== null) $error($key, 'Invalid calibration value.');
            $value = trim((string) $value);
            if ($value === (string) ($stored[$key] ?? '')) continue;
            if ($value === '') {
                if ((string) ($stored[$key] ?? '') === '' || $key === 'Gamma') continue;
                $error($key, 'Select a value before saving calibration settings.');
            }
            if ($key === 'CalibrationPresents' && !in_array($value, ['1','2','3','4'], true)) $error($key, 'Invalid calibration preset.');
            if ($key === 'Gamma' && (!is_numeric($value) || !is_finite((float) $value) || (float) $value < 1 || (float) $value > 2.8)) $error($key, 'Gamma must be between 1.0 and 2.8.');
            $changes[$key] = $value;
        }
        if (array_key_exists('CreateICCICMProfile', $input)) {
            $changes['CreateICCICMProfile'] = self::validatedBoolean($input['CreateICCICMProfile'], 'CreateICCICMProfile');
        }
        foreach (['WhiteLevel', 'BlackLevel'] as $name) {
            $flag = $name === 'WhiteLevel' ? 'SetWhiteLevel' : 'SetBlackLevel';
            $hasValue = array_key_exists($name, $input);
            $hasFlag = array_key_exists($flag, $input);
            if (!$hasValue && !$hasFlag) continue;
            if ($hasFlag) $changes[$flag] = self::validatedBoolean($input[$flag], $flag);
            if (!$hasValue) {
                if (($changes[$flag] ?? '') === 'true' && !is_numeric($stored[$name] ?? null)) $error($name, 'Enter a numeric luminance target before enabling it.');
                continue;
            }
            if (!is_scalar($input[$name]) && $input[$name] !== null) $error($name, 'Invalid luminance target.');
            $value = trim((string) $input[$name]);
            if (strtolower($value) === 'native') {
                $changes[$flag] = 'false';
                continue; // Native disables adjustment; retain the client's numeric target.
            }
            if ($value === '' && (string) ($stored[$name] ?? '') === '' && !$hasFlag) continue;
            if ($value === '' && (string) ($stored[$name] ?? '') === '' && ($changes[$flag] ?? '') === (self::boolean($stored[$flag] ?? '') ? 'true' : 'false')) continue;
            if ($value === '' || !is_numeric($value) || !is_finite((float) $value) || (float) $value < 0 || ($name === 'WhiteLevel' && (float) $value <= 0)) {
                $error($name, 'Enter a valid numeric luminance target, or select Native.');
            }
            $changes[$name] = $value;
        }
        if (array_key_exists('ColorTemperatureAdjustment', $input)) {
            $selection = $input['ColorTemperatureAdjustment'];
            if (!is_scalar($selection) && $selection !== null) $error('ColorTemperatureAdjustment', 'Invalid color temperature.');
            $selection = trim((string) $selection);
            if ($selection === '' && (string) ($stored['ColorTemperatureAdjustment'] ?? '') === '') {
                // An existing unknown target stays unknown until the operator explicitly sets it.
            } elseif ($selection === 'native') {
                $changes['AdjustColorTemperature'] = 'false';
            } else {
                $presets = ['0'=>'5001','1'=>'5501','2'=>'6502','3'=>'7504','4'=>'9297'];
                $custom = $selection === '20' || $selection === 'custom' || (is_numeric($selection) && (float) $selection > 4);
                $kelvin = $custom ? (($selection === '20' || $selection === 'custom') ? ($input['ColorTemperatureAdjustment_ext'] ?? null) : $selection) : ($presets[$selection] ?? null);
                if (!is_scalar($kelvin) || !is_numeric($kelvin) || !is_finite((float) $kelvin) || (float) $kelvin < 1000 || (float) $kelvin > 25000) {
                    $error('ColorTemperatureAdjustment_ext', 'Enter a color temperature between 1000 and 25000 K, or select No color (Native).');
                }
                $changes['AdjustColorTemperature'] = 'true';
                // Code 20 is an editor sentinel; native saved selections use the Kelvin value.
                // Preserve an unchanged legacy sentinel without queueing a gratuitous update.
                $legacyUnchanged = (string) ($stored['ColorTemperatureAdjustment'] ?? '') === '20'
                    && self::boolean($stored['AdjustColorTemperature'] ?? '')
                    && (string) ($stored['ColorTemperature'] ?? '') === trim((string) $kelvin);
                $changes['ColorTemperatureAdjustment'] = $custom
                    ? ($legacyUnchanged ? '20' : trim((string) $kelvin)) : $selection;
                $changes['ColorTemperature'] = trim((string) $kelvin);
            }
        }
        return array_filter($changes, static fn ($value, $key) => (string) ($stored[$key] ?? '') !== (string) $value, ARRAY_FILTER_USE_BOTH);
    }

    private static function validatedBoolean($value, string $field): string
    {
        if (is_bool($value)) return $value ? 'true' : 'false';
        if (!is_scalar($value) || !in_array(strtolower(trim((string) $value)), ['true','false','1','0','yes','no','on','off'], true)) {
            throw ValidationException::withMessages([$field => 'Invalid calibration switch value.']);
        }
        return self::boolean($value) ? 'true' : 'false';
    }
}
