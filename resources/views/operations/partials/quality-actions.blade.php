<div class="qaw-heading-actions">
    <button type="button" class="op-btn" data-policy-guide-open><i data-lucide="book-open" aria-hidden="true"></i>Policy guide</button>
    @if(request()->routeIs('operations.overview'))
        <a class="op-btn op-btn-primary" href="{{ route('operations.policies', array_filter(['facility_id' => $filters['facility_id'] ?? null, 'kind' => 'qa'])) }}">Manage policies <i data-lucide="arrow-right" aria-hidden="true"></i></a>
    @else
        <a class="op-btn" href="{{ route('operations.overview') }}">View QA results</a>
    @endif
</div>
