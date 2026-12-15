<section class="ld-panel">
    <div class="ld-panel-head"><h2>{{ __('Recent events') }}</h2><span>{{ $timezone }}</span></div>
    @if($events->isNotEmpty())
        <div class="ld-scroll">
            <table class="ld-adaptive">
                <thead><tr><th>{{ __('Time') }}</th><th>{{ __('Event') }}</th><th>{{ __('Details') }}</th></tr></thead>
                <tbody>
                    @foreach($events as $event)
                        <tr>
                            <td class="ld-date" data-label="{{ __('Time') }}">{{ $event['at'] }}</td>
                            <td data-label="{{ __('Event') }}">{{ $event['name'] }}</td>
                            <td data-label="{{ __('Details') }}">
                                @if($event['historyId'])
                                    <a class="ld-link" href="{{ \App\Support\ModalNavigation::url('history', $event['historyId']) }}">{{ $event['detail'] }} <i data-lucide="arrow-up-right"></i></a>
                                @else
                                    {{ $event['detail'] }}
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @else
        <p class="ld-empty">{{ __('No events recorded for this workstation.') }}</p>
    @endif
</section>
