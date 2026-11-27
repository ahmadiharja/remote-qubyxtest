<?php

namespace App\Services\Operations;

use App\Models\Workstation;
use Carbon\CarbonImmutable;

/** Read-only projection of client preferences. Never treats configuration as measurement. */
final class NativeClientInformation
{
    public function forWorkstation(Workstation $workstation): array
    {
        $keys = ['appname', 'appversion', 'RunTaskMode', 'DataBaseSynchronizationInterval',
            'DataBaseSynchronizationInterval_LastTime', 'WhiteLevelMin', 'WhiteLevelMax'];
        $values = $workstation->preferences()->whereIn('name', $keys)->pluck('value', 'name');
        $timezone = $workstation->workgroup?->facility?->timezone ?: 'UTC';
        try { new \DateTimeZone($timezone); } catch (\Throwable) { $timezone = 'UTC'; }
        $date = static function ($value, bool $timestamp = false) use ($timezone): ?string {
            if ($value === null || $value === '') return null;
            try {
                if ($timestamp && (!ctype_digit((string) $value) || (int) $value <= 0 || (int) $value > 4102444800)) return null;
                $time = $timestamp ? CarbonImmutable::createFromTimestampUTC((int) $value) : CarbonImmutable::parse($value, 'UTC');
                return $time->setTimezone($timezone)->format('d M Y, H:i:s');
            } catch (\Throwable) { return null; }
        };
        $mode = trim((string) ($values['RunTaskMode'] ?? ''));
        $interval = $values['DataBaseSynchronizationInterval'] ?? null;
        $min = $values['WhiteLevelMin'] ?? null;
        $max = $values['WhiteLevelMax'] ?? null;
        $catalog = \Illuminate\Support\Facades\DB::table('settings_names')->where('workstation_id', $workstation->id)
            ->where('setting_name', 'taskName')->value('setting_value');
        $taskNames = json_decode((string) $catalog, true);
        $reportedTasks = is_array($taskNames) ? array_values(array_filter($taskNames, fn ($name) => is_string($name) && trim($name) !== '')) : [];
        $contact = $workstation->getRawOriginal('last_connected');
        $contactAge = null;
        try { if ($contact) $contactAge = CarbonImmutable::parse($contact, 'UTC')->diffForHumans(); } catch (\Throwable) {}
        return [
            'contactAge' => $contactAge,
            'reportedTasks' => $reportedTasks,
            'application' => $values['appname'] ?? null,
            'version' => $values['appversion'] ?? null,
            'runMode' => $mode === 'manual' ? 'Manual' : ($mode ?: null),
            'serverContact' => $date($workstation->getRawOriginal('last_connected')),
            'clientSync' => $date($values['DataBaseSynchronizationInterval_LastTime'] ?? null, true),
            'intervalMinutes' => ctype_digit((string) $interval) && (int) $interval > 0 && (int) $interval <= 10080 ? (int) $interval : null,
            'timezone' => $timezone,
            'luminanceLimits' => is_numeric($min) && is_numeric($max) && (float) $min >= 0 && (float) $max >= (float) $min
                ? ['min' => (string) $min, 'max' => (string) $max] : null,
        ];
    }
}
