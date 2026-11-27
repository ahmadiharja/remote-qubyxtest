<?php

namespace App\Support;

use RuntimeException;

final class DisplayHoursQuarantine
{
    /** Return true for new evidence, false for an identical previously stored row. */
    public static function retain(int $workstationId, int $displayId, array $issue): bool
    {
        $evidence = ['workstation_id' => $workstationId, 'display_id' => $displayId,
            'reason' => $issue['reason'], 'record' => $issue['record']];
        $encoded = json_encode($evidence, JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $hash = hash('sha256', $encoded);
        $dir = storage_path('app/sync-quarantine/display-hours/'.$workstationId);
        if (!is_dir($dir) && !@mkdir($dir, 0700, true) && !is_dir($dir)) {
            throw new RuntimeException('Cannot create display hours quarantine');
        }
        $path = $dir.'/'.$hash.'.json';
        if (is_file($path)) {
            $saved = json_decode((string) file_get_contents($path), true);
            if (($saved['evidence'] ?? null) !== $evidence) {
                throw new RuntimeException('Display hours quarantine verification failed');
            }
            return false;
        }
        // Bound abnormal clients; never acknowledge evidence we could not retain.
        if (count(glob($dir.'/*.json') ?: []) >= 1000) {
            throw new RuntimeException('Display hours quarantine limit reached');
        }
        $payload = json_encode(['observed_at_utc' => gmdate('c'), 'evidence' => $evidence],
            JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR);
        $temp = $dir.'/.'.bin2hex(random_bytes(12)).'.tmp';
        $stream = @fopen($temp, 'x+b');
        if (!$stream) throw new RuntimeException('Cannot retain display hours evidence');
        try {
            if (!@chmod($temp, 0600) || fwrite($stream, $payload) !== strlen($payload)
                || !fflush($stream) || (function_exists('fsync') && !fsync($stream))) {
                throw new RuntimeException('Cannot persist display hours evidence');
            }
            fclose($stream); $stream = null;
            if (!@rename($temp, $path)) throw new RuntimeException('Cannot publish display hours evidence');
        } finally {
            if (is_resource($stream)) fclose($stream);
            if (is_file($temp)) @unlink($temp);
        }
        return true;
    }
}
