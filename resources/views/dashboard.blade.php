@extends('layouts.app')

@section('title', 'Resumen de actividad')
@section('breadcrumb')Plataforma <span>/</span> <b>Resumen de actividad</b>@endsection

@php
    $hour = (int) now()->format('H');
    $greeting = $hour < 12 ? 'Buenos días' : ($hour < 19 ? 'Buenas tardes' : 'Buenas noches');
    $chip = fn ($value) => \App\Services\ChipFormatter::format($value);
@endphp

@section('content')
<div class="page" id="inicio">
  <section class="welcome">
    <div>
      <div class="eyebrow"><span class="pulse"></span> RESUMEN DE ACTIVIDAD</div>
      <h1>{{ $greeting }}, {{ auth()->user()->first_name ?: auth()->user()->name }}</h1>
      <p>Consulta las transmisiones y encuentra una oferta para emparejar.</p>
    </div>
    <a class="button button-quiet" href="{{ route('help') }}">＋ Ver instrucciones</a>
  </section>

  <section class="metrics">
    <article class="metric"><div class="metric-top"><span>Saldo disponible</span><span class="metric-icon green">◈</span></div><strong>${{ number_format((float) $wallet->available_balance, 2) }}</strong><small class="good">Disponible para utilizar</small></article>
    <article class="metric"><div class="metric-top"><span>Saldo retenido</span><span class="metric-icon amber">◷</span></div><strong>${{ number_format((float) $wallet->held_balance, 2) }}</strong><small>En ofertas y participaciones activas</small></article>
    <article class="metric"><div class="metric-top"><span>Emparejamientos activos</span><span class="metric-icon blue">⇄</span></div><strong>{{ str_pad((string) $activeMatchings, 2, '0', STR_PAD_LEFT) }}</strong><small>En espera de resolución</small></article>
    <article class="metric"><div class="metric-top"><span>Actividad del mes</span><span class="metric-icon violet">▤</span></div><strong>${{ number_format($monthActivity, 2) }}</strong><small>Participaciones y premios del mes</small></article>
  </section>

  <div class="content-grid">
    <section class="primary-column">
      <div class="section-heading">
        <div><h2>Transmisiones disponibles</h2><p>Entra a una sala para consultar los lados y las ofertas.</p></div>
        <a href="{{ route('streams.index') }}">Ver todas <span>→</span></a>
      </div>

      @forelse($streams as $stream)
        @include('partials.stream-card', ['stream' => $stream])
      @empty
        <div class="empty-state"><b>Sin transmisiones disponibles</b><p>El administrador aún no ha publicado jugadas.</p></div>
      @endforelse
    </section>

    <aside class="right-column">
      @include('partials.balance-card', ['wallet' => $wallet])

      <section class="panel">
        <div class="panel-heading"><h3>Mis participaciones activas</h3><a href="{{ route('bets.index') }}">Ver todas</a></div>
        @forelse($activeBets as $bet)
          <div class="bet-row">
            <div class="bet-icon {{ $bet->side === \App\Enums\BetSide::Rojo ? 'a-icon' : 'b-icon' }}">{{ $bet->side === \App\Enums\BetSide::Rojo ? 'R' : 'V' }}</div>
            <div class="bet-info"><b>{{ $bet->stream?->title }} {{ $bet->stream?->code }}</b><small>{{ $bet->side->label() }} · {{ $bet->status->label() }}</small></div>
            <div class="bet-amount"><b>{{ $chip($bet->amount) }}</b><small>Retenidos</small></div>
          </div>
        @empty
          <p class="form-note">Aún no tienes participaciones activas.</p>
        @endforelse
      </section>

      <section class="panel activity-panel">
        <div class="panel-heading"><h3>Actividad reciente</h3><a href="{{ route('history.index') }}">Historial →</a></div>
        @forelse($recentActivity as $movement)
          @include('partials.movement-row', ['movement' => $movement])
        @empty
          <p class="form-note">Sin movimientos registrados.</p>
        @endforelse
      </section>

      <section class="chips-card">
        <div class="panel-heading"><h3>Fichas disponibles</h3><span class="tiny-muted">1 ficha = 1 peso</span></div>
        <div class="chips">
          @foreach($denominations as $denomination)
            <span>{{ $chip($denomination) }}</span>
          @endforeach
        </div>
        <small>Denominaciones de referencia para las ofertas.</small>
      </section>
    </aside>
  </div>
</div>
@endsection
