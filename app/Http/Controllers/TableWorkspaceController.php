<?php

namespace App\Http\Controllers;

use App\Exports\WorkspaceTableExport;
use App\Services\TableWorkspaceSnapshot;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Maatwebsite\Excel\Facades\Excel;

final class TableWorkspaceController extends Controller
{
    public function export(Request $request, string $table, TableWorkspaceSnapshot $snapshot)
    {
        $format = $request->input('format');
        abort_unless(in_array($format, ['xlsx','pdf'], true), 422, 'Choose XLSX or PDF.');
        $report = $snapshot->report($request, $table);
        $filename = Str::slug($report['title']).'-'.now()->format('Ymd-His');
        $response = $format === 'xlsx'
            ? Excel::download(new WorkspaceTableExport($report), $filename.'.xlsx')
            : app(ReportsController::class)->exportPdf($filename, [], 'reports.table_pdf', $report);
        $response->headers->set('Cache-Control', 'private, no-store');
        return $response;
    }
}
