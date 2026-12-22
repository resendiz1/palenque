@extends('layouts.app')

@section('title', 'Mis participaciones')
@section('breadcrumb')<a href="{{ route('dashboard') }}">Plataforma</a> <span>/</span> <b>Mis participaciones</b>@endsection

@php
    $statusClasses = [
        'pendiente' => 'status-review',
        'emparejada' => 'status-open',
        'ganada' => 'status-open',
        'perdida' => 'status-rejected',
        'reembolsada' => 'status-soon',
        'cancelada' => 'status-done',
    ];
    $chip = fn ($value) => \App\Services\ChipFormatter::format($value);
@endphp

@section('content')
<div class="page" id="mis-apuestas">
  <section class="welcome">
    <div><div class="eyebrow">PLATAFORMA</div><h1>Mis participaciones</h1><p>Consulta tus ofertas activas y sus emparejamientos.</p></div>
    <a class="button button-quiet" href="{{ route('streams.index') }}">＋ Nueva oferta</a>
  </section>

  <section class="metrics">
    <article class="metric"><div class="metric-top"><span>Emparejadas</span><span class="metric-icon green">⇄</span></div><strong>{{ str_pad((string) $metrics['matched'], 2, '0', STR_PAD_LEFT) }}</strong><small>En espera de resolución</small></article>
    <article class="metric"><div class="metric-top"><span>Ofertas pendientes</span><span class="metric-icon amber">◷</span></div><strong>{{ str_pad((string) $metrics['pending'], 2, '0', STR_PAD_LEFT) }}</strong><small>Buscando contraparte</small></article>
    <article class="metric"><div class="metric-top"><span>Saldo retenido</span><span class="metric-icon blue">◈</span></div><strong>${{ number_format((float) $wallet->held_balance, 2) }}</strong><small>En participaciones activas</small></article>
    <article class="metric"><div class="metric-top"><span>Resueltas</span><span class="metric-icon violet">✓</span></div><strong>{{ str_pad((string) $metrics['resolved'], 2, '0', STR_PAD_LEFT) }}</strong><small>Últimos 30 días</small></article>
  </section>

  <section class="panel">
    <div class="panel-heading"><div><h3>Mis participaciones</h3><p>Emparejamientos directos por las mismas fichas.</p></div><span class="tiny-muted">{{ $bets->count() }} registros</span></div>
    <div class="table-wrap">
      <table>
        <thead><tr><th>JUGADA</th><th>LADO</th><th>MODALIDAD</th><th>FICHAS</th><th>ESTADO</th><th>PREMIO</th><th></th></tr></thead>
        <tbody>
          @forelse($bets as $bet)
            @php $terms = $bet->terms($bet->stream?->commission_rate); @endphp
            <tr>
              <td><b>{{ $bet->stream?->code }} · {{ $bet->stream?->title }}</b><small>{{ $bet->created_at->format('d M, H:i') }}@if($bet->round) · Jugada {{ $bet->round->number }}@endif</small></td>
              <td><span class="bet-icon {{ $bet->side === \App\Enums\BetSide::Rojo ? 'a-icon' : 'b-icon' }}">{{ $bet->side === \App\Enums\BetSide::Rojo ? 'R' : 'V' }}</span> {{ $bet->side->label() }}</td>
              <td>
                @if($terms)
                  <b>{{ $bet->modality->label() }} {{ $bet->percentage }}%</b>
                  <small>Gana {{ $chip($terms['net_profit']) }} / pierde {{ $chip($terms['loss_amount']) }}</small>
                @else
                  —
                @endif
              </td>
              <td>{{ $chip($bet->amount) }}</td>
              <td><span class="{{ $statusClasses[$bet->status->value] ?? 'status-soon' }}">{{ $bet->status->label() }}</span></td>
              <td>{{ $bet->payout !== null ? $chip($bet->payout) : '—' }}</td>
              <td>
                @if($bet->stream)
                  <a href="{{ route('streams.show', $bet->stream) }}">Ver sala →</a>
                @endif
              </td>
            </tr>
          @empty
            <tr><td colspan="7"><p class="form-note">Todavía no has realizado participaciones. Explora las transmisiones disponibles.</p></td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    <small class="form-note">Las fichas corresponden a operaciones de demostración.</small>
  </section>
</div>
@endsection
