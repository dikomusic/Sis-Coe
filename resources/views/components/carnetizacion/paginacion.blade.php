@props(['paginador'])
@if ($paginador->hasPages())
    <nav class="paginacion" aria-label="Páginas">
        <span>{{ number_format($paginador->firstItem(), 0, ',', '.') }}–{{ number_format($paginador->lastItem(), 0, ',', '.') }} de {{ number_format($paginador->total(), 0, ',', '.') }}</span>
        <span class="fila">
            @if ($paginador->onFirstPage())
                <span class="btn btn-chico" aria-disabled="true">Anterior</span>
            @else
                <a class="btn btn-chico" href="{{ $paginador->previousPageUrl() }}" rel="prev">Anterior</a>
            @endif
            <span>Página {{ $paginador->currentPage() }} de {{ $paginador->lastPage() }}</span>
            @if ($paginador->hasMorePages())
                <a class="btn btn-chico" href="{{ $paginador->nextPageUrl() }}" rel="next">Siguiente</a>
            @else
                <span class="btn btn-chico" aria-disabled="true">Siguiente</span>
            @endif
        </span>
    </nav>
@endif
