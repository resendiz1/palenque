@extends('layouts.admin')

@section('title', 'Depósitos y retiros')

@php
    $statusClass = fn ($status) => match ($status) {
        \App\Enums\MovementStatus::Aprobado, \App\Enums\MovementStatus::Acreditado => 'status-open',
        \App\Enums\MovementStatus::Rechazado => 'status-rejected',
        \App\Enums\MovementStatus::Retenido, \App\Enums\MovementStatus::Pendiente => 'status-review',
        default => 'status-done',
    };
    $currentQuery = request()->query();
@endphp

@section('content')
<div class="page admin-page">
  <section class="welcome admin-welcome">
    <div>
      <div class="eyebrow"><span class="pulse"></span> REVISIÓN DE MOVIMIENTOS</div>
      <h1>Depósitos, retiros y premios</h1>
      <p>Consulta, aprueba o rechaza las solicitudes de dinero y los pagos de premios de los participantes.</p>
    </div>
    <div class="welcome-actions">
      <a class="button button-quiet" href="{{ route('admin.dashboard') }}">← Volver al resumen</a>
    </div>
  </section>

  <section class="metrics admin-metrics" aria-label="Indicadores de movimientos">
    <article class="metric"><div class="metric-top"><span>Pendientes</span><span class="metric-icon amber">◷</span></div><strong>{{ str_pad((string) $pendingCount, 2, '0', STR_PAD_LEFT) }}</strong><small>Requieren revisión</small></article>
    <article class="metric"><div class="metric-top"><span>Monto pendiente</span><span class="metric-icon violet">◈</span></div><strong>${{ number_format($pendingAmount, 2) }}</strong><small>En MXN</small></article>
  </section>

  <section class="panel movements-panel">
    <div class="panel-heading">
      <div><h3>Bandeja de movimientos</h3><p>Depósitos, retiros y premios enviados por los usuarios.</p></div>
      <span class="tiny-muted">{{ $movements->total() }} registros</span>
    </div>

    <div class="admin-filters" aria-label="Filtrar por tipo" style="margin-bottom:10px;flex-wrap:wrap">
      <a class="admin-filter {{ $filters['type'] === 'todos' ? 'active' : '' }}" href="{{ route('admin.movements.index', array_merge($currentQuery, ['type' => 'todos', 'page' => null])) }}">Todos</a>
      @foreach($typeOptions as $type)
        <a class="admin-filter {{ $filters['type'] === $type->value ? 'active' : '' }}" href="{{ route('admin.movements.index', array_merge($currentQuery, ['type' => $type->value, 'page' => null])) }}">{{ $type->label() }}s</a>
      @endforeach
    </div>

    <form method="GET" action="{{ route('admin.movements.index') }}" class="admin-toolbar">
      <label class="search-field">
        <span aria-hidden="true">⌕</span>
        <input name="q" type="search" value="{{ $filters['query'] }}" placeholder="Buscar usuario, ID o método" aria-label="Buscar movimientos">
      </label>
      <input type="hidden" name="type" value="{{ $filters['type'] }}">
      <label class="select-field">
        <span class="sr-only">Filtrar por estado</span>
        <select name="status">
          <option value="todos" @selected($filters['status'] === 'todos')>Todos los estados</option>
          @foreach($statusOptions as $status)
            <option value="{{ $status->value }}" @selected($filters['status'] === $status->value)>{{ $status->label() }}</option>
          @endforeach
        </select>
      </label>
      <button class="button button-outline" type="submit">Filtrar</button>
    </form>

    <div class="table-wrap">
      <table class="admin-table">
        <thead><tr><th>USUARIO</th><th>MOVIMIENTO</th><th>MONTO</th><th>MÉTODO</th><th>ESTADO</th><th>COMPROBANTE</th><th>FECHA</th><th>ACCIONES</th></tr></thead>
        <tbody>
          @forelse($movements as $movement)
            @php
              $detail = [
                  'Usuario' => $movement->user?->displayName() ?? 'N/D',
                  'Correo' => $movement->user?->email ?? 'N/D',
                  'Tipo' => $movement->type->label(),
                  'Monto' => '$'.number_format((float) $movement->amount, 2),
                  'Método' => $movement->method ?: 'N/D',
                  'Estado' => $movement->status->label(),
                  'Referencia' => $movement->reference ?: 'N/D',
                  'Fecha' => $movement->created_at->format('d M Y, H:i'),
              ];

              if ($movement->requiresOxxoReceipt()) {
                  $detail['CLABE de depósito'] = $movement->metadata['oxxo']['clabe'] ?? 'N/D';
                  $detail['Titular de depósito'] = $movement->metadata['oxxo']['holder'] ?? 'N/D';
                  $detail['Banco de depósito'] = $movement->metadata['oxxo']['bank'] ?? 'N/D';
                  $detail['Comprobante'] = $movement->oxxoTicketPath() ? 'Recibido' : 'Pendiente';
              }
            @endphp
            <tr>
              <td>
                @if($movement->user)
                  <a href="{{ route('admin.users.show', $movement->user) }}"><b>{{ $movement->user->displayName() }}</b></a>
                @else
                  <b>Usuario</b>
                @endif
                <small>{{ $movement->user?->email }}</small>
              </td>
              <td><b>{{ $movement->type->label() }}</b><small>{{ $movement->reference ?: 'Operación' }}</small></td>
              <td class="{{ $movement->type->isCredit() ? 'good' : 'negative' }}">{{ $movement->type->isCredit() ? '+' : '−' }}${{ number_format((float) $movement->amount, 2) }}</td>
              <td>{{ $movement->methodLabel() ?: '—' }}</td>
              <td><span class="{{ $statusClass($movement->status) }}">{{ $movement->status->label() }}</span></td>
              <td>
                @include('admin.partials.receipt-cell', ['movement' => $movement])
              </td>
              <td>{{ $movement->created_at->format('d M, H:i') }}</td>
              <td>
                @if($movement->status === \App\Enums\MovementStatus::Pendiente)
                  @if($movement->requiresOxxoReceipt() && ! $movement->hasOxxoTicket())
                    <span class="tiny-muted">Falta comprobante</span>
                  @else
                    <form method="POST" action="{{ route('admin.movements.approve', $movement) }}" style="display:inline">
                      @csrf
                      <button class="row-action approve" type="submit">Aprobar</button>
                    </form>
                  @endif
                  <form method="POST" action="{{ route('admin.movements.reject', $movement) }}" style="display:inline" data-confirm="¿Rechazar este movimiento?">
                    @csrf
                    <button class="row-action reject" type="submit">Rechazar</button>
                  </form>
                @else
                  <button class="row-action" type="button" data-movement='@json($detail)'>Detalle</button>
                @endif
              </td>
            </tr>
          @empty
            <tr><td colspan="8"><p class="form-note">Sin movimientos para este filtro.</p></td></tr>
          @endforelse
        </tbody>
      </table>
    </div>

    @include('partials.pagination', ['paginator' => $movements])
    <small class="form-note">Aprobar o rechazar actualiza el saldo del usuario según las reglas del servicio.</small>
  </section>
</div>

<dialog class="admin-dialog" id="movement-dialog" aria-labelledby="movement-dialog-title">
  <div class="modal-head"><div><h3 id="movement-dialog-title">Detalle del movimiento</h3><p>Información de la operación.</p></div><button class="modal-close" type="button" data-close-admin aria-label="Cerrar">✕</button></div>
  <dl class="detail-list" id="movement-detail"></dl>
  <div class="form-actions"><button class="button button-outline" type="button" data-close-admin>Cerrar</button></div>
</dialog>

@include('admin.partials.receipt-dialog')
@endsection
