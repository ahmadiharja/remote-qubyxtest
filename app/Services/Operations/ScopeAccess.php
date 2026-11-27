<?php

namespace App\Services\Operations;

use App\Models\Display;
use App\Models\Facility;
use App\Models\User;
use App\Models\Workgroup;
use App\Models\Workstation;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Authorization and ancestry checks for the web operations surfaces.
 * Never use the session's cached role or a submitted facility ID as authority.
 */
final class ScopeAccess
{
    private function __construct(private readonly User $user)
    {
    }

    public static function fromRequest(Request $request): self
    {
        $id = $request->session()->get('id');
        $user = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
            ? User::find((int) $id)
            : null;

        abort_unless($user && !$user->deleted_at && $user->enabled && $user->status, 401);

        return new self($user);
    }

    public function user(): User
    {
        return $this->user;
    }

    public function isSuper(): bool
    {
        return $this->hasPersistedRole('super');
    }

    public function canWrite(): bool
    {
        return $this->hasPersistedRole('super') || $this->hasPersistedRole('admin');
    }

    public function authorizeRead(): void
    {
        abort_unless(
            $this->hasPersistedRole('super') || $this->hasPersistedRole('admin') || $this->hasPersistedRole('user'),
            403
        );
        if (!$this->isSuper()) {
            abort_unless(
                filter_var($this->user->facility_id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]])
                    && Facility::query()->whereKey((int) $this->user->facility_id)->exists(),
                403
            );
        }
    }

    public function authorizeWrite(): void
    {
        $this->authorizeRead();
        abort_unless($this->canWrite(), 403);
    }

    public function authorizeAgentSetup(): void
    {
        abort_unless($this->isSuper(), 403);
    }

    public function facilities(): Builder
    {
        $this->authorizeRead();
        $query = Facility::query();

        return $this->isSuper()
            ? $query
            : $query->whereKey((int) $this->user->facility_id);
    }

    public function workgroups(?int $facilityId = null): Builder
    {
        $this->authorizeRead();
        $query = Workgroup::query()->whereNull('workgroups.deleted_at')->whereHas('facility');
        if (!$this->isSuper()) {
            $query->where('facility_id', (int) $this->user->facility_id);
        }
        if ($facilityId !== null) {
            $query->where('facility_id', $facilityId);
        }

        return $query;
    }

    public function workstations(?int $facilityId = null, ?int $workgroupId = null): Builder
    {
        $this->authorizeRead();
        $query = Workstation::query()->whereNull('workstations.deleted_at')->whereHas('workgroup', function (Builder $groups) use ($facilityId) {
            $groups->whereNull('workgroups.deleted_at')->whereHas('facility');
            if (!$this->isSuper()) {
                $groups->where('facility_id', (int) $this->user->facility_id);
            }
            if ($facilityId !== null) {
                $groups->where('facility_id', $facilityId);
            }
        });
        if ($workgroupId !== null) {
            $query->where('workgroup_id', $workgroupId);
        }

        return $query;
    }

    public function displays(?int $facilityId = null, ?int $workgroupId = null, ?int $workstationId = null): Builder
    {
        $this->authorizeRead();
        $query = Display::query()->whereNull('displays.deleted_at')->where('displays.is_deleted', 0)
            ->whereHas('workstation', fn (Builder $stations) => $stations->whereNull('workstations.deleted_at'))
            ->whereHas('workstation.workgroup', function (Builder $groups) use ($facilityId) {
            $groups->whereNull('workgroups.deleted_at')->whereHas('facility');
            if (!$this->isSuper()) {
                $groups->where('facility_id', (int) $this->user->facility_id);
            }
            if ($facilityId !== null) {
                $groups->where('facility_id', $facilityId);
            }
        });
        if ($workgroupId !== null) {
            $query->whereHas('workstation', fn (Builder $stations) => $stations->where('workgroup_id', $workgroupId));
        }
        if ($workstationId !== null) {
            $query->where('workstation_id', $workstationId);
        }

        return $query;
    }

    public function requireFacility(int|string $id): Facility
    {
        return $this->facilities()->findOrFail($this->positiveId($id));
    }

    public function requireWorkgroup(int|string $id, int|string|null $facilityId = null): Workgroup
    {
        $facilityId = $facilityId === null ? null : $this->positiveId($facilityId);

        return $this->workgroups($facilityId)->findOrFail($this->positiveId($id));
    }

    public function requireWorkstation(int|string $id, int|string|null $facilityId = null, int|string|null $workgroupId = null): Workstation
    {
        $facilityId = $facilityId === null ? null : $this->positiveId($facilityId);
        $workgroupId = $workgroupId === null ? null : $this->positiveId($workgroupId);

        return $this->workstations($facilityId, $workgroupId)->findOrFail($this->positiveId($id));
    }

    public function requireDisplay(int|string $id, int|string|null $facilityId = null, int|string|null $workgroupId = null, int|string|null $workstationId = null): Display
    {
        $facilityId = $facilityId === null ? null : $this->positiveId($facilityId);
        $workgroupId = $workgroupId === null ? null : $this->positiveId($workgroupId);
        $workstationId = $workstationId === null ? null : $this->positiveId($workstationId);

        return $this->displays($facilityId, $workgroupId, $workstationId)->findOrFail($this->positiveId($id));
    }

    private function positiveId(int|string $id): int
    {
        $parsed = filter_var($id, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
        abort_if($parsed === false, 404);

        return (int) $parsed;
    }

    private function hasPersistedRole(string $role): bool
    {
        if ($this->user->hasRole($role)) {
            return true;
        }

        // The existing login middleware recognizes both morph names. Keep the
        // same persisted-role compatibility without trusting the session role.
        return DB::table('model_has_roles')
            ->join('roles', 'roles.id', '=', 'model_has_roles.role_id')
            ->where('model_has_roles.model_id', $this->user->id)
            ->whereIn('model_has_roles.model_type', ['App\\Models\\User', 'App\\User'])
            ->where('roles.name', $role)
            ->exists();
    }
}
