<?php

namespace App\Services;

use App\Models\{Display, History, QATask, SyncDisplayMapping, Task, Workstation};
use Illuminate\Support\Facades\DB;

final class EntityArchiveService
{
    public function blocksWorkstation(int $facilityId, string $key): bool
    {
        if (trim($key) === '') { return false; }
        // Include archived workgroups: removing the old group must not erase the deletion marker.
        return Workstation::where('workstation_key', $key)
            ->whereHas('workgroup', fn ($q) => $q->where('facility_id', $facilityId))
            ->where(fn ($q) => $q->whereNotNull('workstations.deleted_at')
                ->orWhereHas('workgroup', fn ($g) => $g->whereNotNull('workgroups.deleted_at')))
            ->exists();
    }

    public function blocksDisplay(int $workstationId, $clientId, ?string $serial = null): bool
    {
        $serial = trim((string) $serial);
        $usableSerial = $serial !== '' && !in_array(strtolower($serial), ['0','00000000','unknown','n/a','-'], true);
        return Display::where('workstation_id', $workstationId)->whereNotNull('deleted_at')
            ->where(function ($q) use ($clientId, $serial, $usableSerial) {
                $q->where('client_id', $clientId);
                if ($usableSerial) { $q->orWhere('serial', $serial); }
            })->exists();
    }

    public function archiveWorkstation(int $id): void
    {
        DB::transaction(function () use ($id) {
            $workstation = Workstation::whereKey($id)->lockForUpdate()->firstOrFail();
            if ($workstation->deleted_at !== null) { return; }
            $at = now();
            $ids = $workstation->displays()->whereNull('deleted_at')->lockForUpdate()->pluck('id')->all();
            $this->archiveDisplays($ids, $at);
            SyncDisplayMapping::where('workstation_id', $id)->delete();
            $workstation->deleted_at = $at;
            $workstation->sync = 1;
            $workstation->save();
        });
    }

    public function archiveDisplay(int $id): void
    {
        $probe = Display::findOrFail($id);
        DB::transaction(function () use ($id, $probe) {
            // Same lock order as DISPLAY sync: workstation, then display.
            Workstation::whereKey($probe->workstation_id)->lockForUpdate()->firstOrFail();
            $display = Display::whereKey($id)->lockForUpdate()->firstOrFail();
            abort_if((int) $display->workstation_id !== (int) $probe->workstation_id, 409);
            if ($display->deleted_at !== null) { return; }
            $this->archiveDisplays([$id], now());
        });
    }

    private function archiveDisplays(array $ids, $at): void
    {
        if (!$ids) { return; }
        Display::whereIn('id', $ids)->update([
            'connected' => false, 'is_deleted' => 1, 'deleted_at' => $at, 'sync' => 1,
        ]);
        Task::whereIn('display_id', $ids)->update(['deleted' => 1, 'deleted_at' => $at, 'sync' => 1]);
        QATask::withTrashed()->whereIn('display_id', $ids)->update(['deleted' => 1, 'deleted_at' => $at, 'sync' => 1]);
        History::whereIn('display_id', $ids)->whereNull('deleted_at')->update(['deleted_at' => $at]);
        SyncDisplayMapping::whereIn('resolved_display_id', $ids)->delete();
    }
}
