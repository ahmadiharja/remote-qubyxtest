<?php

namespace App\Services\Reports;

/** Measured geometry from Figma Q058WJH9JLN1z0Dj2cdkUy, frame 1:23. Units are PDF points. */
final class HistoryReportLayout
{
    public const GRIDS = ['2x3' => [2, 3], '1x2' => [1, 2], '2x2' => [2, 2]];
    public const MM_PER_PT = 25.4 / 72;

    public static function geometry(array $options): array
    {
        $sizes = ['A4' => [595.28, 841.89], 'A3' => [841.89, 1190.55], 'Letter' => [612, 792]];
        [$short, $long] = $sizes[$options['paper']];
        $landscape = $options['orientation'] === 'landscape';
        [$width, $height] = $landscape ? [$long, $short] : [$short, $long];
        $scale = $width / ($landscape ? 841.89 : 595.28);
        $sidebar = ($landscape ? 257 : 205.6) * $scale;
        $gridX = $sidebar + 17 * $scale;
        $gridY = 28 * $scale;
        $gridWidth = $width - $gridX - 29 * $scale;
        $gridHeight = $height - $gridY - 43.28 * $scale;
        [$columns, $rows] = self::GRIDS[$options['grid'] ?? '2x3'];
        $gap = 9 * $scale;
        return compact('width', 'height', 'scale', 'sidebar', 'gridX', 'gridY', 'gridWidth', 'gridHeight', 'columns', 'rows', 'gap') + [
            'cellWidth' => ($gridWidth - ($columns - 1) * $gap) / $columns,
            'cellHeight' => ($gridHeight - ($rows - 1) * $gap) / $rows,
            'sideX' => 29 * $scale,
            'sideWidth' => $sidebar - 46 * $scale,
            'footerY' => $height - 35.28 * $scale,
            'signatureY' => $height - 95.28 * $scale,
        ];
    }

    public static function asset(string $name): string
    {
        if (!in_array($name, ['perfectlum-brand.svg', 'perfectlum-brand.png', 'sidebar-rule.svg', 'footer-rule.svg'], true)) {
            throw new \InvalidArgumentException('Unknown report asset.');
        }
        $mime = str_ends_with($name, '.png') ? 'image/png' : 'image/svg+xml';
        return 'data:'.$mime.';base64,' . base64_encode(file_get_contents(resource_path('reports/figma/' . $name)));
    }

    public static function box(float $x, float $y, float $width, float $height): string
    {
        $mm = fn ($value) => number_format($value * self::MM_PER_PT, 5, '.', '');
        return 'position:absolute;left:'.$mm($x).'mm;top:'.$mm($y).'mm;width:'.$mm($width).'mm;height:'.$mm($height).'mm;overflow:auto;';
    }

    /** Full values wrap; extra-long customer metadata reduces only its own spacing. */
    public static function sidebarPlan(array $document, array $geometry): array
    {
        $scale = $geometry['scale'];
        $widthFactor = $geometry['sideWidth'] / (211 * $scale);
        $groups = [];
        foreach (['Site information' => 'siteFacts', 'Recorded targets' => 'targets', 'Display information' => 'displayFacts', 'Measurement equipment' => 'equipment'] as $title => $key) {
            if (!$document[$key]) continue;
            $site = $key === 'siteFacts';
            $font = $site ? 6.6 : 6.9;
            $line = $site ? 8 : 9;
            $height = 13;
            foreach ($document[$key] as $fact) {
                $lines = max(1, (int) ceil(mb_strwidth((string) $fact['label']) * $font * .46 / (72 * $widthFactor)),
                    (int) ceil(mb_strwidth((string) $fact['value']) * $font * .46 / (126 * $widthFactor)));
                $height += $lines * $line + 2;
            }
            $groups[] = ['title' => $title, 'facts' => $document[$key], 'font' => $font, 'line' => $line, 'height' => $height - 2, 'client' => false];
        }
        $clientLines = max(1, (int) ceil(mb_strwidth($document['softwareVersion']) * 6.7 * .46 / (156 * $widthFactor)));
        $groups[] = ['title' => 'Client version:', 'facts' => [], 'font' => 6.7, 'line' => 8, 'height' => 12 + $clientLines * 8, 'client' => true];
        $total = array_sum(array_column($groups, 'height'));
        // The original auto-layout distributes a 283pt metadata stack from y=194.
        $start = max(158, 194 - max(0, $total - 283));
        $available = 477 - $start;
        $factor = min(1, $available / max(1, $total));
        $gap = max(0, ($available - $total * $factor) / (count($groups) * 2 - 1));
        $y = $start * $scale;
        foreach ($groups as &$group) {
            $group['ruleY'] = $y;
            $y += $gap * $scale;
            $group['y'] = $y;
            $group['font'] *= $factor * $scale;
            $group['line'] *= $factor * $scale;
            $group['height'] *= $factor * $scale;
            $group['factor'] = $factor * $scale;
            $y += $group['height'] + $gap * $scale;
        }
        return $groups;
    }
}
