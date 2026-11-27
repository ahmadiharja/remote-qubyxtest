<?php

namespace App\Services\Operations;

/** Small shared invalidation markers. No table scans or database locks. */
final class LiveRevision
{
    public function stamp(?int $facilityId): ?string
    {
        if (!config('live_refresh.enabled')) return null;
        $directory = $this->directory();
        $paths = [$directory.'/global'];
        if ($facilityId && $facilityId > 0) $paths[] = $directory.'/'.$facilityId;
        else foreach (glob($directory.'/*') ?: [] as $path) {
            if (ctype_digit(basename($path))) $paths[] = $path;
        }
        sort($paths, SORT_STRING);
        $parts = [];
        foreach ($paths as $path) {
            $value = '0';
            if (is_file($path) && ($handle = @fopen($path, 'rb'))) {
                if (@flock($handle, LOCK_SH)) { $value = stream_get_contents($handle) ?: '0'; flock($handle, LOCK_UN); }
                fclose($handle);
            }
            $parts[] = basename($path).':'.$value;
        }
        return hash('sha256', implode('|', $parts));
    }

    public function cached(string $key, ?string $stamp): mixed
    {
        $entry = \Illuminate\Support\Facades\Cache::get($key);
        if ($stamp === null) {
            // Disabling the feature must also accept the short-lived cache written while enabled.
            return is_array($entry) && isset($entry['_live_stamp']) && array_key_exists('value', $entry) ? $entry['value'] : $entry;
        }
        return is_array($entry) && ($entry['_live_stamp'] ?? null) === $stamp ? $entry['value'] : null;
    }

    public function cache(string $key, mixed $value, ?string $stamp): void
    {
        \Illuminate\Support\Facades\Cache::put($key, $stamp === null ? $value : ['_live_stamp'=>$stamp,'value'=>$value], 20);
    }

    public function remember(string $key, ?int $facilityId, \Closure $load): mixed
    {
        // Capture before reading data: an older, slow query must not overwrite a newer cache version.
        $stamp = $this->stamp($facilityId);
        $value = $this->cached($key, $stamp);
        if ($value !== null) return $value;
        $value = $load();
        $this->cache($key, $value, $stamp);
        return $value;
    }
    private function directory(): string
    {
        return storage_path('framework/cache/live-revisions/'.substr(hash('sha256', (string) config('app.url')), 0, 16));
    }

    public function touch(?int $facilityId): bool
    {
        if (!config('live_refresh.enabled')) return false;
        try {
            $directory = $this->directory();
            if (!is_dir($directory) && !@mkdir($directory, 0700, true) && !is_dir($directory)) return false;
            $path = $directory.'/'.($facilityId && $facilityId > 0 ? $facilityId : 'global');
            // Publish atomically. Concurrent syncs may coalesce; the token is not an ordering timestamp.
            $temporary = $path.'.'.bin2hex(random_bytes(8)).'.tmp';
            if (@file_put_contents($temporary, bin2hex(random_bytes(16))) !== 32) {
                @unlink($temporary);
                return false;
            }
            @chmod($temporary, 0600);
            if (!@rename($temporary, $path)) {
                // Windows cannot always replace an existing destination with rename().
                // Keep the tiny local fallback coherent for readers as well.
                if (PHP_OS_FAMILY !== 'Windows' || !($handle = @fopen($path, 'c+b'))) { @unlink($temporary); return false; }
                $ok = false;
                if (flock($handle, LOCK_EX)) {
                    $ok = fwrite($handle, (string) file_get_contents($temporary)) === 32;
                    if ($ok) { ftruncate($handle, 32); fflush($handle); }
                    flock($handle, LOCK_UN);
                }
                fclose($handle); @unlink($temporary);
                return $ok;
            }
            return true;
        } catch (\Throwable) {
            // A cache/filesystem problem must never reject an accepted desktop sync.
            return false;
        }
    }

    public function snapshot(ScopeAccess $scope): array
    {
        $scope->authorizeRead();
        $user = $scope->user();
        $super = $scope->isSuper();
        $scopeKey = hash_hmac('sha256', implode(':', [$user->id, $user->facility_id, $user->role, $super ? 'all' : 'facility']), (string) config('app.key'));
        return ['scope' => $scopeKey, 'revision' => $this->stamp($super ? null : (int) $user->facility_id),
            // Connectivity and due-state can age without another sync. Only time-sensitive views use this.
            'clock' => (int) floor(time() / 300)];
    }
}
