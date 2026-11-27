<?php

namespace App\Exports;

use Carbon\Carbon;

/** The History table's visible columns, shared by XLSX and PDF. */
class HistoryTableExport extends StyledReportExport
{
    public const COLUMNS = [
        'name' => 'Task Name',
        'pattern' => 'Pattern',
        'scope' => 'Display Scope',
        'time' => 'Performed Date/Time',
        'result' => 'Result',
        'workstation' => 'Workstation',
        'workgroup' => 'Workgroup',
        'facility' => 'Facility',
    ];

    public function __construct(private $data, private array $columns)
    {
    }

    public function array(): array
    {
        $rows = parent::array();
        $report = $this->compiledReport();
        // Metadata must not create extra columns in a narrow custom layout.
        $rows[2] = ['Generated '.$report['generatedAt'].' | '.$report['total'].' records'];

        return $rows;
    }

    public function tableReport(): array
    {
        $rows = $this->collection($this->data);

        return [
            'eyebrow' => 'History Report',
            'title' => 'History & Reports',
            'subtitle' => 'All filtered records, using the visible table columns and sort order.',
            'generatedAt' => now()->format('d M Y H:i'),
            'total' => $rows->count(),
            'columns' => array_map(fn ($key) => __(self::COLUMNS[$key]), $this->columns),
            'rows' => $rows->map(fn ($row) => array_map(
                fn ($key) => $this->tableCell($key, (array) $row), $this->columns
            ))->values()->all(),
        ];
    }

    protected function report(): array
    {
        return $this->tableReport();
    }

    private function tableCell(string $key, array $row): string|array
    {
        if ($key === 'scope') {
            return (string) ($row['displayName'] ?? '-');
        }

        if ($key === 'time') {
            $timezone = $row['timezone'] ?? 'UTC';
            try {
                $time = !empty($row['timeIso'])
                    ? Carbon::parse($row['timeIso'])->setTimezone($timezone)->format('d M Y, H:i')
                    : ($row['time'] ?? '-');
            } catch (\Throwable) {
                $time = $row['time'] ?? '-';
            }

            return $time."\n".$timezone;
        }

        if ($key === 'result') {
            $result = strtolower((string) ($row['result'] ?? 'unknown'));
            $labels = ['passed' => 'Passed', 'failed' => 'Failed', 'skipped' => 'Skipped',
                'canceled' => 'Canceled', 'excluded' => 'Excluded', 'unknown' => 'Unknown'];

            return ['value' => $labels[$result] ?? 'Unknown',
                'tone' => $result === 'passed' ? 'success' : ($result === 'failed' ? 'danger' : 'neutral')];
        }

        $field = match ($key) {
            'workstation' => 'wsName', 'workgroup' => 'wgName', 'facility' => 'facName', default => $key,
        };

        return (string) ($row[$field] ?? '-');
    }
}
