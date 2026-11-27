<?php

namespace App\Services\Reports;

/** Builds a printable grid from recorded evidence; never synthesizes clinical results. */
final class HistoryReportDocument
{
    public function build(array $report, array $options, array $chartImages = []): array
    {
        $enabled = array_flip($options['sections']);
        $modules = [];
        $targets = [];
        foreach ($report['sections'] ?? [] as $sectionIndex => $section) {
            $name = $section['name'] ?? 'Results';
            if (isset($enabled['charts'])) {
                foreach ($section['graphs'] ?? [] as $graphIndex => $graph) {
                    $graph = $this->printGraph($graph);
                    $graph['image'] = $chartImages[$sectionIndex.':'.$graphIndex] ?? null;
                    if (!empty($graph['svg']) || !empty($graph['url']) || !empty($graph['image'])) {
                        $modules[] = ['kind' => 'chart', 'title' => $graph['name'] ?: $name, 'graph' => $graph];
                    }
                }
            }
            $scores = collect($section['scores'] ?? [])->all();
            foreach ($scores as $score) {
                if (count($targets) < 5 && preg_match('/calibration type|target|result max luminance|result min luminance/i', $score['name'] ?? '')
                    && !in_array(trim($score['limit'] ?? ''), ['', '-'], true)) {
                    $targets[] = ['label' => $score['name'], 'value' => $score['limit']];
                }
            }
            if (isset($enabled['measurements'])) {
                // Small bounded blocks let the PDF paginate without shrinking an entire report.
                foreach (array_chunk($scores, 8) as $index => $rows) {
                    $modules[] = ['kind' => 'scores', 'title' => $name . ($index ? ' (continued)' : ''), 'rows' => $rows];
                }
            }
            if (isset($enabled['questions'])) {
                foreach ($this->textChunks(collect($section['questions'] ?? [])->all(), 4, 360) as $index => $rows) {
                    $modules[] = ['kind' => 'questions', 'title' => $name . ($index ? ' (continued)' : ''), 'rows' => $rows];
                }
            }
            if (isset($enabled['comments']) && trim($section['comment'] ?? '') !== '') {
                foreach (mb_str_split($section['comment'], 480) as $index => $comment) {
                    $modules[] = ['kind' => 'comment', 'title' => $name . ($index ? ' (continued)' : ''), 'comment' => $comment];
                }
            }
        }
        if (!$modules) {
            $modules[] = ['kind' => 'empty', 'title' => 'Report details'];
        }

        // Metadata is repeated on every sheet, as in the Figma report family.
        [$columns, $rows] = HistoryReportLayout::GRIDS[$options['grid'] ?? '2x3'];
        $capacity = $columns * $rows;
        $pages = array_map(fn ($page) => array_chunk($page, $columns), array_chunk($modules, $capacity));
        $header = collect($report['header'] ?? []);
        $key = fn ($value) => preg_replace('/[^a-z0-9]/', '', strtolower($value));
        $recorded = $header->mapWithKeys(fn ($fact) => [$key($fact['label'] ?? '') => $fact['value'] ?? '']);
        $displayFacts = collect($report['reportFactsRight'] ?? [])->map(function ($fact) use ($recorded, $key) {
            $lookup = $key($fact['label']);
            if ($lookup === 'serialnumber') $lookup = 'displayserialnumber';
            return ['label' => $fact['label'], 'value' => $recorded[$lookup] ?? $fact['value']];
        });
        if ($recorded->has('lutinterface')) $displayFacts->push(['label' => 'LUT Interface', 'value' => $recorded['lutinterface']]);
        $available = fn ($fact) => !in_array(trim((string) ($fact['value'] ?? '')), ['', '-'], true);
        return compact('pages', 'columns', 'rows', 'targets') + [
            'signature' => isset($enabled['signature']),
            'equipment' => $header->filter(fn ($fact) => preg_match('/sensor|meter|calibrator/i', $fact['label'] ?? ''))->values()->all(),
            'displayFacts' => $displayFacts->filter($available)->values()->all(),
            'siteFacts' => collect($report['reportFactsLeft'] ?? [])->filter($available)->values()->all(),
            'softwareVersion' => $recorded['softwareversion'] ?? $report['softwareVersion'] ?? 'PerfectLum',
            'selection' => count($options['sections']) < count(HistoryReportOptions::SECTIONS) ? implode(', ', $options['sections']) : null,
            'headerFacts' => $header->reject(fn ($fact) => preg_match('/sensor|meter|calibrator/i', $fact['label'] ?? ''))->values()->all(),
        ];
    }

    private function textChunks(array $rows, int $limit, int $budget): array
    {
        $chunks = []; $chunk = []; $length = 0;
        foreach ($rows as $row) {
            $size = mb_strlen(implode(' ', array_map('strval', $row)));
            if ($chunk && (count($chunk) >= $limit || $length + $size > $budget)) {
                $chunks[] = $chunk; $chunk = []; $length = 0;
            }
            $chunk[] = $row; $length += $size;
        }
        if ($chunk) $chunks[] = $chunk;
        return $chunks;
    }

    private function printGraph(array $graph): array
    {
        if (($graph['type'] ?? '') !== 'spect') return $graph;
        // A private graph URL cannot be fetched by mPDF without the viewer's session.
        // Render the recorded 3x3 readings directly; no network request or interpolation.
        $points = collect(data_get($graph, 'lines.0.points', []))->pluck('y')->filter(fn ($v) => is_numeric($v) && is_finite((float) $v))->values();
        if ($points->count() !== 9) return array_replace($graph, ['url' => null]);
        $min = (float) $points->min(); $max = (float) $points->max();
        $svg = '<svg xmlns="http://www.w3.org/2000/svg" width="760" height="420" viewBox="0 0 760 420"><rect width="760" height="420" fill="#ffffff"/>';
        foreach ($points as $i => $value) {
            $ratio = $max > $min ? ((float) $value - $min) / ($max - $min) : .5;
            $fill = sprintf('#%02x%02x%02x', (int) (225 - $ratio * 94), (int) (243 - $ratio * 38), (int) (246 - $ratio * 28));
            $x = 32 + ($i % 3) * 232; $y = 22 + intdiv($i, 3) * 113;
            $svg .= '<rect x="'.$x.'" y="'.$y.'" width="224" height="105" fill="'.$fill.'" stroke="#cbd5e1"/>';
            $svg .= '<text x="'.($x + 112).'" y="'.($y + 59).'" font-family="DejaVu Sans" text-anchor="middle" font-size="20" fill="#123f4a">'.number_format((float) $value, 2, '.', '').'</text>';
        }
        $svg .= '<text x="32" y="393" font-family="DejaVu Sans" font-size="13" fill="#64748b">Recorded measurement grid</text></svg>';
        return array_replace($graph, ['url' => null, 'svg' => $svg]);
    }
}
