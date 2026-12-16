@if ($paginator->hasPages())
    <nav class="pagination">
        @if ($paginator->onFirstPage())
            <span class="page disabled">السابق</span>
        @else
            <a class="page" href="{{ $paginator->previousPageUrl() }}" rel="prev">السابق</a>
        @endif

        <span class="page-info">صفحة {{ $paginator->currentPage() }} من {{ $paginator->lastPage() }}</span>

        @if ($paginator->hasMorePages())
            <a class="page" href="{{ $paginator->nextPageUrl() }}" rel="next">التالي</a>
        @else
            <span class="page disabled">التالي</span>
        @endif
    </nav>
@endif
