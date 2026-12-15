@if($movement->requiresOxxoReceipt())
  @if($movement->hasOxxoTicket())
    <button
      class="receipt-icon"
      type="button"
      title="Ver comprobante"
      aria-label="Ver comprobante"
      data-receipt-url="{{ route('admin.movements.receipt', $movement) }}"
      data-receipt-type="{{ $movement->oxxoTicketIsImage() ? 'image' : ($movement->oxxoTicketIsPdf() ? 'pdf' : 'file') }}"
      data-receipt-name="{{ $movement->oxxoTicketName() ?? 'Comprobante' }}"
    >
      @if($movement->oxxoTicketIsImage())
        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="16" rx="2"/><circle cx="8.5" cy="9" r="1.5"/><path d="m21 15-4.5-4.5L6 21"/></svg>
        <span>Imagen</span>
      @elseif($movement->oxxoTicketIsPdf())
        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><path d="M14 3v6h6"/></svg>
        <span>PDF</span>
      @else
        <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 3H6a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V9z"/><path d="M14 3v6h6"/></svg>
        <span>Archivo</span>
      @endif
    </button>
  @else
    <span class="tiny-muted">No se ha subido</span>
  @endif
@else
  <span class="tiny-muted">—</span>
@endif
