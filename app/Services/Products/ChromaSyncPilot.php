<?php

namespace App\Services\Products;

use App\Models\User;
use App\Models\Workstation;
use App\Support\IntegrationSafety;
use DateTimeImmutable;
use DateTimeZone;

final readonly class ChromaSyncPilot
{
    private function __construct(
        private int $userId,
        private int $facilityId,
        private int $workstationId,
        private string $workstationKeyHash,
        public ?int $historyNotBefore,
        private ?int $connectionGroupId = null,
    ) {
    }

    public static function isPilotAccount(User $user): bool
    {
        return app()->environment('staging')
            && (int) $user->id > 0
            && (int) config('chroma_sync_pilot.user_id') === (int) $user->id;
    }

    public static function forRequest(User $user, string $key): ?self
    {
        if (!self::isPilotAccount($user) || !config('chroma_sync_pilot.enabled')
            || !IntegrationSafety::enabled() || $user->registration_product !== 'perfectchroma') {
            return null;
        }

        IntegrationSafety::verifyDatabase();

        $facilityId = (int) config('chroma_sync_pilot.facility_id');
        $stationId = (int) config('chroma_sync_pilot.workstation_id');
        $keyHash = (string) config('chroma_sync_pilot.workstation_key_sha256');
        $expires = self::utcTimestamp((string) config('chroma_sync_pilot.expires_at_utc'));
        $historyCutoff = (string) config('chroma_sync_pilot.history_not_before_utc');
        $historyNotBefore = $historyCutoff === '' ? null : self::utcTimestamp($historyCutoff);
        if ($facilityId <= 0 || $facilityId !== (int) $user->facility_id
            || $stationId <= 0 || !IntegrationSafety::permitsWorkstation($stationId)
            || !preg_match('/\A[a-f0-9]{64}\z/', $keyHash) || !hash_equals($keyHash, hash('sha256', $key))
            || $expires === null || now()->timestamp >= $expires
            || ($historyCutoff !== '' && $historyNotBefore === null)) {
            return null;
        }

        $pilot = new self((int) $user->id, $facilityId, $stationId, $keyHash, $historyNotBefore);
        return $pilot->workstation() ? $pilot : null;
    }

    public static function forWebRequest(User $user, int $workstationId): ?self
    {
        if (!self::isPilotAccount($user) || !config('chroma_sync_pilot.enabled')
            || !IntegrationSafety::enabled() || !IntegrationSafety::permitsUser((int) $user->id)
            || $workstationId <= 0 || $workstationId !== (int) config('chroma_sync_pilot.workstation_id')) {
            return null;
        }

        IntegrationSafety::verifyDatabase();
        $key = Workstation::query()->whereKey($workstationId)->value('workstation_key');
        return is_string($key) && $key !== '' ? self::forRequest($user, $key) : null;
    }

    public function allowsGammaTargets(): bool
    {
        return $this->connectionGroupId === null && (bool) config('chroma_sync_pilot.gamma_targets_enabled');
    }

    public function scheduleDisplayId(): ?int
    {
        $displayId = $this->connectionGroupId === null ? (int) config('chroma_sync_pilot.schedule_display_id') : 0;
        return $displayId > 0 ? $displayId : null;
    }

    public static function forConnectionPreview(User $user, Workstation $station, string $key): self
    {
        return new self((int) $user->id, (int) $user->facility_id, (int) $station->id,
            hash('sha256', $key), null, (int) $station->workgroup_id);
    }

    public function authorizes(User $user, int $facilityId): bool
    {
        return (int) $user->id === $this->userId && $facilityId === $this->facilityId;
    }

    public function workstation(bool $lock = false): ?Workstation
    {
        $query = Workstation::query()->whereKey($this->workstationId)
            ->whereNull('deleted_at')->whereRaw("LOWER(TRIM(app)) = 'perfectchroma'")
            ->whereHas('workgroup', fn ($group) => $group->where('facility_id', $this->facilityId)
                ->whereNull('deleted_at')->whereHas('facility', fn ($facility) => $facility->whereNull('deleted_at')));
        if ($this->connectionGroupId !== null) {
            $query->where('workgroup_id', $this->connectionGroupId);
        }
        if ($lock) {
            $query->lockForUpdate();
        }
        $station = $query->first();
        if (!$station || !hash_equals($this->workstationKeyHash, hash('sha256', (string) $station->workstation_key))) {
            return null;
        }
        if ($lock) {
            $group = $station->workgroup()->where('facility_id', $this->facilityId)
                ->whereNull('deleted_at')->lockForUpdate()->first();
            if (!$group) return null;
            $station->setRelation('workgroup', $group);
        }

        return $station;
    }

    private static function utcTimestamp(string $value): ?int
    {
        if (!preg_match('/\A\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}Z\z/', $value)) {
            return null;
        }
        $format = 'Y-m-d\TH:i:s\Z';
        $date = DateTimeImmutable::createFromFormat('!'.$format, $value, new DateTimeZone('UTC'));

        return $date && $date->format($format) === $value ? $date->getTimestamp() : null;
    }
}

