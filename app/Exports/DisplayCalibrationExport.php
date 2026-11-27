<?php

namespace App\Exports;

class DisplayCalibrationExport extends StyledReportExport
{
    private $_data, $_from, $_to, $_site;

    public function __construct($data, $from, $to, $site) {
        $this->_data = $data;
        $this->_from = $from;
        $this->_to = $to;
        $this->_site = $site;
    }

    protected function report(): array
    {
        $rows = $this->collection($this->_data);

        return [
            'title' => 'Display Calibration Schedules',
            'subtitle' => 'Calibration tasks exported from the selected display scope.',
            'generatedAt' => now()->format('d M Y H:i'),
            'total' => $rows->count(),
            'columns' => ['Display', 'Workstation', 'Workgroup', 'Facility', 'Task Type', 'Schedule Type', 'Due Date'],
            'rows' => $rows->map(fn($task) => [
                $task->display_name ?? $this->displayName($task->display),
                $task->ws_name ?? (optional(optional($task->display)->workstation)->name ?: '-'),
                $task->wg_name ?? (optional(optional(optional($task->display)->workstation)->workgroup)->name ?: '-'),
                $task->fac_name ?? (optional(optional(optional(optional($task->display)->workstation)->workgroup)->facility)->name ?: '-'),
                $task->task_name ?? (optional($task->taskType)->title ?: ($task->type ?? '-')),
                $task->schedule_name ?? (optional($task->ScheduleType)->title ?: ($task->schtype ?? '-')),
                $task->due_at_formatted ?? $this->dueDateForTask($task),
            ])->values()->all(),
        ];
    }
}
