@props([
    'paginator' => null,
])
@if ($paginator && $paginator->hasPages())
    <div class="data-table__footer">
        <div>
            Menampilkan <strong>{{ $paginator->firstItem() ?? 0 }}</strong> – <strong>{{ $paginator->lastItem() ?? 0 }}</strong> dari <strong>{{ $paginator->total() }}</strong> data
        </div>
        <nav class="pagination-nav" aria-label="Navigasi Halaman">
            @if ($paginator->onFirstPage())
                <span class="btn btn--secondary btn--sm" aria-disabled="true">Sebelumnya</span>
            @else
                <a href="{{ $paginator->previousPageUrl() }}" class="btn btn--secondary btn--sm">Sebelumnya</a>
            @endif

            @if ($paginator->hasMorePages())
                <a href="{{ $paginator->nextPageUrl() }}" class="btn btn--secondary btn--sm">Berikutnya</a>
            @else
                <span class="btn btn--secondary btn--sm" aria-disabled="true">Berikutnya</span>
            @endif
        </nav>
    </div>
@endif

