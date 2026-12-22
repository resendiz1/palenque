@extends('layouts.admin')

@section('title', 'Confirmar ganador · '.$stream->code.' · Jugada '.$round->number)

@php
    $chip = fn ($value) => \App\Services\ChipFormatter::format($value);
    $entries = collect($plan['entries']);
    $winners = $entries->where('outcome', 'win');
    $losers = $entries->where('outcome', 'loss');
    $refunds = $entries->where('outcome', 'refund');
    $totals = $plan['totals'];
    $totalCommission = $totals['commission'] + $totals['refund_commission'];
@endphp

@section('content')
<div class="page admin-page">
  <section class="welcome admin-welcome">
    <div>
      <div class="eyebrow"><span class="pulse"></span> CONFIRMACIÓN DE RESULTADO · JUGADA {{ $round->number }}</div>
      <h1>{{ $stream->title }}</h1>
      <p>{{ $stream->code }} · {{ $stream->red_participant ?: 'Por definir' }} vs {{ $stream->green_participant ?: 'Por definir' }}</p>
    </div>
    <div class="welcome-actions">
      <a class="button button-quiet" href="{{ route('admin.streams.index', ['stream' => $stream->id]) }}">← Volver a la transmisión</a>
    </div>
  </section>

  <section class="panel">
    <div class="panel-heading">
      <div><h3>Resultado a publicar</h3><p>Al confirmar, se cerrarán las participaciones si siguen abiertas, se pagarán los premios y se acreditará la comisión a la plataforma. La transmisión seguirá en vivo para abrir otra jugada.</p></div>
    </div>
    <div class="filters">
      @foreach($results as $option)
        <a class="filter {{ $option === $result ? 'active' : '' }}" href="{{ route('admin.results.confirm', ['round' => $round, 'result' => $option->value]) }}">{{ $option->label() }}</a>
      @endforeach
      <div class="filter-spacer"></div>
      <span class="tiny-muted">{{ $round->acceptsOffers() ? 'Participaciones abiertas' : 'Participaciones cerradas' }}</span>
    </div>

    <div class="metrics admin-metrics" aria-label="Resumen de la liquidación" style="margin-bottom:16px">
      <article class="metric"><div class="metric-top"><span>Ganadores</span><span class="metric-icon green">✓</span></div><strong>{{ str_pad((string) $winners->count(), 2, '0', STR_PAD_LEFT) }}</strong><small>Participaciones ganadoras</small></article>
      <article class="metric"><div class="metric-top"><span>Comisión</span><span class="metric-icon violet">◈</span></div><strong>{{ $chip($totalCommission) }}</strong><small>{{ $result->isDraw() ? 'Tablas: 5% (2.5% por lado)' : '5% por lado' }}</small></article>
      <article class="metric"><div class="metric-top"><span>Premios</span><span class="metric-icon amber">◷</span></div><strong>{{ $chip($totals['payout']) }}</strong><small>Se pagan al confirmar</small></article>
      <article class="metric"><div class="metric-top"><span>Reembolsos</span><span class="metric-icon blue">⇄</span></div><strong>{{ $chip($totals['refunded']) }}</strong><small>{{ $result->isDraw() ? 'Netos tras comisión' : 'Sin comisión' }}</small></article>
    </div>

    @if($result->isDraw())
      <div class="form-alert" style="border-color:var(--line);background:var(--panel2);color:var(--text)">
        <b>Resultado Tablas</b>
        Se devuelven las fichas con comisión por lado acreditada a la plataforma. No se generan premios.
      </div>
    @elseif($result->isVoid())
      <div class="form-alert" style="border-color:var(--line);background:var(--panel2);color:var(--text)">
        <b>Resultado {{ $result->label() }}</b>
        Se devolverán todas las fichas sin comisión. No se generan premios.
      </div>
    @endif

    <div class="panel-heading" style="margin-top:8px"><div><h3>Ganadores</h3><p>Premio calculado según la modalidad y el porcentaje de cada participación.</p></div><span class="tiny-muted">{{ $winners->count() }} premios</span></div>
    <div class="table-wrap">
      <table class="admin-table">
        <thead><tr><th>GANADOR</th><th>LADO</th><th>MODALIDAD</th><th>FICHAS</th><th>COMISIÓN</th><th>PREMIO</th></tr></thead>
        <tbody>
          @forelse($winners as $entry)
            @php $bet = $entry['bet']; @endphp
            <tr>
              <td><b>{{ $bet->user?->displayName() ?? 'Usuario' }}</b><small>{{ $bet->user?->email }}</small></td>
              <td><span class="bet-icon {{ $bet->side === \App\Enums\BetSide::Rojo ? 'a-icon' : 'b-icon' }}">{{ $bet->side === \App\Enums\BetSide::Rojo ? 'R' : 'V' }}</span> {{ $bet->side->label() }}</td>
              <td>{{ $bet->modality ? $bet->modality->label().' '.$bet->percentage.'%' : 'Clásica' }}</td>
              <td>{{ $chip($entry['stake']) }}</td>
              <td class="negative">−{{ $chip($entry['commission']) }}</td>
              <td class="good">+{{ $chip($entry['payout']) }}</td>
            </tr>
          @empty
            <tr><td colspan="6"><p class="form-note">No hay participaciones ganadoras para este resultado.</p></td></tr>
          @endforelse
        </tbody>
      </table>
    </div>

    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(220px,1fr));gap:12px;margin-top:16px">
      <div class="panel" style="box-shadow:none">
        <div class="panel-heading" style="margin-bottom:4px"><div><h3>Perdedores</h3><p>Fichas que no se devuelven.</p></div></div>
        <strong style="font:800 26px var(--font-display)">{{ $losers->count() }}</strong>
        <p class="form-note" style="text-align:left">{{ $result->isDraw() ? 'En tablas no hay perdedores.' : ($result->isVoid() ? 'En caída no hay perdedores.' : 'Participaciones del lado contrario a '.$result->label().'.') }}</p>
      </div>
      <div class="panel" style="box-shadow:none">
        <div class="panel-heading" style="margin-bottom:4px"><div><h3>Reembolsos</h3><p>Ofertas sin emparejar o resultado nulo.</p></div></div>
        <strong style="font:800 26px var(--font-display)">{{ $refunds->count() }}</strong>
        <p class="form-note" style="text-align:left">{{ $result->isDraw() ? 'Se devuelven '.$chip($totals['refunded']).' netos; comisión de tablas '.$chip($totals['refund_commission']).'.' : 'Se devuelven '.$chip($totals['refunded']).' sin comisión.' }}</p>
      </div>
    </div>

    @if($result->isDraw() && $refunds->isNotEmpty())
      <div class="panel-heading" style="margin-top:8px"><div><h3>Desglose de tablas</h3><p>Reembolsos de la jugada según la modalidad registrada.</p></div><span class="tiny-muted">{{ $refunds->count() }} reembolsos</span></div>
      <div class="table-wrap">
        <table class="admin-table">
          <thead><tr><th>USUARIO</th><th>LADO</th><th>MODALIDAD</th><th>PARTICIPACIÓN</th><th>COMISIÓN</th><th>REEMBOLSO</th></tr></thead>
          <tbody>
            @foreach($refunds as $entry)
              @php $bet = $entry['bet']; @endphp
              <tr>
                <td><b>{{ $bet->user?->displayName() ?? 'Usuario' }}</b><small>{{ $bet->user?->email }}</small></td>
                <td><span class="bet-icon {{ $bet->side === \App\Enums\BetSide::Rojo ? 'a-icon' : 'b-icon' }}">{{ $bet->side === \App\Enums\BetSide::Rojo ? 'R' : 'V' }}</span> {{ $bet->side->label() }}</td>
                <td>{{ $bet->modality ? $bet->modality->label().' '.$bet->percentage.'%' : 'Clásica' }}</td>
                <td>{{ $chip($entry['stake']) }}</td>
                <td class="negative">−{{ $chip($entry['commission']) }}</td>
                <td class="good">+{{ $chip($entry['payout']) }}</td>
              </tr>
            @endforeach
          </tbody>
        </table>
      </div>
    @endif

    <form method="POST" action="{{ route('admin.results.store', $round) }}" style="margin-top:18px;display:flex;justify-content:flex-end;gap:8px;flex-wrap:wrap" data-confirm="¿Confirmar {{ $result->label() }} para la jugada {{ $round->number }}? Los premios se pagarán al instante y la comisión se acreditará a la plataforma.">
      @csrf
      <input type="hidden" name="result" value="{{ $result->value }}">
      <a class="button button-quiet" href="{{ route('admin.streams.index', ['stream' => $stream->id]) }}">Cancelar</a>
      <button class="button button-primary" type="submit">✓ Confirmar {{ $result->label() }} y publicar</button>
    </form>
  </section>
</div>
@endsection
