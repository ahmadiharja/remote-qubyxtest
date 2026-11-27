<?php

namespace App\Support;

use App\Models\Workstation;

final class PerfectLumStagingControls
{
    public static function permits(Workstation $station): bool
    {
        return IntegrationSafety::permitsWorkstation((int) $station->id)
            || self::cutoff($station) !== null;
    }

    public static function cutoff(Workstation $station): ?string
    {
        if (IntegrationSafety::permitsWorkstation((int) $station->id) || $station->deleted_at
            || strcasecmp(trim((string) $station->app), 'PerfectLum') !== 0) {
            return null;
        }

        return IntegrationSafety::perfectLumSyncOpenedAt();
    }
}
