@php
    $dashboardPage = $dashboardPage ?? 'overview';
    $dashboardPageTitle = match ($dashboardPage) {
        'my-dashboard' => __('My Dashboard'),
        'incidents' => __('Incidents & Event Log'),
        default => __('Display Overview'),
    };
@endphp
<div class="dashboard-page-heading">
    <h1>{{ $dashboardPageTitle }}</h1>
    <div class="dashboard-page-controls">
        @if($dashboardPage === 'my-dashboard')
        <div class="md-layout-controls dashboard-widget-controls">
            <a href="{{ route('operations.my-dashboard', request()->query()) }}">{{ __('Refresh') }}</a>
            @if($visibleWidgets->isNotEmpty())
            <span class="md-layout-hint">{{ __('Arrange widgets on a wider screen.') }}</span>
            <button class="md-arrange-button" type="button" data-layout-arrange><i data-lucide="move" aria-hidden="true"></i>{{ __('Arrange widgets') }}</button>
            <div class="md-arrange-actions" data-arrange-actions hidden><button type="button" data-layout-cancel>{{ __('Cancel') }}</button><button class="md-primary" type="button" data-layout-save>{{ __('Save layout') }}</button></div>
            @endif
            <button class="md-primary" type="button" data-widget-open><i data-lucide="plus" aria-hidden="true"></i>{{ __('Add widget') }}</button>
        </div>
        @elseif($dashboardPage === 'incidents')
        <nav class="dashboard-event-tabs" aria-label="{{ __('Incidents and event log') }}">
            @foreach(['incidents' => 'Incidents', 'events' => 'Event log'] as $tabKey => $tabLabel)
            <a href="{{ route('operations.incidents', array_merge(request()->except('tab', 'event_page', 'page'), ['tab' => $tabKey])) }}" @if($tab === $tabKey) aria-current="page" @endif>{{ __($tabLabel) }}</a>
            @endforeach
        </nav>
        @endif
        <nav class="dashboard-page-tabs" aria-label="{{ __('Dashboard pages') }}">
            <a href="{{ url('dashboard') }}" @if($dashboardPage === 'overview') aria-current="page" @endif>{{ __('Overview') }}</a>
            <a href="{{ route('operations.my-dashboard') }}" @if($dashboardPage === 'my-dashboard') aria-current="page" @endif>{{ __('My Dashboard') }}</a>
            <a href="{{ route('operations.incidents') }}" @if($dashboardPage === 'incidents') aria-current="page" @endif>{{ __('Incidents & Event Log') }}</a>
        </nav>
    </div>
</div>
