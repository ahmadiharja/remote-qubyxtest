<?php

namespace App\Services;

final class LuminanceAssessment
{
    public static function measurement(array $history): ?array
    {
        foreach (($history['steps'] ?? []) as $step) {
            foreach (($step['scores'] ?? []) as $score) {
                if (strcasecmp(trim((string) ($score['name'] ?? '')), 'Result Max Luminance') !== 0) {
                    continue;
                }
                $target = self::cdValue($score['limit'] ?? null);
                $measured = self::cdValue($score['measured'] ?? null);
                // The numeric white level retains more precision than the formatted score.
                foreach (($history['levels'] ?? []) as $level) {
                    if (($level['name'] ?? '') === 'white' && is_numeric($level['level'] ?? null)) {
                        $measured = (float) $level['level'];
                    }
                }
                if ($target === null || $target <= 0 || $measured === null || $measured < 0) {
                    return null;
                }
                return ['target' => $target, 'measured' => $measured,
                    'absolute' => abs($measured - $target),
                    'percent' => 100 * abs($measured - $target) / $target];
            }
        }
        return null;
    }

    private static function cdValue($value): ?float
    {
        $text = html_entity_decode(strip_tags((string) $value), ENT_QUOTES | ENT_HTML5, 'UTF-8');
        // Do not infer units, native targets or values from another display/workstation.
        if (!preg_match('~^\s*([0-9]+(?:\.[0-9]+)?)\s*cd/m(?:2|²)~iu', $text, $match)) {
            return null;
        }
        return (float) $match[1];
    }

    public static function assess(array $history, ?object $settings): array
    {
        if (!$settings || $settings->luminance_limit === null) {
            return ['state' => 'disabled', 'status' => null];
        }
        $measurement = self::measurement($history);
        if (!$measurement) {
            return ['state' => 'unavailable', 'status' => null,
                'reason' => 'The report has no valid numeric luminance target and measurement.'];
        }
        $unit = $settings->luminance_unit;
        $value = $measurement[$unit === 'percent' ? 'percent' : 'absolute'];
        return $measurement + ['state' => 'evaluated', 'status' => $value <= (float) $settings->luminance_limit + 0.000001 ? 1 : 2,
            'value' => $value, 'limit' => (float) $settings->luminance_limit, 'unit' => $unit];
    }
}
