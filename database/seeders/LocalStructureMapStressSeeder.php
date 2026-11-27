<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class LocalStructureMapStressSeeder extends Seeder
{
    private const FACILITY_ID = 900001;
    private const GROUP_ID_BASE = 910000;
    private const STATION_ID_BASE = 920000;
    private const DISPLAY_ID_BASE = 930000;
    private const MARKER = 'LOCAL-STRUCTURE-MAP-STRESS-V1';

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
            throw new RuntimeException('LocalStructureMapStressSeeder may only run against the isolated local demo database.');
        }

        $now = now()->toDateTimeString();
        $facility = [
            'id' => self::FACILITY_ID,
            'name' => 'Diagram Stress Lab',
            'description' => self::MARKER . ' — synthetic hierarchy for local map testing',
            'location' => 'Jakarta Test Campus',
            'timezone' => 'Asia/Jakarta',
            'user_id' => 1,
            'created_at' => $now,
            'updated_at' => $now,
        ];
        $groups = [];
        $stations = [];
        $displays = [];
        $stationSequence = 0;
        $displaySequence = 0;
        $areas = ['Color QA', 'Calibration', 'Packaging', 'Operations', 'Visual Review', 'Diagnostics'];
        $models = ['UltraSharp U2723QE', 'ProArt PA278QV'];

        for ($groupNumber = 1; $groupNumber <= 24; $groupNumber++) {
            $groupId = self::GROUP_ID_BASE + $groupNumber;
            $groups[] = [
                'id' => $groupId,
                'name' => sprintf('Diagram Stress Group %02d', $groupNumber),
                'facility_id' => self::FACILITY_ID,
                'user_id' => 1,
                'fax' => self::MARKER,
                'created_at' => $now,
                'updated_at' => $now,
            ];

            $stationCount = $groupNumber === 1 ? 32 : 2;
            for ($stationNumber = 1; $stationNumber <= $stationCount; $stationNumber++) {
                $stationId = self::STATION_ID_BASE + ++$stationSequence;
                $stationCode = sprintf('G%02d-WS%02d', $groupNumber, $stationNumber);
                $stations[] = [
                    'id' => $stationId,
                    'name' => sprintf('Lab %s - %s', $stationCode, $areas[($stationNumber - 1) % count($areas)]),
                    'workstation_key' => self::MARKER . '-' . $stationCode,
                    'workgroup_id' => $groupId,
                    'computer_name' => 'LAB-' . $stationCode,
                    'department' => 'Diagram Test Lab',
                    'location' => 'Jakarta Test Campus',
                    'last_connected' => $now,
                    'user_id' => 1,
                    'app' => 'perfectlum',
                    'created_at' => $now,
                    'updated_at' => $now,
                ];

                for ($displayNumber = 1; $displayNumber <= 2; $displayNumber++) {
                    $displayId = self::DISPLAY_ID_BASE + ++$displaySequence;
                    $needsAttention = ($stationSequence + $displayNumber) % 5 === 0;
                    $displays[] = [
                        'id' => $displayId,
                        'manufacturer' => $displayNumber === 1 ? 'Dell' : 'ASUS',
                        'model' => $models[$displayNumber - 1],
                        'serial' => self::MARKER . '-' . $stationCode . '-D' . $displayNumber,
                        'width' => '2560',
                        'height' => '1440',
                        'active' => 1,
                        'connected' => 1,
                        'workstation_id' => $stationId,
                        'user_id' => 1,
                        'errors' => '{}',
                        'status' => $needsAttention ? 2 : 1,
                        'app' => 'perfectlum',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                }
            }
        }

        DB::transaction(function () use ($facility, $groups, $stations, $displays): void {
            $this->insertOwnedRows('facilities', [$facility], function ($existing, $expected): bool {
                return $existing->description === $expected['description'];
            });
            $this->insertOwnedRows('workgroups', $groups, function ($existing, $expected): bool {
                return $existing->fax === self::MARKER && (int) $existing->facility_id === $expected['facility_id'];
            });
            $this->insertOwnedRows('workstations', $stations, function ($existing, $expected): bool {
                return $existing->workstation_key === $expected['workstation_key'] &&
                    (int) $existing->workgroup_id === $expected['workgroup_id'];
            });
            $this->insertOwnedRows('displays', $displays, function ($existing, $expected): bool {
                return $existing->serial === $expected['serial'] &&
                    (int) $existing->workstation_id === $expected['workstation_id'];
            });
        });
    }

    private function insertOwnedRows(string $table, array $rows, callable $isOwned): void
    {
        $existing = DB::table($table)->whereIn('id', array_column($rows, 'id'))->get()->keyBy('id');
        $missing = [];

        foreach ($rows as $row) {
            $found = $existing->get($row['id']);
            if ($found && !$isOwned($found, $row)) {
                throw new RuntimeException("Reserved {$table} ID {$row['id']} belongs to another row; no data was changed.");
            }
            if (!$found) {
                $missing[] = $row;
            }
        }

        foreach (array_chunk($missing, 100) as $chunk) {
            DB::table($table)->insert($chunk);
        }
    }
}
