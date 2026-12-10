@php
    $isLive = $stream->status === \App\Enums\StreamStatus::EnVivo;
    $isUpcoming = $stream->status === \App\Enums\StreamStatus::Programada;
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
      @if($isLive)
        <span class="status-open">{{ $stream->offers_open ? 'Apuestas abiertas' : 'Apuestas cerradas' }}</span>
      @elseif($isUpcoming)
        <span class="status-soon">Aún no disponible</span>
      @else
        <span class="status-done">Finalizada</span>
      @endif
    </div>
    <div class="compact-sides">
      <span><b>ROJO</b> {{ $stream->red_participant ?: 'Por definir' }}</span>
      <span class="vs-small">VS</span>
      <span><b>VERDE</b> {{ $stream->green_participant ?: 'Por definir' }}</span>
    </div>
  </div>
  @if($isLive)
    <a class="button button-outline" href="{{ route('streams.show', $stream) }}">Ver sala →</a>
  @elseif($isUpcoming)
    <button class="button button-outline" disabled>Próximamente</button>
  @else
    <a class="button button-outline" href="{{ route('streams.show', $stream) }}">Ver resultados →</a>
  @endif
</article>
