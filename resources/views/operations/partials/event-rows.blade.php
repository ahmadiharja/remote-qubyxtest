@php
    $eventLabel = static fn ($value) => ucfirst(preg_replace('/\bqa\b/i', 'QA', str_replace(['.', '_', '-'], ' ', (string) $value)));
    $sourceLabels = ['web' => 'Web', 'legacy_sync' => 'PC client sync', 'reconcile' => 'Reconciliation'];
@endphp
@forelse($events as $event)
    <tr>
        <td class="tabular-nums">{{ \Carbon\Carbon::parse($event->occurred_at, 'UTC')->setTimezone(\App\Support\ViewerClock::timezone())->format('d M Y H:i:s') }}</td>
        <td class="font-medium">{{ $eventLabel($event->event_type) }}</td>
        <td>{{ $eventLabel($event->subject_type) }}{{ $event->subject_id ? ' #'.$event->subject_id : '' }}</td>
        <td>{{ $sourceLabels[$event->source] ?? $eventLabel($event->source) }}
            <div class="op-muted">{{ $event->actor_user_id ? ($actors[$event->actor_user_id] ?? 'User #'.$event->actor_user_id) : 'System' }}</div>
        </td>
        <td>{{ $event->summary }}
            <details class="ui-event-metadata"><summary>Details</summary>
                <div>{{ $event->event_type }} @if($event->actor_user_id)· User #{{ $event->actor_user_id }}@endif</div>
                @if($metadata = json_decode($event->metadata ?? '', true))
                    <pre>{{ json_encode($metadata, JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT) }}</pre>
                @endif
            </details>
        </td>
    </tr>
@empty
    <tr><td colspan="5"><x-ui-empty-state icon="list" title="No events in this scope" message="Adjust the dates or search to explore the event log." /></td></tr>
@endforelse
