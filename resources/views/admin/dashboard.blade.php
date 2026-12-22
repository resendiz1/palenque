@extends('layouts.admin')

@section('title', 'Administración')

@php
    $statusClass = fn ($status) => match ($status) {
        \App\Enums\MovementStatus::Aprobado, \App\Enums\MovementStatus::Acreditado => 'status-open',
        \App\Enums\MovementStatus::Rechazado => 'status-rejected',
        \App\Enums\MovementStatus::Retenido, \App\Enums\MovementStatus::Pendiente => 'status-review',
        default => 'status-done',
    };
    $streamBadge = fn ($stream) => match (true) {
        $stream->status === \App\Enums\StreamStatus::EnVivo && $stream->activeRound?->isConfirmingWinner() => 'status-review',
        $stream->status === \App\Enums\StreamStatus::EnVivo => 'status-open',
        $stream->status === \App\Enums\StreamStatus::Programada => 'status-soon',
        default => 'status-done',
    };
@endphp

@section('content')
<div class="page admin-page">
  <section class="welcome admin-welcome">
    <div>
      <div class="eyebrow"><span class="pulse"></span> CENTRO DE CONTROL</div>
      <h1>Operaciones de Palenque</h1>
      <p>Gestiona usuarios, revisa depósitos y retiros, y administra transmisiones con embed de Facebook, YouTube o Twitch.</p>
    </div>
    <div class="welcome-actions">
      <a class="button button-primary" href="{{ route('admin.users.index') }}">Gestionar usuarios</a>
      <a class="button button-quiet" href="{{ route('admin.streams.index') }}">Transmisiones</a>
    </div>
  </section>

  <section class="metrics admin-metrics" aria-label="Indicadores operativos">
    <article class="metric"><div class="metric-top"><span>Movimientos pendientes</span><span class="metric-icon amber">◷</span></div><strong>{{ str_pad((string) $kpis['pending_count'], 2, '0', STR_PAD_LEFT) }}</strong><small>Requieren revisión</small></article>
    <article class="metric"><div class="metric-top"><span>Monto pendiente</span><span class="metric-icon violet">◈</span></div><strong>${{ number_format($kpis['pending_amount'], 2) }}</strong><small>En MXN</small></article>
    <article class="metric"><div class="metric-top"><span>Transmisiones activas</span><span class="metric-icon green">◉</span></div><strong>{{ str_pad((string) $kpis['live_count'], 2, '0', STR_PAD_LEFT) }}</strong><small>Con embed configurado</small></article>
    <article class="metric"><div class="metric-top"><span>Participantes</span><span class="metric-icon blue">♟</span></div><strong>{{ str_pad((string) $kpis['participants'], 2, '0', STR_PAD_LEFT) }}</strong><small>Usuarios registrados</small></article>
  </section>

  <div class="admin-grid">
    <section class="panel movements-panel">
      <div class="panel-heading">
        <div><h3>Movimientos pendientes</h3><p>Depósitos y retiros que esperan revisión administrativa.</p></div>
        <a href="{{ route('admin.movements.index') }}">Ver bandeja <span>→</span></a>
      </div>

      <div class="table-wrap">
        <table class="admin-table">
          <thead><tr><th>USUARIO</th><th>MOVIMIENTO</th><th>MONTO</th><th>MÉTODO</th><th>ESTADO</th><th>COMPROBANTE</th><th>ACCIONES</th></tr></thead>
          <tbody>
            @forelse($pendingMovements as $movement)
              <tr>
                <td><b>{{ $movement->user?->displayName() ?? 'Usuario' }}</b><small>{{ $movement->user?->email }}</small></td>
                <td><b>{{ $movement->type->label() }}</b><small>{{ $movement->created_at->format('d M, H:i') }}</small></td>
                <td class="{{ $movement->isCredit() ? 'good' : 'negative' }}">{{ $movement->isCredit() ? '+' : '−' }}${{ number_format((float) $movement->amount, 2) }}</td>
                <td>{{ $movement->methodLabel() ?: '—' }}</td>
                <td><span class="{{ $statusClass($movement->status) }}">{{ $movement->status->label() }}</span></td>
                <td>
                  @include('admin.partials.receipt-cell', ['movement' => $movement])
                </td>
                <td>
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
                </td>
              </tr>
            @empty
              <tr><td colspan="7"><p class="form-note">No hay movimientos pendientes.</p></td></tr>
            @endforelse
          </tbody>
        </table>
      </div>
    </section>

    <aside class="admin-side">
      <section class="panel stream-queue">
        <div class="panel-heading">
          <div><h3>Transmisiones activas</h3><p>En vivo y próximas en la cola.</p></div>
          <a href="{{ route('admin.streams.index') }}">Gestionar</a>
        </div>
        <div class="stream-list">
          @forelse($streams as $stream)
            <div class="stream-row">
              <a href="{{ route('admin.streams.index', ['stream' => $stream->id]) }}" style="min-width:0">
                <b style="display:block;font-size:12px">{{ $stream->code }} · {{ $stream->title }}</b>
                <small style="color:var(--muted);font-size:11px">{{ $stream->status->label() }}{{ $stream->activeRound ? ' · Jugada '.$stream->activeRound->number : '' }} · {{ $stream->start_at?->format('d M, H:i') ?? 'Sin fecha' }}</small>
              </a>
              <span class="status-badge {{ $streamBadge($stream) }}">{{ $stream->embedUrl() ? 'EMBED' : 'SIN EMBED' }}</span>
            </div>
          @empty
            <p class="form-note">No hay transmisiones activas.</p>
          @endforelse
        </div>
      </section>

      <section class="panel">
        <div class="panel-heading"><div><h3>Saldo retenido</h3><p>Importes en participaciones activas.</p></div></div>
        <strong style="font-size:26px">${{ number_format($kpis['retained'], 2) }}</strong>
        <p class="form-note">Este saldo permanece retenido hasta que las participaciones se emparejan, cancelan o liquidan.</p>
      </section>
    </aside>
  </div>
</div>

@include('admin.partials.receipt-dialog')
@endsection
