@if($paginator->hasPages())
    <nav class="pagination" aria-label="Navigasi halaman">
        @if($paginator->onFirstPage())
            <span class="btn" aria-disabled="true">&laquo; Sebelumnya</span>
        @else
            <a class="btn" href="{{ $paginator->previousPageUrl() }}" rel="prev">&laquo; Sebelumnya</a>
        @endif

        <span class="pagination-info" aria-current="page">
            Halaman {{ $paginator->currentPage() }} dari {{ $paginator->lastPage() }}
            ({{ $paginator->total() }} data)
        </span>

        @if($paginator->hasMorePages())
            <a class="btn" href="{{ $paginator->nextPageUrl() }}" rel="next">Berikutnya &raquo;</a>
        @else
            <span class="btn" aria-disabled="true">Berikutnya &raquo;</span>
        @endif
    </nav>
@endif
