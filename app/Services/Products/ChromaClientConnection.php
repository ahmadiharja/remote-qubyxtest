<?php

namespace App\Services\Products;

use App\Models\Facility;
use App\Models\User;
use App\Models\Workgroup;
use App\Models\Workstation;
use App\Support\IntegrationSafety;
use Illuminate\Support\Facades\DB;

/** Staging-only enrollment with credentials separate from the web and PerfectLum. */
final class ChromaClientConnection
{
    public const USER_PREFIX = 'pcstg-';
    private const STATION_PREFIX = 'pcstg-v1-';

    public static function isPreviewStation(int $id): bool
    {
        return app()->environment('staging') && Workstation::query()->whereKey($id)
            ->where('workstation_key', 'like', self::STATION_PREFIX.'%')->exists();
    }

    public static function group(User $user): ?Workgroup
    {
        if (!app()->environment('staging') || !config('multi_product.enabled') || !IntegrationSafety::enabled()
            || !$user->status || !$user->enabled || $user->deleted_at || ChromaSyncPilot::isPilotAccount($user)
            || !preg_match('/\A[a-f0-9]{64}\z/', (string) config('chroma_client_connection.secret'))) {
            return null;
        }
        $groupId = (int) config('chroma_client_connection.groups.'.(int) $user->id);
        $openTesting = IntegrationSafety::openProductTesting();
        if (!$openTesting && ($groupId <= 0 || !IntegrationSafety::permitsUser((int) $user->id))) return null;
        IntegrationSafety::verifyDatabase();

        $groups = Workgroup::query()->where('facility_id', (int) $user->facility_id)
            ->whereNull('deleted_at')->whereHas('facility', fn ($facility) => $facility->whereNull('deleted_at'));
        if ($groupId > 0) {
            $configured = (clone $groups)->whereKey($groupId)->first();
            if ($configured || !$openTesting) {
                return $configured;
            }
        }

        $group = $groups->orderBy('id')->first();
        if ($group || !$openTesting) {
            return $group;
        }

        // Public staging accounts need a destination before their first desktop sync.
        return DB::transaction(function () use ($user) {
            $facility = Facility::whereKey($user->facility_id)->whereNull('deleted_at')
                ->lockForUpdate()->first();
            if (!$facility) {
                return null;
            }

            $group = Workgroup::where('facility_id', $facility->id)->whereNull('deleted_at')
                ->orderBy('id')->first();
            if ($group) {
                return $group;
            }

            $id = DB::table('workgroups')->insertGetId([
                'facility_id' => $facility->id,
                'name' => 'Main Group',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return Workgroup::findOrFail($id);
        }, 3);
    }

    public function credentials(User $user, ProductAuthorization $authorization): ?array
    {
        if (self::group($user) && $authorization->decide($user, 'perfectchroma', 'remote:sync', chromaPreview: true)->allowed) {
            return $this->payload(self::USER_PREFIX.$user->id, $this->password($user));
        }

        $pilot = ChromaSyncPilot::forWebRequest($user, (int) config('chroma_sync_pilot.workstation_id'));
        $raw = (string) $user->sync_password_raw;
        if ($pilot && filled($user->sync_user) && $raw !== '' && hash_equals((string) $user->sync_password, md5($raw))
            && $authorization->decide($user, 'perfectchroma', 'remote:sync', nativePilot: $pilot)->allowed) {
            return $this->payload((string) $user->sync_user, $raw);
        }

        return null;
    }

    public function authenticate(string $login, string $digest): ?User
    {
        if (!preg_match('/\A'.self::USER_PREFIX.'([1-9][0-9]{0,17})\z/', $login, $match)) return null;
        $user = User::find((int) $match[1]);
        if (!$user || !self::group($user) || !hash_equals(md5($this->password($user)), $digest)
            || !app(ProductAuthorization::class)->decide($user, 'perfectchroma', 'remote:sync', chromaPreview: true)->allowed) {
            return null;
        }

        return $user;
    }

    public function station(User $user, string $clientKey, ?string $enrollmentName): ?ChromaSyncPilot
    {
        $group = self::group($user);
        if (trim($clientKey) === '' || !$group) return null;
        $prefix = self::STATION_PREFIX.$user->id.'-';
        $key = $prefix.hash('sha256', 'chroma-workstation-v1:'.$group->id.':'.$clientKey);

        return DB::transaction(function () use ($user, $group, $clientKey, $enrollmentName, $key, $prefix) {
            $locked = Workgroup::query()->whereKey($group->id)->where('facility_id', (int) $user->facility_id)
                ->whereNull('deleted_at')->lockForUpdate()->first();
            if (!$locked) return null;

            // A client key already registered to another facility may not be enrolled here.
            if (Workstation::query()->where('workstation_key', $clientKey)
                ->whereHas('workgroup', fn ($group) => $group->where('facility_id', '<>', $user->facility_id))->exists()) {
                return null;
            }
            // A new GROUPS handshake may enroll a fresh generation after deletion.
            // Ordinary sync requests only resolve an active registration.
            $registrations = Workstation::query()->where('workgroup_id', $group->id)
                ->where(function ($query) use ($key) {
                    $query->where('workstation_key', $key)
                        ->orWhere('workstation_key', 'like', $key.'-r%');
                });
            $station = (clone $registrations)->whereNull('deleted_at')
                ->orderByDesc('id')->lockForUpdate()->first();
            if (!$station) {
                if ($enrollmentName === null || trim($enrollmentName) === ''
                    || (!IntegrationSafety::openProductTesting()
                        && Workstation::query()->where('workgroup_id', $group->id)
                            ->where('workstation_key', 'like', $prefix.'%')->exists())) return null;

                $registrationKey = $key;
                if ((clone $registrations)->exists()) {
                    if (!IntegrationSafety::openProductTesting()) {
                        return null;
                    }
                    $registrationKey .= '-r'.bin2hex(random_bytes(8));
                }

                $id = DB::table('workstations')->insertGetId([
                    'workstation_key' => $registrationKey, 'workgroup_id' => $group->id,
                    'name' => trim($enrollmentName), 'app' => 'PerfectChroma',
                    'created_at' => now(), 'updated_at' => now(), 'last_connected' => now(),
                ]);
                $station = Workstation::findOrFail($id);
            }

            if ((int) $station->workgroup_id !== (int) $group->id || $station->deleted_at
                || strcasecmp(trim((string) $station->app), 'PerfectChroma') !== 0) return null;

            return ChromaSyncPilot::forConnectionPreview($user, $station, (string) $station->workstation_key);
        }, 3);
    }

    private function password(User $user): string
    {
        return substr($this->derive($user, 'password'), 0, 32);
    }

    private function derive(User $user, string $purpose): string
    {
        return hash_hmac('sha256', 'chroma-connection-v1:'.$user->id.':'.$user->facility_id.':'.$purpose,
            (string) config('chroma_client_connection.secret'));
    }

    private function payload(string $username, string $password): array
    {
        return ['serverAddress' => rtrim((string) config('app.url'), '/'), 'username' => $username, 'password' => $password];
    }
}
