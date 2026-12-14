<nav class="acciones" aria-label="Paginación">
    @if($lista->previousPageUrl())<a href="{{ $lista->previousPageUrl() }}">← Anterior</a>@endif
    <span>{{ $lista->total() }} registros · Página {{ $lista->currentPage() }} de {{ $lista->lastPage() }}</span>
    @if($lista->nextPageUrl())<a href="{{ $lista->nextPageUrl() }}">Siguiente →</a>@endif
</nav>
