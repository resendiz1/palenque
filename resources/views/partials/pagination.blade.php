@if($paginator->hasPages())
<div class="form-actions" style="justify-content:space-between;align-items:center;margin-top:16px">
  @if($paginator->onFirstPage())
    <span class="button button-outline" style="opacity:.45;cursor:not-allowed">← Anterior</span>
  @else
    <a class="button button-outline" href="{{ $paginator->previousPageUrl() }}">← Anterior</a>
  @endif
  <small class="tiny-muted">Página {{ $paginator->currentPage() }} de {{ $paginator->lastPage() }}</small>
  @if($paginator->hasMorePages())
    <a class="button button-outline" href="{{ $paginator->nextPageUrl() }}">Siguiente →</a>
  @else
    <span class="button button-outline" style="opacity:.45;cursor:not-allowed">Siguiente →</span>
  @endif
</div>
@endif
