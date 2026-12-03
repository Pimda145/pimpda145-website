@if(($meta['last_page'] ?? 1) > 1)
    <nav class="pagination" aria-label="Navigasi halaman">
        @if(($meta['current_page'] ?? 1) > 1)
            <a class="btn" href="{{ request()->fullUrlWithQuery(['page' => $meta['current_page'] - 1]) }}" rel="prev">&laquo; Sebelumnya</a>
        @else
            <span class="btn" aria-disabled="true">&laquo; Sebelumnya</span>
        @endif
        <span class="pagination-info" aria-current="page">
            Halaman {{ $meta['current_page'] }} dari {{ $meta['last_page'] }} ({{ $meta['total'] }} data)
        </span>
        @if(($meta['current_page'] ?? 1) < ($meta['last_page'] ?? 1))
            <a class="btn" href="{{ request()->fullUrlWithQuery(['page' => $meta['current_page'] + 1]) }}" rel="next">Berikutnya &raquo;</a>
        @else
            <span class="btn" aria-disabled="true">Berikutnya &raquo;</span>
        @endif
    </nav>
@else
    <p class="muted">Total {{ $meta['total'] ?? 0 }} data.</p>
@endif
