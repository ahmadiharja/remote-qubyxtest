<?php

namespace App\Exports;

class WorkgroupsExport extends StyledReportExport
{
    private $_data, $_from, $_to, $_site;

    public function __construct($data, $from, $to, $site = []) {
        $this->_data = $data;
        $this->_from = $from;
        $this->_to = $to;
        $this->_site = $site;
    }

    protected function report(): array
    {
        $rows = $this->collection($this->_data);

        return [
            'title' => 'Workgroups',
            'subtitle' => 'Department and workgroup list exported from the current workspace scope.',
            'generatedAt' => now()->format('d M Y H:i'),
            'total' => $rows->count(),
            'columns' => ['Name', 'Address', 'Phone', 'Facility', 'Total Workstations', 'Total Displays', 'Status'],
            'rows' => $rows->map(fn($workgroup) => [
                $workgroup->name ?? '-',
                $workgroup->address ?? '-',
                $workgroup->phone ?? '-',
                $workgroup->fac_name ?? optional($workgroup->facility)->name ?? '-',
                $workgroup->workstations_count ?? 0,
                $workgroup->displays_count ?? 0,
                $this->workgroupStatusLabel($workgroup),
            ])->values()->all(),
        ];
    }

    private function workgroupStatusLabel(object $workgroup): string
    {
        $labels = [];

        if ((int) ($workgroup->current_issue_count ?? 0) > 0) {
            $labels[] = 'Not OK';
        }

        if ((int) ($workgroup->past_issue_count ?? 0) > 0) {
            $labels[] = 'Past Issue';
        }

        if (!empty($labels)) {
            return implode(', ', $labels);
        }

        $displaysCount = (int) ($workgroup->displays_count ?? 0);
        $okDisplaysCount = (int) ($workgroup->ok_displays_count ?? 0);

        if ($displaysCount > 0 && $okDisplaysCount === $displaysCount) {
            return 'OK';
        }

        return 'Unknown';
    }
}
