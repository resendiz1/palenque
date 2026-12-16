@php
    $streamBadge = fn ($status) => match ($status) {
        \App\Enums\StreamStatus::ApuestasAbiertas => 'status-open',
        \App\Enums\StreamStatus::ConfirmandoGanador => 'status-review',
        \App\Enums\StreamStatus::Programada => 'status-soon',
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
              <button class="button button-primary" type="submit">● Publicar</button>
            </form>
          @endif
          @if($selectedStream->acceptsOffers())
            <form method="POST" action="{{ route('admin.streams.close', $selectedStream) }}" style="display:contents" data-confirm="¿Cerrar las participaciones de esta transmisión?">
              @csrf
              <button class="button button-outline" type="submit">⊘ Cerrar participaciones</button>
            </form>
          @endif
          @if($selectedStream->isConfirmingWinner())
            <a class="button button-primary" href="{{ route('admin.results.confirm', ['stream' => $selectedStream, 'result' => 'rojo']) }}">✓ Confirmar ganador</a>
          @endif
        </div>

        @if($selectedStream->isConfirmingWinner())
          <p class="form-note" style="text-align:left;margin-top:10px">Las participaciones están cerradas. Revisa la vista previa de ganadores, comisión y premios antes de publicar el resultado.</p>
        @endif

        @if($selectedStream->isFinished() && $selectedStream->result)
          <p class="form-note" style="text-align:left;margin-top:10px">Resultado publicado: <b style="color:var(--text)">{{ $selectedStream->result->label() }}</b>. Los premios quedan sujetos a aprobación en la bandeja de movimientos.</p>
        @endif

        @if($prizeMovements->isNotEmpty())
          <div class="panel-heading" style="margin:16px 0 6px"><div><h3>Pagos de premios pendientes</h3><p>Aprueba para acreditar el premio o rechaza para devolver la participación retenida.</p></div><span class="tiny-muted">{{ $prizeMovements->count() }} por revisar</span></div>
          <div class="table-wrap">
            <table class="admin-table">
              <thead><tr><th>GANADOR</th><th>MONTO</th><th>REFERENCIA</th><th>ACCIONES</th></tr></thead>
              <tbody>
                @foreach($prizeMovements as $movement)
                  <tr>
                    <td><b>{{ $movement->user?->displayName() ?? 'Usuario' }}</b><small>{{ $movement->user?->email }}</small></td>
                    <td class="good">+${{ number_format((float) $movement->amount, 2) }}</td>
                    <td><small>{{ $movement->reference ?: 'Premio' }}</small></td>
                    <td>
                      <form method="POST" action="{{ route('admin.movements.approve', $movement) }}" style="display:inline">
                        @csrf
                        <button class="row-action approve" type="submit">Aprobar</button>
                      </form>
                      <form method="POST" action="{{ route('admin.movements.reject', $movement) }}" style="display:inline" data-confirm="¿Rechazar este premio y devolver la participación retenida?">
                        @csrf
                        <button class="row-action reject" type="submit">Rechazar</button>
                      </form>
                    </td>
                  </tr>
                @endforeach
              </tbody>
            </table>
          </div>
        @endif
      @endif
    </section>

    <aside class="admin-side">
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
            @endphp
            <div class="stream-row">
              <a href="{{ route('admin.streams.index', array_merge($currentQuery, ['stream' => $stream->id])) }}" style="min-width:0">
                <b style="display:block;font-size:12px">{{ $stream->code }} · {{ $stream->title }}</b>
                <small style="color:var(--muted);font-size:11px">{{ $stream->status->label() }} · {{ match ($stream->status) { \App\Enums\StreamStatus::ApuestasAbiertas => 'Participaciones abiertas', \App\Enums\StreamStatus::ConfirmandoGanador => 'Cerradas · por confirmar', \App\Enums\StreamStatus::Finalizada => 'Resultado publicado', default => 'Sin publicar' } }}</small>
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
</div>
