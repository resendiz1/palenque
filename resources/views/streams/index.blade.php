@extends('layouts.app')

@section('title', 'Inicio')
@section('breadcrumb')<a href="{{ route('dashboard') }}">Plataforma</a> <span>/</span> <b>Inicio</b>@endsection

@section('content')
<div class="page" id="transmisiones">
  <section class="welcome">
    <div><div class="eyebrow"><span class="pulse"></span> PLATAFORMA</div><h1>Inicio</h1><p>Entra a una sala para consultar los lados y las ofertas disponibles.</p></div>
    <a class="button button-quiet" href="{{ route('help') }}">＋ Ver instrucciones</a>
  </section>

  <section class="panel">
    <div class="section-heading"><div><h2>Transmisiones disponibles</h2><p>Emparejamiento directo entre participantes.</p></div><span class="tiny-muted">{{ $streams->count() }} eventos</span></div>

    <div class="filters">
      <a class="filter {{ $filter === 'todas' ? 'active' : '' }}" href="{{ route('streams.index') }}">Todas <b>{{ $counts['todas'] }}</b></a>
      <a class="filter {{ $filter === 'en_vivo' ? 'active' : '' }}" href="{{ route('streams.index', ['status' => 'en_vivo']) }}">En vivo <b>{{ $counts['en_vivo'] }}</b></a>
      <a class="filter {{ $filter === 'programada' ? 'active' : '' }}" href="{{ route('streams.index', ['status' => 'programada']) }}">Próximas <b>{{ $counts['programada'] }}</b></a>
      <a class="filter {{ $filter === 'finalizada' ? 'active' : '' }}" href="{{ route('streams.index', ['status' => 'finalizada']) }}">Finalizadas <b>{{ $counts['finalizada'] }}</b></a>
      <div class="filter-spacer"></div>
    </div>

    @forelse($streams as $stream)
      @if($loop->first && $stream->isLive())
        @php $activeRound = $stream->activeRound ?? $stream->currentRound; @endphp
        <article class="match-card">
          <div class="match-cover cover-live">
            <div class="cover-top"><span class="live-pill"><i></i> EN VIVO</span><span class="event-code">PALENQUE · {{ $stream->code }}@if($activeRound) · JUGADA {{ $activeRound->number }}@endif</span></div>
            <div class="video-placeholder"><div class="play">▶</div><span>VISTA PREVIA DE LA TRANSMISIÓN</span><small>La transmisión se muestra al entrar a la sala</small></div>
            <div class="cover-bottom"><span>◉ {{ $stream->embedUrl() ? 'Transmisión configurada' : 'Sin embed configurado' }}</span><span>Transmitiendo ahora</span></div>
          </div>
          <div class="match-content">
            <div class="match-title">
              <div><h3>{{ $stream->title }}</h3><p>{{ $stream->start_at?->format('d M, H:i') }}</p></div>
              <span class="{{ $activeRound?->acceptsOffers() ? 'status-open' : 'status-review' }}">{{ $activeRound?->acceptsOffers() ? 'Participaciones abiertas' : ($activeRound?->isConfirmingWinner() ? 'Confirmando ganador' : 'Entre jugadas') }}</span>
            </div>
            @php
              $leftColor = $stream->leftColor();
              $rightColor = $stream->rightColor();
            @endphp
            <div class="duel">
              <div class="duel-side side-a side-{{ $leftColor->value }}"><span class="side-label">{{ $leftColor->label() }}</span><b>{{ $stream->participantFor($leftColor) ?: 'Por definir' }}</b><small>Ofertas disponibles: {{ str_pad((string) ($activeRound?->pendingOffersCount($leftColor->value) ?? 0), 2, '0', STR_PAD_LEFT) }}</small></div>
              <div class="versus">VS</div>
              <div class="duel-side side-b side-{{ $rightColor->value }}"><span class="side-label">{{ $rightColor->label() }}</span><b>{{ $stream->participantFor($rightColor) ?: 'Por definir' }}</b><small>Ofertas disponibles: {{ str_pad((string) ($activeRound?->pendingOffersCount($rightColor->value) ?? 0), 2, '0', STR_PAD_LEFT) }}</small></div>
            </div>
            <div class="match-footer">
              <div class="match-meta"><span>◷ Inicio {{ $stream->start_at?->format('H:i') ?? '--:--' }}</span><span>⇄ Emparejamiento directo</span></div>
              <a class="button button-primary" href="{{ route('streams.show', $stream) }}">Entrar a la sala <span>→</span></a>
            </div>
          </div>
        </article>
      @else
        @include('partials.stream-card', ['stream' => $stream])
      @endif
    @empty
      <div class="empty-state"><b>Sin transmisiones para este filtro</b><p>Prueba con otro estado de transmisión.</p></div>
    @endforelse
  </section>
</div>
@endsection
