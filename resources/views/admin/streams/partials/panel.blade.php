@php
    $streamBadge = fn ($status) => match ($status) {
        \App\Enums\StreamStatus::EnVivo => $activeRound?->status === \App\Enums\StreamRoundStatus::ConfirmandoGanador ? 'status-review' : 'status-open',
        \App\Enums\StreamStatus::Programada => 'status-soon',
        default => 'status-done',
    };
    $roundBadge = fn ($status) => match ($status) {
        \App\Enums\StreamRoundStatus::ApuestasAbiertas => 'status-open',
        \App\Enums\StreamRoundStatus::ConfirmandoGanador => 'status-review',
        default => 'status-done',
    };
    $currentQuery = request()->query();
    $selectedEdit = $selectedStream ? [
        'id' => $selectedStream->id,
        'code' => $selectedStream->code,
        'title' => $selectedStream->title,
        'left_color' => $selectedStream->left_color?->value ?? $selectedStream->leftColor()->value,
        'right_color' => $selectedStream->right_color?->value ?? $selectedStream->rightColor()->value,
        'start_at' => $selectedStream->start_at?->format('Y-m-d\TH:i'),
        'status' => $selectedStream->status->value,
        'platform' => $selectedStream->platform?->value,
        'embed_input' => $selectedStream->embed_input,
        'embed_url' => $selectedStream->embedUrl(),
        'source_href' => $selectedStream->source_href,
    ] : null;
@endphp
  <div class="admin-grid">
    <section class="panel stream-preview">
      <div class="panel-heading">
        <div><h3>Transmisión seleccionada</h3><p>Vista previa del embed de la transmisión.</p></div>
        @if($selectedStream)
          <span class="status-badge {{ $streamBadge($selectedStream->status) }}">{{ $selectedStream->embedUrl() ? strtoupper($selectedStream->status->label()) : 'SIN EMBED' }}</span>
        @endif
      </div>
      <div class="embed-stage">
        @if($selectedStream?->embedUrl())
          <iframe id="embed-frame" src="{{ $selectedStream->embedUrl() }}" data-src="{{ $selectedStream->embedUrl() }}" title="Vista previa de {{ $selectedStream->platform?->label() ?? 'la transmisión' }}" loading="lazy" allowfullscreen="true" allow="autoplay; clipboard-write; encrypted-media; picture-in-picture; web-share" referrerpolicy="strict-origin-when-cross-origin"></iframe>
        @else
          <div class="embed-empty" id="embed-empty">
            <span class="embed-mark">▶</span>
            <b>Sin embed configurado</b>
            <p>Pega una URL o un código iframe de Facebook, YouTube o Twitch en el formulario para previsualizar la transmisión.</p>
          </div>
        @endif
      </div>
      <div class="stream-meta">
        <h4>{{ $selectedStream?->title ?? 'Sin transmisión seleccionada' }}</h4>
        <p>{{ $selectedStream ? $selectedStream->code.' · Lado izquierdo: '.$selectedStream->leftColor()->label().' / Lado derecho: '.$selectedStream->rightColor()->label() : 'Selecciona una transmisión en la cola.' }}</p>
      </div>
      @if($selectedStream)
        <div class="stream-actions">
          @if($selectedStream->source_href)
            <a class="button button-quiet" href="{{ $selectedStream->source_href }}" target="_blank" rel="noopener">↗ Abrir {{ $selectedStream->platform?->label() ?? 'transmisión' }}</a>
          @endif
          <button class="button button-quiet" type="button" data-edit-stream="{{ json_encode($selectedEdit) }}">✎ Editar</button>
          @if($selectedStream->status === \App\Enums\StreamStatus::Programada)
            <form method="POST" action="{{ route('admin.streams.publish', $selectedStream) }}" style="display:contents">
              @csrf
              <button class="button button-primary" type="submit">● Publicar y abrir jugada</button>
            </form>
          @endif
          @if($activeRound?->acceptsOffers())
            <form method="POST" action="{{ route('admin.rounds.close', $activeRound) }}" style="display:contents" data-confirm="¿Cerrar las participaciones de la jugada {{ $activeRound->number }}?">
              @csrf
              <button class="button button-outline" type="submit">⊘ Cerrar participaciones</button>
            </form>
            <a class="button button-primary" href="{{ route('admin.results.confirm', ['round' => $activeRound, 'result' => 'rojo']) }}">✓ Confirmar ganador</a>
          @elseif($activeRound?->isConfirmingWinner())
            <a class="button button-primary" href="{{ route('admin.results.confirm', ['round' => $activeRound, 'result' => 'rojo']) }}">✓ Confirmar ganador</a>
          @elseif($selectedStream->isLive())
            <form method="POST" action="{{ route('admin.streams.rounds.open', $selectedStream) }}" style="display:contents">
              @csrf
              <button class="button button-primary" type="submit">＋ Abrir nueva jugada</button>
            </form>
            <form method="POST" action="{{ route('admin.streams.finish', $selectedStream) }}" style="display:contents" data-confirm="¿Finalizar esta transmisión? Ya no podrás abrir nuevas jugadas.">
              @csrf
              <button class="button button-outline" type="submit">■ Finalizar transmisión</button>
            </form>
          @endif
        </div>

        @if($activeRound?->acceptsOffers())
          <p class="form-note" style="text-align:left;margin-top:10px">Jugada {{ $activeRound->number }} abierta. Al confirmar el ganador, los premios se pagarán al instante y la transmisión seguirá en vivo para otra jugada.</p>
        @elseif($activeRound?->isConfirmingWinner())
          <p class="form-note" style="text-align:left;margin-top:10px">Jugada {{ $activeRound->number }} con participaciones cerradas. Revisa la vista previa antes de publicar el resultado.</p>
        @elseif($selectedStream->isLive())
          <p class="form-note" style="text-align:left;margin-top:10px">No hay jugada activa. Abre una nueva jugada cuando estés listo o finaliza la transmisión.</p>
        @elseif($selectedStream->isFinished())
          <p class="form-note" style="text-align:left;margin-top:10px">Transmisión finalizada. El historial de jugadas queda disponible abajo.</p>
        @endif

        <div class="panel-heading" style="margin-top:16px;margin-bottom:8px"><div><h3>Historial de jugadas</h3><p>Cada jugada se liquida por separado.</p></div></div>
        <div class="table-wrap">
          <table class="admin-table">
            <thead><tr><th>JUGADA</th><th>ESTADO</th><th>RESULTADO</th><th>PARTICIPACIONES</th><th>FECHA</th></tr></thead>
            <tbody>
              @forelse($rounds as $round)
                <tr>
                  <td><b>Jugada {{ $round->number }}</b></td>
                  <td><span class="status-badge {{ $roundBadge($round->status) }}">{{ strtoupper($round->status->label()) }}</span></td>
                  <td>{{ $round->result?->label() ?? '—' }}</td>
                  <td>{{ $round->matched_bets_count ?? 0 }} emparejadas</td>
                  <td>{{ ($round->finished_at ?? $round->opened_at ?? $round->created_at)?->format('d M, H:i') }}</td>
                </tr>
              @empty
                <tr><td colspan="5"><p class="form-note">Esta transmisión aún no tiene jugadas.</p></td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      @endif
    </section>

    <aside class="admin-side">
      <section class="panel">
        <div class="panel-heading"><div><h3>Monedero de plataforma</h3><p>Comisiones cobradas al confirmar resultados.</p></div></div>
        <strong style="font-size:26px">${{ number_format($platformBalance, 2) }}</strong>
        <p class="form-note" style="text-align:left">Saldo acumulado por comisiones de la plataforma.</p>
      </section>

      <section class="panel stream-queue">
        <div class="panel-heading"><div><h3>Comisiones recientes</h3><p>Últimos cobros acreditados a la plataforma.</p></div></div>
        <div class="stream-list">
          @forelse($platformMovements as $movement)
            <div class="stream-row">
              <div style="min-width:0">
                <b style="display:block;font-size:12px">{{ $movement->reference ?: 'Comisión' }}</b>
                <small style="color:var(--muted);font-size:11px">{{ $movement->stream?->code ?? 'N/D' }}{{ $movement->round ? ' · Jugada '.$movement->round->number : '' }} · {{ $movement->created_at->format('d M, H:i') }}</small>
              </div>
              <strong class="good" style="white-space:nowrap">+${{ number_format((float) $movement->amount, 2) }}</strong>
            </div>
          @empty
            <p class="form-note">Aún no hay comisiones registradas.</p>
          @endforelse
        </div>
      </section>

      <section class="panel stream-queue">
        <div class="panel-heading"><div><h3>Cola de transmisiones</h3><p>Selecciona una para previsualizar o editar.</p></div></div>
        <div class="stream-list">
          @forelse($streams as $stream)
            @php
              $streamEdit = [
                  'id' => $stream->id,
                  'code' => $stream->code,
                  'title' => $stream->title,
                  'left_color' => $stream->left_color?->value ?? $stream->leftColor()->value,
                  'right_color' => $stream->right_color?->value ?? $stream->rightColor()->value,
                  'start_at' => $stream->start_at?->format('Y-m-d\TH:i'),
                  'status' => $stream->status->value,
                  'platform' => $stream->platform?->value,
                  'embed_input' => $stream->embed_input,
                  'embed_url' => $stream->embedUrl(),
                  'source_href' => $stream->source_href,
              ];
              $rowRound = $stream->activeRound ?? $stream->currentRound;
            @endphp
            <div class="stream-row">
              <a href="{{ route('admin.streams.index', array_merge($currentQuery, ['stream' => $stream->id])) }}" style="min-width:0">
                <b style="display:block;font-size:12px">{{ $stream->code }} · {{ $stream->title }}</b>
                <small style="color:var(--muted);font-size:11px">{{ $stream->status->label() }}{{ $rowRound ? ' · Jugada '.$rowRound->number : '' }}</small>
              </a>
              <div class="stream-row-actions">
                <button class="row-action" type="button" data-edit-stream="{{ json_encode($streamEdit) }}">Editar</button>
                <form method="POST" action="{{ route('admin.streams.destroy', $stream) }}" data-confirm="¿Eliminar la transmisión {{ $stream->code }}?">
                  @csrf
                  @method('DELETE')
                  <button class="row-action danger" type="submit">Borrar</button>
                </form>
              </div>
            </div>
          @empty
            <p class="form-note">No hay transmisiones registradas.</p>
          @endforelse
        </div>
      </section>
    </aside>
  </div>
