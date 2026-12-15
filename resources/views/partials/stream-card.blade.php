@php
    $isLive = $stream->isLive();
    $isUpcoming = $stream->status === \App\Enums\StreamStatus::Programada;
    $isConfirming = $stream->isConfirmingWinner();
    $isFinished = $stream->isFinished();
    $redOffers = $stream->pendingOffersCount('rojo');
    $greenOffers = $stream->pendingOffersCount('verde');
@endphp
<a class="match-card compact-match {{ $isUpcoming ? 'upcoming' : '' }}" href="{{ route('streams.show', $stream) }}">
  <div class="compact-thumb {{ $isUpcoming ? 'upcoming-thumb' : '' }}">
    @if($isLive)
      <span class="live-pill"><i></i> EN VIVO</span>
      <div class="mini-play">▶</div>
    @elseif($isUpcoming)
      <span class="soon-pill">PRÓXIMAMENTE</span>
      <div class="mini-play">◷</div>
    @else
      <span class="soon-pill" style="background:var(--panel2);color:var(--muted)">FINALIZADA</span>
      <div class="mini-play">✓</div>
    @endif
  </div>
  <div class="compact-info">
    <div class="compact-head">
      <div>
        <h3>{{ $stream->title }}</h3>
        <p>{{ $stream->code }} · {{ $stream->start_at?->format('d M, H:i') ?? 'Sin fecha' }}</p>
      </div>
      @if($stream->acceptsOffers())
        <span class="status-open">Participaciones abiertas</span>
      @elseif($isConfirming)
        <span class="status-review">Confirmando ganador</span>
      @elseif($isUpcoming)
        <span class="status-soon">Aún no disponible</span>
      @elseif($isFinished)
        <span class="status-done">{{ $stream->result?->label() ?? 'Finalizada' }}</span>
      @else
        <span class="status-review">Participaciones cerradas</span>
      @endif
    </div>
    <div class="compact-sides">
      <span><b>ROJO</b> {{ $stream->red_participant ?: 'Por definir' }}</span>
      <span class="vs-small">VS</span>
      <span><b>VERDE</b> {{ $stream->green_participant ?: 'Por definir' }}</span>
    </div>
  </div>
  @if($isLive)
    <span class="button button-outline">Ver sala →</span>
  @elseif($isUpcoming)
    <span class="button button-outline">Próximamente</span>
  @else
    <span class="button button-outline">Ver resultados →</span>
  @endif
</a>
