<?php

namespace App\Services\Operations;

use Illuminate\Support\Collection;

/** One entry per monitored display, regardless of how many reasons require follow-up. */
final class DashboardAttention
{
    public static function rows(array $monitored, Collection $qaByDisplay, array $overdue): array
    {
        $items = [];
        foreach ($monitored as $row) {
            $id = (int) $row['id'];
            $qa = $qaByDisplay->get($id);
            $failed = in_array($qa['result'] ?? '', ['failed', 'run_error'], true);
            $qaDue = ($qa['schedule'] ?? '') === 'overdue';
            $deadline = $overdue[$id] ?? null;
            $alert = (int) $row['status'] !== 1;
            if (!$failed && !$qaDue && !$deadline && !$alert) continue;

            $reasons = [];
            if ($failed) $reasons[] = $qa['result'] === 'run_error' ? 'QA run error' : 'QA failed';
            if ($alert) {
                $errors = json_decode($row['errors'] ?? '', true);
                $error = is_array($errors) ? end($errors) : null;
                $message = is_array($error) ? ($error['text'] ?? $error['error'] ?? $error['message'] ?? '') : $error;
                $reasons[] = self::error(is_string($message) ? $message : '');
            }
            if ($deadline) {
                $reasons[] = 'Due since '.TaskSyncPresentation::time($deadline, 'UTC', true);
            } elseif ($qaDue) {
                $reasons[] = 'QA overdue';
            }
            $items[] = [
                'id' => $id,
                'display' => trim($row['manufacturer'].' '.$row['model']) ?: 'Display #'.$id,
                'serial' => $row['serial'],
                'path' => implode(' / ', [$row['fac_name'], $row['wg_name'], $row['ws_name']]),
                'reason' => implode(' · ', array_unique($reasons)),
                'openTasks' => !$alert && !$failed,
                'due' => $deadline,
            ];
        }
        usort($items, static fn ($a, $b) =>
            ($a['openTasks'] <=> $b['openTasks']) ?: (($a['due'] ?? PHP_INT_MAX) <=> ($b['due'] ?? PHP_INT_MAX))
            ?: strnatcasecmp($a['display'], $b['display']) ?: ($a['id'] <=> $b['id']));
        return $items;
    }

    public static function error(string $text): string
    {
        $text = trim($text);
        if (preg_match('/^(?:AAPM Error|GSDF deviation)\s*:\s*(\d+(?:[.,]\d+)?)\s*%?\s*>\s*(\d+(?:[.,]\d+)?)\s*%?$/i', $text, $matches)) {
            $numbers = array_map(static fn ($n) => str_replace(',', '.', $n), $matches);
            // Preserve the supplied precision, including results very close to a limit.
            return "GSDF deviation {$numbers[1]}% (limit {$numbers[2]}%)";
        }
        if (strcasecmp($text, 'QA Steps Not OK') === 0) return 'One or more QA checks failed';

        return $text !== '' ? $text : 'Device alert';
    }
}
