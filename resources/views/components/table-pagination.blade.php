@props(['paginator', 'label' => __('Table pagination')])

<div class="enterprise-table-pagination">
    <div class="enterprise-table-pagination-summary">
        {{ __('Showing') }} {{ $paginator->firstItem() ?? 0 }}-{{ $paginator->lastItem() ?? 0 }} {{ __('of') }} {{ $paginator->total() }} {{ __('results') }}
    </div>
    <nav class="enterprise-table-pager" aria-label="{{ $label }}">
        @if($paginator->onFirstPage())
            <button class="enterprise-table-page-button" type="button" disabled>{{ __('Previous') }}</button>
        @else
            <a class="enterprise-table-page-button" href="{{ $paginator->previousPageUrl() }}" rel="prev">{{ __('Previous') }}</a>
        @endif
        <span class="enterprise-table-page-label">{{ __('Page') }} {{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}</span>
        @if($paginator->hasMorePages())
            <a class="enterprise-table-page-button" href="{{ $paginator->nextPageUrl() }}" rel="next">{{ __('Next') }}</a>
        @else
            <button class="enterprise-table-page-button" type="button" disabled>{{ __('Next') }}</button>
        @endif
    </nav>
</div>
