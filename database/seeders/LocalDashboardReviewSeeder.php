<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class LocalDashboardReviewSeeder extends Seeder
{
    private const TASK_ID_BASE = 940000;
    private const QA_ID_BASE = 950000;
    private const HISTORY_ID_BASE = 960000;
    private const PREFERENCE_ID_BASE = 970000;
    private const MARKER = 'LOCAL-DASHBOARD-REVIEW-V1';

    public function run(): void
    {
        $connection = DB::connection();
        if (
            !app()->environment('local') ||
            config('database.default') !== 'mysql' ||
            $connection->getDatabaseName() !== 'remote_qbx_local' ||
            config('database.connections.mysql.host') !== '127.0.0.1' ||
            (string) config('database.connections.mysql.port') !== '3307'
        ) {
            throw new RuntimeException('LocalDashboardReviewSeeder may only run against the isolated local demo database.');
        }

        $samplePath = base_path('.local/live-ui-sample/sample.json');
        if (!is_file($samplePath)) {
            throw new RuntimeException('The pseudonymized live UI sample is missing.');
        }
        $sample = json_decode((string) file_get_contents($samplePath), true, 512, JSON_THROW_ON_ERROR);
        if (($sample['format'] ?? null) !== 'qbx-ui-sample-v1') {
            throw new RuntimeException('Unexpected live UI sample format.');
        }

        $displays = DB::table('displays')
            ->where('serial', 'like', 'UI-SAMPLE-%')
            ->whereNull('deleted_at')
            ->orderBy('id')
            ->get(['id', 'status']);
        if ($displays->count() !== count($sample['displays'] ?? [])) {
            throw new RuntimeException('The imported display sample is incomplete; no dashboard data was added.');
        }

        $taskTypes = DB::table('task_types')->pluck('key')->all();
        $scheduleTypes = DB::table('schedule_types')->pluck('client_id')->map(fn ($id) => (int) $id)->all();
        foreach (['cal', 'dtp', 'con', 'mmi', 'awl', 'vwl'] as $type) {
            if (!in_array($type, $taskTypes, true)) {
                throw new RuntimeException("Task type {$type} is missing from the local reference catalog.");
            }
        }
        foreach (range(0, 7) as $type) {
            if (!in_array($type, $scheduleTypes, true)) {
                throw new RuntimeException("Schedule type {$type} is missing from the local reference catalog.");
            }
        }

        $now = now();
        $timestamp = $now->toDateTimeString();
        $displayIds = $displays->pluck('id')->map(fn ($id) => (int) $id)->all();
        $healthyDisplayIds = $displays->filter(fn ($display) => (int) $display->status === 1)
            ->pluck('id')->map(fn ($id) => (int) $id)->values()->all();
        $taskMix = array_merge(array_fill(0, 44, 'cal'), array_fill(0, 9, 'dtp'),
            array_fill(0, 6, 'con'), array_fill(0, 5, 'mmi'), array_fill(0, 4, 'awl'), array_fill(0, 4, 'vwl'));
        $scheduleMix = array_merge(array_fill(0, 34, 7), array_fill(0, 15, 1),
            array_fill(0, 10, 0), array_fill(0, 6, 2), array_fill(0, 4, 4),
            array_fill(0, 2, 5), [3]);

        DB::transaction(function () use ($displayIds, $healthyDisplayIds, $taskMix, $scheduleMix, $now, $timestamp): void {
            foreach ($displayIds as $displayId) {
                if (DB::table('display_preferences')->where('display_id', (string) $displayId)->where('name', 'exclude')->exists()) {
                    continue;
                }
                $id = self::PREFERENCE_ID_BASE + $displayId;
                $this->assertFreeId('display_preferences', $id);
                DB::table('display_preferences')->insert([
                    'id' => $id, 'display_id' => (string) $displayId, 'name' => 'exclude',
                    'value' => '0', 'user_id' => 1, 'visible' => 1,
                    'created_at' => $timestamp, 'updated_at' => $timestamp,
                ]);
            }

            for ($index = 0; $index < 72; $index++) {
                $id = self::TASK_ID_BASE + $index + 1;
                $this->assertOwnedOrFree('tasks', $id, 'testpattern', self::MARKER);
                $due = $index < 24
                    ? $now->copy()->subHours(2 + $index * 9)
                    : $now->copy()->addDays(1 + ($index % 21));
                DB::table('tasks')->updateOrInsert(['id' => $id], [
                    'display_id' => $displayIds[($index * 7) % count($displayIds)],
                    'type' => $taskMix[$index], 'schtype' => $scheduleMix[$index],
                    'testpattern' => self::MARKER, 'startdate' => $due->format('Y-m-d'),
                    'starttime' => $due->format('H:i'), 'nextrun' => $due->timestamp,
                    'lastrun' => $index % 5 === 0 ? 0 : $now->copy()->subDays(14 + $index % 14)->timestamp,
                    'status' => $index % 13 === 0 ? 1 : ($index % 19 === 0 ? 2 : 0),
                    'deleted' => 0, 'disabled' => 0, 'user_id' => 1,
                    'updated_at' => $timestamp, 'created_at' => $timestamp,
                ]);
            }

            for ($index = 0; $index < 72; $index++) {
                $id = self::QA_ID_BASE + $index + 1;
                $this->assertOwnedOrFree('qa_tasks', $id, 'taskKey', self::MARKER . '-' . ($index + 1));
                $due = $index < 6
                    ? $now->copy()->subHours(3 + $index * 18)
                    : $now->copy()->addDays(1 + ($index % 28));
                DB::table('qa_tasks')->updateOrInsert(['id' => $id], [
                    'display_id' => $displayIds[($index * 11 + 3) % count($displayIds)],
                    'name' => ['Visual QA Review', 'Display Uniformity Check', 'Diagnostic QA Check'][$index % 3],
                    'taskKey' => self::MARKER . '-' . ($index + 1),
                    'freq' => ['Weekly', 'Monthly', 'Daily'][$index % 3],
                    'taskStatus' => $index % 11 === 0 ? 1 : 0,
                    'nextdate' => (string) $due->timestamp,
                    'nextdateFixed' => $due->format('Y-m-d H:i:s'),
                    'deleted' => 0, 'sync' => 0,
                    'updated_at' => $timestamp, 'created_at' => $timestamp,
                ]);
            }

            for ($index = 0; $index < 40; $index++) {
                $id = self::HISTORY_ID_BASE + $index + 1;
                $this->assertOwnedHistoryOrFree($id);
                $failed = $index % 5 === 0;
                $performed = $now->copy()->subHours(1 + $index * 3);
                DB::table('histories')->updateOrInsert(['id' => $id], [
                    'name' => self::MARKER . ' ' . ($failed ? 'QA review' : 'Calibration') . ' ' . str_pad((string) ($index + 1), 2, '0', STR_PAD_LEFT),
                    'time' => (string) $performed->timestamp,
                    'display_id' => $healthyDisplayIds[($index * 13) % count($healthyDisplayIds)],
                    'type' => 1, 'result' => $failed ? 3 : 2,
                    'header' => '{}', 'levels' => '{}', 'steps' => '{}',
                    'measurements' => '{}', 'scores' => '{}', 'disabled' => 0,
                    'created_at' => $performed->toDateTimeString(),
                    'updated_at' => $performed->toDateTimeString(),
                ]);
            }
        });
    }

    private function assertFreeId(string $table, int $id): void
    {
        if (DB::table($table)->where('id', $id)->exists()) {
            throw new RuntimeException("Reserved {$table} ID {$id} belongs to another row.");
        }
    }

    private function assertOwnedOrFree(string $table, int $id, string $column, string $marker): void
    {
        $existing = DB::table($table)->where('id', $id)->first([$column]);
        if ($existing && (string) $existing->$column !== $marker) {
            throw new RuntimeException("Reserved {$table} ID {$id} belongs to another row.");
        }
    }

    private function assertOwnedHistoryOrFree(int $id): void
    {
        $existing = DB::table('histories')->where('id', $id)->first(['name']);
        if ($existing && !str_starts_with((string) $existing->name, self::MARKER . ' ')) {
            throw new RuntimeException("Reserved histories ID {$id} belongs to another row.");
        }
    }
}
