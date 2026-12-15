@php
    $statusClass = fn ($status) => match ($status) {
        \App\Enums\MovementStatus::Aprobado, \App\Enums\MovementStatus::Acreditado => 'status-open',
        \App\Enums\MovementStatus::Rechazado => 'status-rejected',
        \App\Enums\MovementStatus::Retenido, \App\Enums\MovementStatus::Pendiente => 'status-review',
        default => 'status-done',
    };
@endphp

<div class="table-wrap">
  <table class="admin-table">
    <thead><tr><th>TIPO</th><th>MONTO</th><th>MÉTODO</th><th>ESTADO</th><th>REFERENCIA</th><th>FECHA</th></tr></thead>
    <tbody>
      @forelse($movements as $movement)
        @php
            $positive = in_array($movement->type, [\App\Enums\MovementType::Deposito, \App\Enums\MovementType::Reembolso], true)
                || ($movement->type === \App\Enums\MovementType::Ajuste && $movement->status === \App\Enums\MovementStatus::Acreditado);
        @endphp
        <tr>
          <td><b>{{ $movement->type->label() }}</b></td>
          <td class="{{ $positive ? 'good' : 'negative' }}">{{ $positive ? '+' : '−' }}${{ number_format((float) $movement->amount, 2) }}</td>
          <td>{{ $movement->method ?: '—' }}</td>
          <td><span class="{{ $statusClass($movement->status) }}">{{ $movement->status->label() }}</span></td>
          <td>{{ $movement->reference ?: '—' }}</td>
          <td>{{ $movement->created_at->format('d M Y, H:i') }}</td>
        </tr>
      @empty
        <tr><td colspan="6"><p class="form-note">Sin movimientos de saldo registrados.</p></td></tr>
      @endforelse
    </tbody>
  </table>
</div>

@include('admin.users.partials.history-pagination', ['paginator' => $movements])
