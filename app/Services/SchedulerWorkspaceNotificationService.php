<?php

namespace App\Services;

use App\Models\Facility;
use App\Models\ScheduleType;
use App\Models\User;
use App\Notifications\WorkspaceNotification;
use Carbon\Carbon;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class SchedulerWorkspaceNotificationService
{
    public function syncForUser(User $user): void
    {
        if (strtolower(trim((string) $user->role)) === 'super') {
            return;
        }

        // Serialize refreshes for one recipient so simultaneous page requests
        // cannot each insert the same notification before the other commits.
        DB::transaction(function () use ($user) {
            if (!DB::table('users')->where('id', $user->id)->lockForUpdate()->first()) {
                return;
            }
            $this->syncLockedUser($user);
        }, 3);
    }

    protected function syncLockedUser(User $user): void
    {
        foreach ($this->facilitiesFor($user) as $facility) {
            $schedulerStats = $this->getTaskSignalCounts((int) $facility->id, 'scheduler');

            $this->syncSignalNotification(
                $user,
                $facility,
                'overdue',
                (int) ($schedulerStats['overdue'] ?? 0),
                'scheduler'
            );

            $this->syncSignalNotification(
                $user,
                $facility,
                'due_today',
                (int) ($schedulerStats['dueToday'] ?? 0),
                'scheduler'
            );

            $calibrationStats = $this->getTaskSignalCounts((int) $facility->id, 'calibration');

            $this->syncSignalNotification(
                $user,
                $facility,
                'overdue',
                (int) ($calibrationStats['overdue'] ?? 0),
                'calibration'
            );

            $this->syncSignalNotification(
                $user,
                $facility,
                'due_today',
                (int) ($calibrationStats['dueToday'] ?? 0),
                'calibration'
            );
        }
    }

    protected function facilitiesFor(User $user): Collection
    {
        if ($user->role === 'super') {
            return Facility::query()
                ->select(['id', 'name', 'timezone'])
                ->orderBy('name')
                ->get();
        }

        if (!$user->facility_id) {
            return collect();
        }

        $facility = Facility::query()
            ->select(['id', 'name', 'timezone'])
            ->find($user->facility_id);

        return $facility ? collect([$facility]) : collect();
    }

    protected function syncSignalNotification(User $user, Facility $facility, string $kind, int $count, string $target = 'scheduler'): void
    {
        $timezone = $facility->timezone ?: config('app.timezone', 'UTC');
        $localDate = Carbon::now($timezone)->toDateString();
        $fingerprint = sprintf('scheduler:%s:%s:facility:%d:date:%s', $target, $kind, (int) $facility->id, $localDate);
        $this->deleteStaleSignalNotifications($user, $facility, $kind, $target, $fingerprint);
        $existing = $this->findExistingNotification($user, $fingerprint);

        if ($count <= 0) {
            if ($existing) {
                $existing->delete();
            }

            return;
        }

        $payload = $this->buildPayload($facility, $kind, $count, $fingerprint, $localDate, $target);

        if ($existing) {
            $data = is_array($existing->data)
                ? $existing->data
                : (json_decode($existing->data ?? '{}', true) ?: []);

            $existing->data = array_merge($data, $payload);
            if (is_null($existing->read_at)) {
                $existing->read_at = null;
                $existing->created_at = now();
            }
            $existing->updated_at = now();
            $existing->save();

            return;
        }

        $user->notify(new WorkspaceNotification($payload));
    }

    protected function buildPayload(Facility $facility, string $kind, int $count, string $fingerprint, string $localDate, string $target = 'scheduler'): array
    {
        $facilityName = $facility->name ?: 'Facility';
        $isOverdue = $kind === 'overdue';
        $verb = $count === 1 ? 'is' : 'are';
        $itemLabel = $target === 'calibration' ? 'calibration job' : 'scheduled item';
        $url = $target === 'calibration'
            ? route('displays.calibration', ['due_scope' => 'due']) . '#calibration-tasks-shell'
            : route('displays.scheduler', ['due_scope' => 'due']) . '#scheduler-jobs-shell';

        return [
            'category' => 'Task Schedule',
            'title' => $isOverdue ? 'Overdue tasks require attention' : 'Tasks are due today',
            'body' => $count . ' ' . $itemLabel . ($count === 1 ? '' : 's') . ' ' . $verb . ' ' . ($isOverdue ? 'overdue' : 'due today') . ' in ' . $facilityName . '.',
            'severity' => $isOverdue ? 'danger' : 'warning',
            'icon' => 'calendar-clock',
            'url' => $url,
            'scope' => $facilityName,
            'meta' => [
                'fingerprint' => $fingerprint,
                'facilityId' => (int) $facility->id,
                'signal' => $kind,
                'target' => $target,
                'count' => $count,
                'localDate' => $localDate,
            ],
        ];
    }

    protected function deleteStaleSignalNotifications(User $user, Facility $facility, string $kind, string $target, string $currentFingerprint): void
    {
        $notifications = DatabaseNotification::query()
            ->where('notifiable_id', $user->id)
            ->whereIn('notifiable_type', [
                User::class,
                'App\User',
            ])
            ->where('type', WorkspaceNotification::class)
            ->latest('created_at')
            ->limit(120)
            ->get();

        foreach ($notifications as $notification) {
            $data = is_array($notification->data)
                ? $notification->data
                : (json_decode($notification->data ?? '{}', true) ?: []);

            $meta = $data['meta'] ?? [];
            if (($meta['signal'] ?? null) !== $kind || (int) ($meta['facilityId'] ?? 0) !== (int) $facility->id) {
                if ($this->isLegacySignalNotification($data, $facility, $kind, $target)) {
                    $notification->delete();
                }

                continue;
            }

            $existingTarget = $meta['target'] ?? 'scheduler';
            if ($existingTarget !== $target) {
                continue;
            }

            $fingerprint = $meta['fingerprint'] ?? null;
            if ($fingerprint !== $currentFingerprint) {
                $notification->delete();
            }
        }
    }

    protected function isLegacySignalNotification(array $data, Facility $facility, string $kind, string $target): bool
    {
        if (($data['category'] ?? null) !== 'Task Schedule') {
            return false;
        }

        $expectedTitle = $kind === 'overdue'
            ? 'Overdue tasks require attention'
            : 'Tasks are due today';

        if (($data['title'] ?? null) !== $expectedTitle) {
            return false;
        }

        if (($data['scope'] ?? null) !== ($facility->name ?: 'Facility')) {
            return false;
        }

        $url = (string) ($data['url'] ?? '');
        if ($target === 'calibration') {
            return str_contains($url, 'calibrate-display') || str_contains($url, 'display-calibration');
        }

        return str_contains($url, 'displays-scheduler') && !str_contains($url, 'due_scope=due');
    }

    protected function findExistingNotification(User $user, string $fingerprint): ?DatabaseNotification
    {
        $notifications = DatabaseNotification::query()
            ->where('notifiable_id', $user->id)
            ->whereIn('notifiable_type', [
                User::class,
                'App\User',
            ])
            ->where('type', WorkspaceNotification::class)
            ->latest('created_at')
            ->limit(80)
            ->get();

        $existing = null;
        foreach ($notifications as $notification) {
            $data = is_array($notification->data)
                ? $notification->data
                : (json_decode($notification->data ?? '{}', true) ?: []);

            if (($data['meta']['fingerprint'] ?? null) === $fingerprint) {
                if ($existing) {
                    $notification->delete();
                } else {
                    $existing = $notification;
                }
            }
        }

        return $existing;
    }

    protected function getTaskSignalCounts(int $facilityId, string $target = 'scheduler'): array
    {
        $facility = Facility::query()->whereNull('deleted_at')->find($facilityId);
        if (!$facility) return ['dueToday'=>0, 'overdue'=>0];
        $displays = \App\Models\Display::query()->where('active', 1)->where('is_deleted', 0)->whereNull('deleted_at')
            ->whereHas('workstation', fn ($w) => $w->whereNull('deleted_at')->whereHas('workgroup', fn ($g) => $g
                ->where('facility_id', $facilityId)->whereNull('deleted_at')))
            ->with('workstation.workgroup.facility')->get();
        $summary = app(\App\Services\Operations\ScheduledTaskSummary::class)->forDisplays($displays, $facility->timezone ?: 'UTC', PHP_INT_MAX);
        $counts = ['dueToday'=>0, 'overdue'=>0];
        foreach ($summary['rows'] as $row) {
            if (($row['kind'] === 'Calibration') !== ($target === 'calibration')) continue;
            if ($row['state'] === 'overdue') $counts['overdue']++;
            elseif ($row['state'] === 'due_today') $counts['dueToday']++;
        }
        return $counts;
    }

    protected function resolveTaskDueTimestamp(object $taskRun, string $timezone): int
    {
        $nextrun = (int) ($taskRun->nextrun ?? 0);
        if ($nextrun > 0) {
            return $nextrun;
        }

        $startdate = trim((string) ($taskRun->startdate ?? ''));
        $starttime = trim((string) ($taskRun->starttime ?? ''));
        if ($startdate === '' || $starttime === '') {
            return 0;
        }

        $date = str_replace('.', '-', $startdate);
        $time = substr($starttime, 0, 5);

        try {
            return Carbon::createFromFormat('Y-m-d H:i', $date . ' ' . $time, $timezone)->timestamp;
        } catch (\Throwable $e) {
            try {
                return Carbon::parse($date . ' ' . $time, $timezone)->timestamp;
            } catch (\Throwable $ignored) {
                return 0;
            }
        }
    }
}
