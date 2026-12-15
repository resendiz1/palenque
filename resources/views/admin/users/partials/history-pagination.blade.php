@if($paginator->hasPages())
<div class="history-pagination">
  @if($paginator->onFirstPage())
    <span class="row-action" style="opacity:.45;cursor:not-allowed">← Anterior</span>
  @else
    <button class="row-action" type="button" data-history-page="{{ $paginator->previousPageUrl() }}">← Anterior</button>
  @endif
  <small class="tiny-muted">Página {{ $paginator->currentPage() }} de {{ $paginator->lastPage() }}</small>
  @if($paginator->hasMorePages())
    <button class="row-action" type="button" data-history-page="{{ $paginator->nextPageUrl() }}">Siguiente →</button>
  @else
    <span class="row-action" style="opacity:.45;cursor:not-allowed">Siguiente →</span>
  @endif
</div>
@endif
