@if ($paginator->hasPages())
    <nav aria-label="{{ __('Pagination Navigation') }}" class="pagination-pills">
        @if ($paginator->onFirstPage())
            <span class="pagination-pill pagination-pill-arrow opacity-40" aria-disabled="true" aria-label="{{ trans('website.paginator.previous') }}">←</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev" class="pagination-pill pagination-pill-arrow" aria-label="{{ trans('website.paginator.previous') }}">←</a>
        @endif
        @foreach ($elements as $element)
            @if (is_string($element))
                <span class="pagination-pill" aria-disabled="true">{{ $element }}</span>
            @endif
            @if (is_array($element))
                @foreach ($element as $page => $url)
                    @if ($page == $paginator->currentPage())
                        <span class="pagination-pill bg-surface-inverse text-surface-inverse-foreground" aria-current="page">{{ $page }}</span>
                    @else
                        <a href="{{ $url }}" class="pagination-pill" aria-label="{{ __('Go to page :page', ['page' => $page]) }}">{{ $page }}</a>
                    @endif
                @endforeach
            @endif
        @endforeach
        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next" class="pagination-pill pagination-pill-arrow" aria-label="{{ trans('website.paginator.next') }}">→</a>
        @else
            <span class="pagination-pill pagination-pill-arrow opacity-40" aria-disabled="true" aria-label="{{ trans('website.paginator.next') }}">→</span>
        @endif
    </nav>
@endif
