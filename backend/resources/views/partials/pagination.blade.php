@if ($paginator->hasPages())
    <nav class="pagination" aria-label="Pagination">
        @if ($paginator->onFirstPage())
            <span class="btn btn-secondary is-disabled">{{ __('admin.common.previous') }}</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" class="btn btn-secondary" rel="prev">{{ __('admin.common.previous') }}</a>
        @endif

        <span class="pagination-info">{{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}</span>

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" class="btn btn-secondary" rel="next">{{ __('admin.common.next') }}</a>
        @else
            <span class="btn btn-secondary is-disabled">{{ __('admin.common.next') }}</span>
        @endif
    </nav>
@endif
