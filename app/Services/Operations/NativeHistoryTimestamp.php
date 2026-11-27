<?php

namespace App\Services\Operations;

use DateTimeImmutable;
use DateTimeZone;

class NativeHistoryTimestamp
{
    /**
     * Verified native builds serialize some local clock fields as a UTC epoch.
     * Use a dated report or a verified build's wire contract. A report that
     * confirms UTC, an unknown undated client, or ambiguous DST stays untouched.
     */
    public function resolve(array $history, ?string $timezone, ?string $clientVersion = null): array
    {
        $raw = (int) ($history['time'] ?? 0);
        $result = [
            'client_timestamp' => $raw,
            'timestamp' => $raw,
            'timezone' => $timezone,
            'encoding' => 'unchanged',
            'reason' => 'insufficient_evidence',
        ];
        if ($raw <= 0 || !$timezone) return $result;

        try {
            $zone = new DateTimeZone($timezone);
        } catch (\Exception $e) {
            $result['reason'] = 'invalid_timezone';
            return $result;
        }

        $header = $history['header']['elements'] ?? [];
        if (!is_array($header)) return $result;
        $version = trim((string) ($header['Software Version'] ?? ''));
        $wireVersion = trim((string) $clientVersion);
        // The observed 4.1.27 pattern has no dated header: wire 1793481360
        // corresponds to SQLite runtime 1793456160 in Asia/Jakarta. Limit this
        // undated contract to that exact build and native pattern identity.
        $verifiedModernPattern = $wireVersion === '4.1.27.b2610270_feature_auto-update'
            && (int) ($history['type'] ?? 0) === 41
            && strcasecmp(trim((string) ($history['name'] ?? '')), 'Display Test Pattern') === 0;
        $knownWireEncoding = $verifiedModernPattern
            || in_array($wireVersion, ['4.1.20.r2610123', '4.1.22.r2610160'], true);
        if ($version === '' && $knownWireEncoding) $version = 'PerfectLum '.$wireVersion;
        $isLum = (bool) preg_match('/^PerfectLum 4\.1\.(?:20|22)(?:\.r\d+)?$/i', $version)
            || $version === 'PerfectLum 4.1.27.b2610270_feature_auto-update';
        // PerfectChroma reports from the observed native client also carry a
        // local wall-clock date. Only correct their epoch when that date itself
        // corroborates the encoding; never infer it from a product label alone.
        $isChroma = (bool) preg_match('/^PerfectChroma(?:\s|$)/i', $version);
        if (!$isLum && !$isChroma) return $result;
        $reported = trim((string) ($header['Date Report Created'] ?? ''));
        // Pattern-test HISTORY has an empty header. Its encoding is known only
        // for builds verified against the native SQLite runtime, not inferred
        // from a missing date or applied to unknown client versions.
        $usesWireContract = $isLum && $reported === '' && $knownWireEncoding;
        if (!$usesWireContract && !preg_match('/^\d{4}\.\d{2}\.\d{2} \d{2}:\d{2}(?::\d{2})?$/', $reported)) return $result;
        $format = strlen($reported) === 19 ? 'Y.m.d H:i:s' : 'Y.m.d H:i';
        $utc = new DateTimeZone('UTC');
        if (!$usesWireContract) {
            $date = DateTimeImmutable::createFromFormat('!'.$format, $reported, $utc);
            if (!$date || $date->format($format) !== $reported) return $result;
        }

        $rawDate = (new DateTimeImmutable('@'.$raw))->setTimezone($utc);
        if (!$usesWireContract && $rawDate->setTimezone($zone)->format($format) === $reported) {
            $result['encoding'] = 'utc';
            $result['reason'] = 'report_matches_facility_time';
            return $result;
        }
        if (!$usesWireContract && $rawDate->format($format) !== $reported) return $result;

        // Enumerate offsets instead of silently choosing one side of a DST
        // overlap or rolling a nonexistent local clock time forward.
        $offsets = [$zone->getOffset($rawDate)];
        foreach ($zone->getTransitions($raw - 172800, $raw + 172800) ?: [] as $transition) {
            $offsets[] = $transition['offset'];
        }
        $candidates = [];
        foreach (array_unique($offsets) as $offset) {
            $candidate = $raw - $offset;
            if ((new DateTimeImmutable('@'.$candidate))->setTimezone($zone)->format('Y-m-d H:i:s') === $rawDate->format('Y-m-d H:i:s')) {
                $candidates[] = $candidate;
            }
        }
        if (count($candidates) !== 1) {
            $result['reason'] = 'ambiguous_or_nonexistent_local_time';
            return $result;
        }

        return array_merge($result, [
            'timestamp' => $candidates[0],
            'encoding' => 'local_wall_clock',
            'reason' => $usesWireContract ? 'verified_native_build_local_clock_epoch'
                : ($isChroma ? 'perfectchroma_report_confirms_local_clock_epoch' : 'perfectlum_report_confirms_local_clock_epoch'),
            'client_version' => $version,
            'report_created' => $reported,
        ]);
    }
}
