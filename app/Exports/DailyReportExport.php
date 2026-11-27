<?php

namespace App\Exports;

class DailyReportExport extends StyledReportExport
{
    public function __construct(
        private string $facilityName,
        private array $report = []
    ) {
    }

    protected function report(): array
    {
        $dateLabel = $this->report['date_label'] ?? now()->format('d M Y');
        $summary = $this->report['summary'] ?? [];
        $rows = [];
        foreach (['no_result'=>'Displays with no result', 'not_applicable'=>'Displays not applicable'] as $key=>$label) {
            $rows[] = ['section'=>'Summary','item'=>$label,'display'=>'-','scope'=>$this->facilityName,
                'when'=>$dateLabel,'details'=>(string) ($summary[$key] ?? 0)];
        }

        $rows[] = [
            'section' => 'Summary',
            'item' => 'Displays monitored',
            'display' => '-',
            'scope' => $this->facilityName,
            'when' => $dateLabel,
            'details' => (string) ($summary['total_displays'] ?? 0),
        ];
        $rows[] = [
            'section' => 'Summary',
            'item' => 'Displays OK',
            'display' => '-',
            'scope' => $this->facilityName,
            'when' => $dateLabel,
            'details' => (string) ($summary['ok'] ?? 0),
        ];
        $rows[] = [
            'section' => 'Summary',
            'item' => 'Displays not OK',
            'display' => '-',
            'scope' => $this->facilityName,
            'when' => $dateLabel,
            'details' => (string) ($summary['not_ok'] ?? 0),
        ];
        $rows[] = [
            'section' => 'Summary',
            'item' => 'Due tasks',
            'display' => '-',
            'scope' => $this->facilityName,
            'when' => $dateLabel,
            'details' => (string) ($summary['due'] ?? 0),
        ];

        foreach (($this->report['not_ok_displays'] ?? []) as $display) {
            $rows[] = [
                'section' => 'Needs attention',
                'item' => $display['last_error_task'] ?? 'Display alert',
                'display' => trim(($display['model'] ?? '') . ' (' . ($display['serial'] ?? '-') . ')'),
                'scope' => trim(($display['facility'] ?? '-') . ' / ' . ($display['workgroup'] ?? '-') . ' / ' . ($display['workstation'] ?? '-')),
                'when' => $dateLabel,
                'details' => implode(', ', $display['errors'] ?? []) ?: 'No error detail available',
            ];
        }

        foreach (($this->report['due_tasks'] ?? []) as $task) {
            $rows[] = [
                'section' => 'Due task',
                'item' => $task['task_name'] ?? '-',
                'display' => $task['display'] ?? '-',
                'scope' => trim(($task['facility'] ?? '-') . ' / ' . ($task['workgroup'] ?? '-') . ' / ' . ($task['workstation'] ?? '-')),
                'when' => $task['due_at'] ?? '-',
                'details' => 'Pending action',
            ];
        }

        foreach (($this->report['performed_tasks'] ?? []) as $task) {
            $rows[] = [
                'section' => 'Completed task',
                'item' => $task['task_name'] ?? '-',
                'display' => $task['display'] ?? '-',
                'scope' => trim(($this->facilityName ?: '-') . ' / ' . ($task['workstation'] ?? '-')),
                'when' => $task['performed_on'] ?? '-',
                'details' => 'Next due: ' . ($task['next_due'] ?? '-'),
            ];
        }

        foreach (($this->report['pending_tasks'] ?? []) as $task) {
            $rows[] = [
                'section' => 'Pending task',
                'item' => $task['task_name'] ?? '-',
                'display' => $task['display'] ?? '-',
                'scope' => trim(($this->facilityName ?: '-') . ' / ' . ($task['workstation'] ?? '-')),
                'when' => $task['scheduled_for'] ?? '-',
                'details' => 'Still pending',
            ];
        }

        return [
            'title' => 'Daily Report - ' . $this->facilityName,
            'subtitle' => 'Operational summary for ' . $dateLabel,
            'generatedAt' => now()->format('d M Y H:i'),
            'total' => count($rows),
            'columns' => ['Section', 'Item', 'Display', 'Scope', 'Date / Time', 'Details'],
            'rows' => array_map(fn ($row) => [
                'section' => $row['section'],
                'item' => $row['item'],
                'display' => $row['display'],
                'scope' => $row['scope'],
                'when' => $row['when'],
                'details' => $row['details'],
            ], $rows),
        ];
    }
}
