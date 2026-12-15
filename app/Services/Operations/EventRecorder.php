<?php

namespace App\Services\Operations;

use App\Models\OperationsEvent;
use Carbon\CarbonInterface;

/** Inserts audit events with structured, non-secret metadata only. */
final class EventRecorder
{
    private const INTEGER_KEYS = [
        'facility_id', 'workgroup_id', 'workstation_id', 'display_id', 'task_id',
        'policy_id', 'policy_version', 'assignment_id', 'incident_id', 'action_id',
        'affected_count', 'attempt_count', 'revision', 'previous_display_run',
    ];

    private const BOOLEAN_KEYS = ['supported', 'confirmed', 'online'];

    private const ENUM_KEYS = [
        'outcome' => ['created', 'updated', 'sent', 'accepted', 'rejected', 'failed', 'succeeded', 'canceled', 'expired'],
        'transport' => ['legacy', 'agent_v1', 'none'],
        'scope_type' => ['facility', 'workgroup', 'workstation', 'display'],
        'policy_kind' => ['qa', 'calibration', 'ambient'],
    ];

    public function record(
        ?int $facilityId,
        ?int $actorUserId,
        string $source,
        string $eventType,
        string $subjectType,
        ?int $subjectId,
        string $summary,
        array $metadata = [],
        ?CarbonInterface $occurredAt = null,
    ): OperationsEvent {
        if (($facilityId !== null && $facilityId < 1) || ($actorUserId !== null && $actorUserId < 1) || ($subjectId !== null && $subjectId < 1)) {
            throw new \InvalidArgumentException('Audit IDs must be positive.');
        }
        foreach ([$source, $eventType, $subjectType] as $identifier) {
            if (!preg_match('/\A[a-z][a-z0-9_.-]{0,63}\z/', $identifier)) {
                throw new \InvalidArgumentException('Invalid audit identifier.');
            }
        }
        if ($summary === '' || mb_strlen($summary) > 240) {
            throw new \InvalidArgumentException('Audit summary must be a short static description.');
        }

        return OperationsEvent::create([
            'facility_id' => $facilityId,
            'actor_user_id' => $actorUserId,
            'source' => $source,
            'event_type' => $eventType,
            'subject_type' => $subjectType,
            'subject_id' => $subjectId,
            'summary' => $summary,
            'metadata' => $this->safeMetadata($metadata),
            'occurred_at' => $occurredAt ?? now(),
        ]);
    }

    public function safeMetadata(array $metadata): array
    {
        $safe = [];
        foreach (self::INTEGER_KEYS as $key) {
            if (isset($metadata[$key]) && is_int($metadata[$key]) && $metadata[$key] >= 0) {
                $safe[$key] = $metadata[$key];
            }
        }
        foreach (self::BOOLEAN_KEYS as $key) {
            if (isset($metadata[$key]) && is_bool($metadata[$key])) {
                $safe[$key] = $metadata[$key];
            }
        }
        foreach (self::ENUM_KEYS as $key => $values) {
            if (isset($metadata[$key]) && is_string($metadata[$key]) && in_array($metadata[$key], $values, true)) {
                $safe[$key] = $metadata[$key];
            }
        }

        return $safe;
    }
}
