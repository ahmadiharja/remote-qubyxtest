<?php

namespace App\Support;

use App\Models\Display;
use App\Models\Workstation;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/** Read-only estimate from server receipt time, not the client's inventory flag alone. */
final class DisplayConnectionStatus
{
    private const INTERVAL_KEY = 'DataBaseSynchronizationInterval';
    private const FUTURE_TOLERANCE_SECONDS = 120;

    public function forDisplay(
        Display $display,
        ?Workstation $workstation = null,
        ?CarbonImmutable $now = null,
        ?string $timezone = null,
    ): array {
        return $this->forWorkstation(
            $workstation ?? $display->workstation,
            $display->getRawOriginal('connected'),
            $now,
            $timezone,
        );
    }

    public function forWorkstation(
        ?Workstation $workstation,
        mixed $present = null,
        ?CarbonImmutable $now = null,
        ?string $timezone = null,
    ): array {
        return $this->project(
            $workstation?->getRawOriginal('last_connected'),
            $present,
            $this->intervalInformation($workstation),
            $now,
            $timezone,
        );
    }

    /**
     * Project visible inventory rows with a fixed number of reads, regardless of display count.
     * Rows contain id, workstation_id, ws_last_connected and connected; stored flags stay intact.
     *
     * @return array<int, array>
     */
    public function forInventoryRows(
        iterable $rows,
        ?CarbonImmutable $now = null,
        ?string $timezone = null,
    ): array {
        $rows = collect($rows)->map(fn ($row) => is_array($row) ? (object) $row : $row);
        $ids = $rows->pluck('workstation_id')->map(fn ($id) => (int) $id)->filter()->unique()->values()->all();
        $preferences = collect();
        $states = collect();
        if ($ids && Schema::hasTable('workstation_preferences')) {
            $preferences = DB::table('workstation_preferences')->whereIn('workstation_id', $ids)
                ->where('name', self::INTERVAL_KEY)->orderBy('id')->get()->groupBy('workstation_id')
                ->map(fn ($group) => $group->first());
        }
        if ($ids && Schema::hasTable('workstation_preference_sync_states')) {
            $states = DB::table('workstation_preference_sync_states')->whereIn('workstation_id', $ids)
                ->where('setting_group', self::INTERVAL_KEY)->get()->keyBy('workstation_id');
        }
        $now ??= CarbonImmutable::now('UTC');
        $timezone ??= ViewerClock::timezone();
        $intervals = [];
        $result = [];
        foreach ($rows as $row) {
            $workstationId = (int) ($row->workstation_id ?? 0);
            $intervals[$workstationId] ??= $this->intervalValues($preferences->get($workstationId), $states->get($workstationId));
            $result[(int) $row->id] = $this->project(
                $row->ws_last_connected ?? null,
                $row->connected ?? null,
                $intervals[$workstationId],
                $now,
                $timezone,
            );
        }
        return $result;
    }

    private function project(
        mixed $rawContact,
        mixed $present,
        array $interval,
        ?CarbonImmutable $now,
        ?string $timezone,
    ): array {
        $now = ($now ?? CarbonImmutable::now('UTC'))->setTimezone('UTC');
        $timezone ??= ViewerClock::timezone();
        try {
            new \DateTimeZone($timezone);
        } catch (\Throwable) {
            $timezone = 'UTC';
        }

        $presence = $this->presence($present);
        $graceSeconds = max(15 * 60, (($interval['intervalMinutes'] ?? 0) * 2 + 2) * 60);
        $contact = $this->contactTime($rawContact);
        $reason = $rawContact === null || $rawContact === '' ? 'no_contact' : 'invalid_contact';
        if ($contact && $contact->getTimestamp() > $now->getTimestamp() + self::FUTURE_TOLERANCE_SECONDS) {
            $contact = null;
            $reason = 'future_contact';
        }
        $ageSeconds = $contact ? max(0, $now->getTimestamp() - $contact->getTimestamp()) : null;
        $deadline = $contact?->addSeconds($graceSeconds)->getTimestamp();

        if ($presence === false) {
            [$state, $label, $tone, $reason] = ['offline', 'Offline', 'warning', 'not_present'];
            $explanation = 'This display was absent from the workstation\'s latest uploaded inventory.';
        } elseif (!$contact) {
            [$state, $label, $tone] = ['unknown', 'Unknown', 'muted'];
            $explanation = $reason === 'future_contact'
                ? 'The recorded server contact is in the future. Connection cannot be confirmed.'
                : 'No valid server contact time is available. Connection cannot be confirmed.';
        } elseif ($now->getTimestamp() > $deadline) {
            [$state, $label, $tone, $reason] = ['offline', 'Offline', 'warning', 'missed_sync'];
            $explanation = 'The expected sync window has passed without another server contact.';
        } else {
            [$state, $label, $tone, $reason] = ['online', 'Online', 'success', 'recent_contact'];
            $explanation = 'The workstation contacted the server within the expected sync window.';
        }

        $intervalText = $interval['intervalMinutes'] === null
            ? 'The sync interval has not been reported; a 15-minute window is used.'
            : 'Sync interval: '.$interval['intervalMinutes'].' minutes. Offline after '.(int) ($graceSeconds / 60).' minutes without server contact.';
        if ($interval['intervalPending']) {
            $intervalText .= ' An interval change is pending; the longer known interval is used until the client acknowledges it.';
        }

        return array_merge($interval, [
            'state' => $state,
            'label' => $label,
            'tone' => $tone,
            'reason' => $reason,
            'explanation' => $explanation.' '.$intervalText,
            'present' => $presence,
            'graceSeconds' => $graceSeconds,
            'lastContact' => $contact?->getTimestamp(),
            'lastContactFormatted' => $contact?->setTimezone($timezone)->format('d M Y H:i'),
            'deadline' => $deadline,
            'serverNow' => $now->getTimestamp(),
            'ageSeconds' => $ageSeconds,
            'timezone' => $timezone,
        ]);
    }

    private function presence(mixed $value): ?bool
    {
        if (in_array($value, [true, 1, '1', 'true'], true)) return true;
        if (in_array($value, [false, 0, '0', 'false'], true)) return false;
        return null;
    }

    private function contactTime(mixed $value): ?CarbonImmutable
    {
        if ($value instanceof \DateTimeInterface) return CarbonImmutable::instance($value)->setTimezone('UTC');
        if (!is_string($value)
            || !preg_match('/^(\d{4})-(\d{2})-(\d{2})[ T](\d{2}):(\d{2}):(\d{2})(?:\.\d{1,6})?(?:Z|[+-]\d{2}:\d{2})?$/D', $value, $parts)
            || !checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])
            || (int) $parts[4] > 23 || (int) $parts[5] > 59 || (int) $parts[6] > 59) {
            return null;
        }
        try {
            $contact = CarbonImmutable::parse($value, 'UTC')->setTimezone('UTC');
            return $contact->getTimestamp() > 0 ? $contact : null;
        } catch (\Throwable) {
            return null;
        }
    }

    /** Same minute-value validation as NativeClientInformation, with pending-write protection. */
    private function validInterval(mixed $value): ?int
    {
        return is_scalar($value) && ctype_digit((string) $value)
            && (int) $value > 0 && (int) $value <= 10080 ? (int) $value : null;
    }

    private function intervalInformation(?Workstation $workstation): array
    {
        if (!$workstation) return $this->intervalValues(null, null);
        if (!$workstation->relationLoaded('preferences') && !Schema::hasTable('workstation_preferences')) return $this->intervalValues(null, null);

        $preference = $workstation->relationLoaded('preferences')
            ? $workstation->preferences->firstWhere('name', self::INTERVAL_KEY)
            : $workstation->preferences()->where('name', self::INTERVAL_KEY)->orderBy('id')->first();
        $state = Schema::hasTable('workstation_preference_sync_states')
            ? DB::table('workstation_preference_sync_states')->where('workstation_id', $workstation->id)
                ->where('setting_group', self::INTERVAL_KEY)->first()
            : null;
        return $this->intervalValues($preference, $state);
    }

    private function intervalValues(?object $preference, ?object $state): array
    {
        $configured = $this->validInterval($preference?->value);
        $pending = $preference !== null && ($preference->sync ?? null) !== null && (int) $preference->sync === 0;
        $pending = $pending || (bool) ($state->awaiting_ack ?? false);
        $baseline = json_decode((string) ($state->baseline ?? ''), true);
        $acknowledged = $pending
            ? $this->validInterval(is_array($baseline) ? ($baseline[self::INTERVAL_KEY] ?? null) : null)
            : $configured;
        $known = array_filter([$configured, $acknowledged], fn ($value) => $value !== null);

        return [
            'intervalMinutes' => $known ? max($known) : null,
            'configuredIntervalMinutes' => $configured,
            'acknowledgedIntervalMinutes' => $acknowledged,
            'intervalPending' => $pending,
        ];
    }
}
