@if ($paginator->hasPages())
    <div class="inv-pager">
        @if ($paginator->onFirstPage())
            <span></span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" class="btn ghost sm">&larr; Sebelumnya</a>
        @endif

        <span>Hal. {{ $paginator->currentPage() }} / {{ $paginator->lastPage() }}</span>

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" class="btn ghost sm">Berikutnya &rarr;</a>
        @else
            <span></span>
        @endif
    </div>
@endif
