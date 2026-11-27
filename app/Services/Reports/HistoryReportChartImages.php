<?php

namespace App\Services\Reports;

use Illuminate\Validation\ValidationException;

/** Ephemeral Chart.js exports only: no paths, URLs, SVG uploads or permanent files. */
final class HistoryReportChartImages
{
    public const MAX_CHARTS = 32;
    public const MAX_TOTAL_BYTES = 4194304;

    public function validate(array $images, array $report): array
    {
        if (!$images) return [];
        $reject = fn () => throw ValidationException::withMessages(['charts' => 'The chart export is invalid or too large. Please try again with fewer charts.']);
        if (count($images) > self::MAX_CHARTS) $reject();
        $allowed = [];
        foreach ($report['sections'] as $sectionIndex => $section) {
            foreach ($section['graphs'] ?? [] as $graphIndex => $graph) {
                if (in_array($graph['type'] ?? '', ['line','hist','chhist'], true)) $allowed[$sectionIndex.':'.$graphIndex] = true;
            }
        }
        $bytes = 0; $pixels = 0; $validated = [];
        foreach ($images as $key => $image) {
            if (!isset($allowed[$key]) || !is_string($image) || strlen($image) > 1048576 || !str_starts_with($image, 'data:image/png;base64,')) $reject();
            $decoded = base64_decode(substr($image, 22), true);
            if ($decoded === false || !str_starts_with($decoded, "\x89PNG\r\n\x1a\n")) $reject();
            $bytes += strlen($decoded);
            $size = @getimagesizefromstring($decoded);
            if (!$size || ($size[2] ?? null) !== IMAGETYPE_PNG || $size[0] < 160 || $size[1] < 100 || $size[0] > 2400 || $size[1] > 2400) $reject();
            $pixels += $size[0] * $size[1];
            if ($bytes > self::MAX_TOTAL_BYTES || $pixels > 32000000) $reject();
            // Decoding and re-encoding strips appended payloads and image metadata.
            $bitmap = @imagecreatefromstring($decoded);
            if (!$bitmap) $reject();
            ob_start(); imagepng($bitmap, null, 6); $clean = ob_get_clean(); imagedestroy($bitmap);
            $validated[$key] = 'data:image/png;base64,' . base64_encode($clean);
        }
        return $validated;
    }
}
