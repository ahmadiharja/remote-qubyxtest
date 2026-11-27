<?php

namespace App\Exports;

/** A validated, scoped table snapshot; values are bound as text in the XLSX. */
final class WorkspaceTableExport extends StyledReportExport
{
    public function __construct(private array $snapshot) {}

    protected function report(): array { return $this->snapshot; }

    public function array(): array
    {
        $rows = parent::array();
        $report = $this->compiledReport();
        $rows[2] = ['Generated '.$report['generatedAt'].' | '.$report['total'].' records'];
        return $rows;
    }

    public function registerEvents(): array
    {
        $events = parent::registerEvents();
        $base = $events[\Maatwebsite\Excel\Events\AfterSheet::class];
        $events[\Maatwebsite\Excel\Events\AfterSheet::class] = function ($event) use ($base) {
            $base($event);
            // The shared report header styles four metadata cells. A custom
            // table with fewer columns must not gain empty exported columns.
            $sheet = $event->sheet->getDelegate();
            $count = count($this->compiledReport()['columns']);
            $highest = \PhpOffice\PhpSpreadsheet\Cell\Coordinate::columnIndexFromString($sheet->getHighestColumn());
            if ($highest > $count) $sheet->removeColumnByIndex($count + 1, $highest - $count);
        };
        return $events;
    }
}
