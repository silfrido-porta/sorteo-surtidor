@if ($paginator->hasPages())
    <nav class="pagination" aria-label="Páginas">
        @if ($paginator->onFirstPage())
            <span class="disabled">← Anterior</span>
        @else
            <a href="{{ $paginator->previousPageUrl() }}" rel="prev">← Anterior</a>
        @endif

        <span class="muted">Página {{ $paginator->currentPage() }} de {{ $paginator->lastPage() }}</span>

        @if ($paginator->hasMorePages())
            <a href="{{ $paginator->nextPageUrl() }}" rel="next">Siguiente →</a>
        @else
            <span class="disabled">Siguiente →</span>
        @endif
    </nav>
@endif
