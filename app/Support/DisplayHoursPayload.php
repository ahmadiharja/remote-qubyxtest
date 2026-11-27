<?php

namespace App\Support;

use DateTimeImmutable;
use DateTimeZone;
use InvalidArgumentException;

final class DisplayHoursPayload
{
    /** Separate invalid records without inventing a date or discarding their values. */
    public static function partition(array $data): array
    {
        $valid = $invalid = [];
        foreach ($data as $clientId => $records) {
            if (!preg_match('/^\d+$/D', (string) $clientId) || !is_array($records)) {
                throw new InvalidArgumentException('invalid_display');
            }
            foreach ($records as $record) {
                if (!is_array($record)) throw new InvalidArgumentException('invalid_date');
                try {
                    $valid[$clientId][] = self::normalize([$clientId => [$record]])[$clientId][0];
                } catch (InvalidArgumentException $e) {
                    $invalid[$clientId][] = ['reason' => $e->getMessage(),
                        'record' => array_intersect_key($record, ['date' => true, 'hours' => true])];
                }
            }
        }
        return ['valid' => $valid, 'invalid' => $invalid];
    }

    /** The native field is named "hours", but its value is elapsed seconds. */
    public static function normalize(array $data): array
    {
        $result = [];
        foreach ($data as $clientId => $records) {
            if (!preg_match('/^\d+$/D', (string) $clientId) || !is_array($records)) {
                throw new InvalidArgumentException('invalid_display');
            }
            $result[$clientId] = [];
            foreach ($records as $record) {
                if (!is_array($record) || !is_string($record['date'] ?? null)) {
                    throw new InvalidArgumentException('invalid_date');
                }
                $date = trim($record['date']);
                // Accept unambiguous year-first dates only. Never guess day/month order.
                if (!preg_match('/^(\d{4})([.\/-])(\d{1,2})\2(\d{1,2})$/D', $date, $parts)
                    || (int) $parts[1] < 1000
                    || !checkdate((int) $parts[3], (int) $parts[4], (int) $parts[1])) {
                    throw new InvalidArgumentException('invalid_date');
                }
                $seconds = $record['hours'] ?? null;
                if ((!is_int($seconds) && !is_string($seconds))
                    || !preg_match('/^\d+$/D', (string) $seconds)
                    || strlen((string) $seconds) > 20 || (float) $seconds > 2147483647) {
                    throw new InvalidArgumentException('invalid_duration');
                }
                $start = DateTimeImmutable::createFromFormat('!Y-m-d', sprintf('%04d-%02d-%02d',
                    (int) $parts[1], (int) $parts[3], (int) $parts[4]), new DateTimeZone('UTC'));
                $end = $start->modify('+'.(int) $seconds.' seconds');
                if ((int) $end->format('Y') > 9999) {
                    throw new InvalidArgumentException('invalid_duration');
                }
                $result[$clientId][] = ['start' => $start->format('Y-m-d H:i:s'),
                    'end' => $end->format('Y-m-d H:i:s'), 'duration' => (int) $seconds];
            }
        }
        return $result;
    }

    public static function dateShapes(array $data): string
    {
        $shapes = [];
        foreach ($data as $records) {
            if (!is_array($records)) continue;
            foreach ($records as $record) {
                if (!is_array($record) || !is_string($record['date'] ?? null)) continue;
                // No dates, names, credentials or raw payloads are retained in diagnostics.
                $shape = preg_replace(['/\d/', '/[A-Za-z]/', '/[^#A.\/ :+\-]/'], ['#', 'A', '?'], substr($record['date'], 0, 40));
                $shapes[$shape] = true;
                if (count($shapes) >= 4) break 2;
            }
        }
        return implode('|', array_keys($shapes));
    }
}
