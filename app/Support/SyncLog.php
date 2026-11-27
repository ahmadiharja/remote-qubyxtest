<?php

namespace App\Support;

use Monolog\Handler\RotatingFileHandler;
use Monolog\Logger;
use Monolog\LogRecord;

final class SyncLog
{
    public static function make(): Logger
    {
        $logger = new Logger('sync');
        // The filename never contains untrusted login names. Old raw logs are left intact.
        $logger->pushHandler(new RotatingFileHandler(storage_path('logs/sync-safe.log'), 14, Logger::INFO, true, 0600, true));
        $logger->pushProcessor(static function (LogRecord $record): LogRecord {
            $message = $record->message;
            $context = [];
            if (in_array($message, ['sync_request', 'sync_response'], true)) {
                foreach (['action', 'result', 'facility_id', 'workstation_id', 'rows'] as $key) {
                    $value = $record->context[$key] ?? null;
                    if ($key === 'action') {
                        if (is_string($value) && preg_match('/^[A-Z]{0,24}$/D', $value)) $context[$key] = $value;
                    } elseif (is_numeric($value)) $context[$key] = (int) $value;
                }
            } elseif (in_array($message, ['sync_display_hours_rejected', 'sync_display_hours_quarantined'], true)) {
                foreach (['facility_id', 'workstation_id'] as $key) {
                    if (is_numeric($record->context[$key] ?? null)) $context[$key] = (int) $record->context[$key];
                }
                if (in_array($record->context['reason'] ?? null, ['invalid_display', 'invalid_date', 'invalid_duration'], true)) {
                    $context['reason'] = $record->context['reason'];
                }
                $shapes = $record->context['date_shapes'] ?? '';
                if (is_string($shapes) && preg_match('/^[#A.\/ :+?|\-]{0,163}$/D', $shapes)) $context['date_shapes'] = $shapes;
            } elseif ($message === 'sync_rejection') {
                foreach (['action', 'result', 'facility_id'] as $key) {
                    $value = $record->context[$key] ?? null;
                    if ($key === 'action') {
                        if (is_string($value) && preg_match('/^[A-Z]{0,24}$/D', $value)) $context[$key] = $value;
                    } elseif (is_numeric($value)) $context[$key] = (int) $value;
                }
                $reasons = ['login_not_found', 'credential_mismatch', 'account_disabled', 'auth_state_changed',
                    'unregistered_workstation_key', 'workstation_registered_elsewhere', 'registration_state_changed', 'diagnostics_unavailable'];
                if (in_array($record->context['reason'] ?? null, $reasons, true)) $context['reason'] = $record->context['reason'];
                foreach (['username_token', 'workstation_token'] as $key) {
                    $value = $record->context[$key] ?? null;
                    if (is_string($value) && preg_match('/^[a-f0-9]{24}$/D', $value)) $context[$key] = $value;
                }
                // Username matches are candidates, not an authenticated account.
                foreach (['username_user_ids', 'username_facility_ids', 'exact_key_workstation_ids', 'exact_key_facility_ids'] as $key) {
                    $values = $record->context[$key] ?? [];
                    if (!is_array($values)) continue;
                    $context[$key] = array_slice(array_values(array_unique(array_map('intval', array_filter($values, 'is_numeric')))), 0, 10);
                }
            } elseif (preg_match('/^DEBUG: ([A-Z_]+)(?: |\{|$)/', $message, $match)) {
                $message = $match[1];
            } else {
                // Legacy diagnostic strings may embed keys, passwords or preference payloads.
                $message = 'sync_diagnostic';
            }
            return $record->with(message: $message, context: $context, extra: []);
        });
        return $logger;
    }
}
