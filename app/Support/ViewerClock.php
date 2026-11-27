<?php
namespace App\Support;

use App\Models\User;
use App\Services\SyncAlertService;
use Carbon\Carbon;
use Illuminate\Http\Request;

/** Web presentation only. Never use this clock to calculate a device's schedule. */
class ViewerClock
{
    public static function timezone(string $fallback = 'UTC'): string
    {
        $request = app('request');
        try { new \DateTimeZone($fallback); } catch (\Throwable $e) { $fallback = 'UTC'; }
        if (!$request instanceof Request || !$request->hasSession()) return $fallback;
        $userId = (int) $request->session()->get('id', 0);
        if ($userId <= 0) return $fallback;
        $cacheKey = 'qbx.viewer_timezone.'.$userId;
        if ($request->attributes->has($cacheKey)) return $request->attributes->get($cacheKey);
        $zone = $userId ? User::with('facility')->find($userId)?->facility?->timezone : null;
        try { new \DateTimeZone($zone ?: 'UTC'); } catch (\Throwable $e) { $zone = 'UTC'; }
        $zone = $zone ?: 'UTC';
        $request->attributes->set($cacheKey, $zone);
        return $zone;
    }

    public static function historyTimestamp($record, string $sourceTimezone): int
    {
        $header = $record instanceof \Illuminate\Database\Eloquent\Model
            ? $record->getRawOriginal('header') : ($record->header ?? null);
        if (is_string($header)) $header = json_decode($header, true);
        // Reuse Olorin's verified legacy wall-clock decoder; never rewrite reports.
        return SyncAlertService::eventTime(['time'=>$record->time ?? 0, 'header'=>is_array($header) ? $header : []], $sourceTimezone);
    }

    public static function historyAt($record, string $sourceTimezone): Carbon
    {
        return Carbon::createFromTimestampUTC(self::historyTimestamp($record, $sourceTimezone))
            ->setTimezone(self::timezone($sourceTimezone));
    }
}
