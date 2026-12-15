<?php

namespace App\Exports;

class AllDisplaysExport extends StyledReportExport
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
            'title' => 'All Displays',
            'subtitle' => 'Connected display inventory exported from the current workspace scope.',
            'generatedAt' => now()->format('d M Y H:i'),
            'total' => $rows->count(),
            'columns' => ['Display', 'Workstation', 'Workgroup', 'Facility', 'Last Sync', 'Status'],
            'rows' => $rows->map(fn($display) => [
                $display->display_name ?? $this->displayName($display),
                $display->ws_name ?? (optional($display->workstation)->name ?: '-'),
                $display->wg_name ?? (optional(optional($display->workstation)->workgroup)->name ?: '-'),
                $display->fac_name ?? (optional(optional(optional($display->workstation)->workgroup)->facility)->name ?: '-'),
                $display->updated_at_formatted ?? '-',
                $this->displayStatusLabel($display),
            ])->values()->all(),
        ];
    }

    private function displayStatusLabel(object $display): string
    {
        if (!empty($display->excluded)) return __('Excluded');
        $labels = [];

        if ((int) ($display->status ?? 0) !== 1) {
            $labels[] = 'Not OK';
        }

        if (!empty($display->has_past_issue)) {
            $labels[] = 'Past Issue';
        }

        if (!empty($labels)) {
            return implode(', ', $labels);
        }

        if ((int) ($display->status ?? 0) === 1) {
            return 'OK';
        }

        return 'Unknown';
    }
}
