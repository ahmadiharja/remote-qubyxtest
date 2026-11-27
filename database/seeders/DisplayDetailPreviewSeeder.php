<?php

namespace Database\Seeders;

use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/** Explicit, local-only fixture for reviewing the display detail drawer. */
class DisplayDetailPreviewSeeder extends Seeder
{
    public function run(): void
    {
        if (!app()->environment('local') || DB::connection()->getDatabaseName() !== 'remoteqa_operations_preview') {
            throw new \RuntimeException('Display detail samples require the local operations preview database.');
        }

        $display = DB::table('displays')->where('serial', 'LOCAL-STRUCTURE-MAP-STRESS-V1-G24-WS02-D2')->first();
        if (!$display) {
            throw new \RuntimeException('The designated preview display was not found.');
        }

        // Fixed anchor makes rerunning the fixture idempotent.
        $anchor = Carbon::parse('2026-10-06 08:00:00', 'UTC');
        DB::transaction(function () use ($display, $anchor) {
            foreach ([210, 190, 175, 160, 145, 130, 115, 100, 90, 80, 70, 60, 50, 42, 35, 28, 24, 21, 18, 15, 12, 9, 7, 5, 3, 2, 1, 0] as $index => $days) {
                $at = $anchor->copy()->subDays($days);
                $result = $index === 27 || $index % 7 === 3 ? 3 : ($index % 9 === 4 ? 4 : ($index === 9 ? 5 : 2));
                $failed = $result === 3;
                $scores = [
                    ['name' => 'Result Max Luminance', 'limit' => '≥ 300 cd/m²', 'measured' => ($failed ? 287 : 314 + $index % 8).' cd/m²', 'answer' => $failed ? 0 : 1],
                    ['name' => 'Result Contrast Ratio', 'limit' => '≥ 1000:1', 'measured' => (1080 + ($index % 6) * 24).':1', 'answer' => 1],
                    ['name' => 'Color Temperature', 'limit' => '6500 ± 200 K', 'measured' => (6460 + ($index % 8) * 15).' K', 'answer' => 1],
                    ['name' => 'AAPM GSDF Deviation', 'limit' => '≤ 10%', 'measured' => ($failed ? '12.4' : (string) (4.2 + ($index % 5) * .6)).'%', 'answer' => $failed ? 0 : 1],
                    ['name' => 'DeltaE ab 2000 (average)', 'limit' => '≤ 2.0', 'measured' => (1.1 + ($index % 5) * .1).' dE', 'answer' => 1],
                ];
                DB::table('histories')->updateOrInsert([
                    'display_id' => $display->id,
                    'name' => sprintf('Sample · Calibration review %02d', $index + 1),
                    'regulation' => 'LOCAL-DISPLAY-DETAIL-PREVIEW-V1',
                ], [
                    'time' => (string) $at->timestamp, 'type' => 0, 'result' => $result,
                    'header' => json_encode(['elements' => ['Display' => 'ASUS ProArt PA278QV', 'Serial' => $display->serial, 'Source' => 'Sample data for interface review']]),
                    'steps' => json_encode([['name' => 'Target & Results', 'scores' => in_array($result, [2, 3]) ? $scores : [], 'questions' => []]]),
                    'levels' => '[]', 'measurements' => '[]', 'scores' => '[]',
                    'classification' => 'Sample preview', 'disabled' => 0,
                    'created_at' => $at, 'updated_at' => $at, 'deleted_at' => null,
                ]);
            }

            for ($index = 0; $index < 12; $index++) {
                $at = $anchor->copy()->subDays((11 - $index) * 7);
                DB::table('display_hours')->updateOrInsert([
                    'display_id' => $display->id, 'start' => $at->format('Y-m-d H:i:s'),
                ], [
                    'end' => $at->copy()->addHours(8), 'duration' => 1200 + $index * 42,
                    'user_id' => $display->user_id, 'created_at' => $at, 'updated_at' => $at,
                ]);
            }

            foreach ([
                'InventoryNumber' => 'SAMPLE-DISPLAY-024', 'ResolutionHorizontal' => '2560',
                'ResolutionVertical' => '1440', 'TypeOfDisplay' => 'Color', 'DisplayTechnology' => 'IPS',
                'ScreenSize' => '27', 'CurrentLUTIndex' => 'Sample D65', 'lut_names' => 'Sample D65||Sample DICOM',
                'BacklightStabilization' => '1', 'InstalationDate' => '2026.03.10',
            ] as $name => $value) {
                if (!DB::table('display_preferences')->where('display_id', (string) $display->id)->where('name', $name)->exists()) {
                    DB::table('display_preferences')->insert([
                        'display_id' => (string) $display->id, 'name' => $name, 'value' => $value,
                        'user_id' => $display->user_id, 'created_at' => $anchor, 'updated_at' => $anchor,
                    ]);
                }
            }
        });

        $this->command?->info('Display #'.$display->id.': 28 sample histories and 12 runtime snapshots are ready.');
    }
}
