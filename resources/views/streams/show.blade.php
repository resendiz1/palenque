@extends('layouts.app')

@section('title', 'Sala '.$stream->code)
@section('breadcrumb')<a href="{{ route('dashboard') }}">Plataforma</a> <span>/</span> <a href="{{ route('streams.index') }}">Inicio</a> <span>/</span> <b>Sala {{ $stream->code }}</b>@endsection

@php
    $isLive = $stream->isLive();
    $accepts = $activeRound?->acceptsOffers() ?? false;
    $isConfirming = $activeRound?->isConfirmingWinner() ?? false;
    $isFinished = $stream->isFinished();
    $result = $currentRound?->result;
    $leftColor = $stream->leftColor();
    $rightColor = $stream->rightColor();
    $leftOffers = $activeRound?->pendingOffersCount($leftColor->value) ?? 0;
    $rightOffers = $activeRound?->pendingOffersCount($rightColor->value) ?? 0;
    $embedUrl = $stream->embedUrl(autoplay: true);
    $chip = fn ($value) => \App\Services\ChipFormatter::format($value);
    $phaseEyebrow = match (true) {
        $accepts => 'TRANSMISIÓN EN VIVO',
        $isConfirming => 'CONFIRMANDO GANADOR',
        $isFinished => 'TRANSMISIÓN FINALIZADA',
        $isLive => 'ESPERANDO NUEVA JUGADA',
        default => 'PRÓXIMAMENTE',
    };
    $defaultStake = 0.0;
    $defaultPercentage = (int) ($defaultPercentage ?? 80);
    $defaultGain = 0.0;
    $defaultLoss = 0.0;
@endphp

@section('content')
<div class="page">
  <div class="room-heading">
    <div>
      <div class="eyebrow"><span class="pulse"></span> {{ $phaseEyebrow }} · {{ $stream->code }}@if($currentRound) · JUGADA {{ $currentRound->number }}@endif</div>
      <h1>{{ $stream->title }}</h1>
      <p>Las ofertas se emparejan directamente entre participantes dentro de la jugada activa.</p>
    </div>
    <span class="{{ $accepts ? 'status-open' : ($isConfirming ? 'status-review' : ($isFinished ? 'status-done' : 'status-soon')) }}">{{ $currentRound?->status->label() ?? $stream->status->label() }}</span>
  </div>

  @if($accepts)
    <div class="phase-banner phase-live">
      <b>Jugada {{ $activeRound->number }} en curso</b>
      <p>Las participaciones están abiertas. Elige lado, modalidad y porcentaje, y cubre una oferta compatible del lado contrario.</p>
    </div>
  @elseif($isConfirming)
    <div class="phase-banner phase-confirming">
      <b>Confirmando ganador de la jugada {{ $activeRound->number }}…</b>
      <p>El administrador está revisando el resultado. El ganador aparecerá pronto.</p>
    </div>
  @elseif($isFinished && $result)
    @if($result->isDraw())
      <div class="phase-banner phase-finished">
        <b>Resultado oficial{{ $currentRound ? ' · Jugada '.$currentRound->number : '' }}: Tablas</b>
        <p>Se devolvieron las fichas de esta jugada.</p>
      </div>
    @elseif($result->isVoid())
      <div class="phase-banner phase-finished">
        <b>Resultado oficial{{ $currentRound ? ' · Jugada '.$currentRound->number : '' }}: {{ $result->label() }}</b>
        <p>Las fichas de esta jugada se devolvieron sin comisión.</p>
      </div>
    @else
      <div class="phase-banner phase-winner">
        <span class="eyebrow">RESULTADO OFICIAL{{ $currentRound ? ' · JUGADA '.$currentRound->number : '' }}</span>
        <b>Gana {{ $result->label() }} · {{ $result === \App\Enums\StreamResult::Rojo ? ($stream->red_participant ?: 'Lado Rojo') : ($stream->green_participant ?: 'Lado Verde') }}</b>
        <p>Los premios se acreditaron al confirmar el resultado.</p>
      </div>
    @endif
  @elseif($isLive)
    <div class="phase-banner phase-confirming">
      <b>Esperando nueva jugada</b>
      <p>La transmisión sigue en vivo. El administrador abrirá la siguiente jugada en breve.</p>
    </div>
  @endif

  @if($isAdmin)
    <div class="panel" style="margin-bottom:16px;border-color:var(--line);background:var(--panel2)">
      <div class="panel-heading" style="margin-bottom:4px"><div><h3>Modo administrador: solo lectura</h3><p>Puedes consultar la sala, pero las participaciones y comentarios están reservados a participantes.</p></div><a class="button button-outline" href="{{ route('admin.streams.index', ['stream' => $stream->id]) }}">Gestionar transmisión</a></div>
    </div>
  @endif

  <div class="room-grid">
    <section class="room-main">
      <div class="video-large {{ $embedUrl ? 'video-embed' : '' }}">
        @if($embedUrl)
          <iframe src="{{ $embedUrl }}" title="Transmisión {{ $stream->code }}" allowfullscreen="true" allow="autoplay; clipboard-write; encrypted-media; picture-in-picture; web-share" referrerpolicy="strict-origin-when-cross-origin"></iframe>
        @else
          <div class="video-play">▶</div>
          <b>TRANSMISIÓN</b>
          <small>El reproductor se integrará cuando el administrador configure el embed.</small>
        @endif
        @if($isLive)
          <span class="live-pill" style="position:absolute;top:14px;left:14px"><i></i> EN VIVO</span>
        @endif
      </div>

      <div class="duel large-duel">
        <div class="duel-side side-a side-{{ $leftColor->value }}"><span class="side-label">{{ $leftColor->label() }}</span><b>{{ $stream->participantFor($leftColor) ?: 'Por definir' }}</b><small>{{ $leftOffers }} ofertas pendientes</small></div>
        <div class="versus">VS</div>
        <div class="duel-side side-b side-{{ $rightColor->value }}"><span class="side-label">{{ $rightColor->label() }}</span><b>{{ $stream->participantFor($rightColor) ?: 'Por definir' }}</b><small>{{ $rightOffers }} ofertas pendientes</small></div>
      </div>

      <section class="panel offer-panel">
        <div class="panel-heading">
          <div><h3>Ofertas para emparejar</h3><p>Selecciona una oferta compatible del lado contrario. La contraparte cubre la misma modalidad inversa, porcentaje y monto.</p></div>
          <span class="tiny-muted">{{ $offers->count() }} disponibles</span>
        </div>
        @forelse($offers as $offer)
          @php
              $offerTerms = $offer->terms($stream->commission_rate);
              $coverModality = $offer->modality?->opposite();
              $coverTerms = ($coverModality && $offer->percentage !== null)
                  ? \App\Services\BetCalculator::terms((string) $offer->amount, (int) $offer->percentage, $coverModality, $stream->commission_rate)
                  : null;
          @endphp
          <div class="offer-row">
            <div class="bet-icon {{ $offer->side === \App\Enums\BetSide::Rojo ? 'a-icon' : 'b-icon' }}">{{ $offer->side === \App\Enums\BetSide::Rojo ? 'R' : 'V' }}</div>
            <div class="offer-detail">
              <b>{{ $offer->user_id === auth()->id() ? 'Tu oferta' : \Illuminate\Support\Str::of($offer->user?->name ?? 'Usuario')->before(' ').'•••' }}</b>
              <small>
                {{ $offer->side->label() }}
                @if($offerTerms)
                  · {{ $offer->modality->label() }} {{ $offer->percentage }}%
                @else
                  · Sin modalidad
                @endif
                · {{ $chip($offer->amount) }}
              </small>
              @if($coverTerms && $coverModality)
                <small>Al cubrir: {{ $coverModality->label() }} {{ $offer->percentage }}% · ganas {{ $chip($coverTerms['net_profit']) }} / pierdes {{ $chip($coverTerms['loss_amount']) }} (comisión {{ $chip($coverTerms['commission']) }})</small>
              @else
                <small>Al cubrir: participación clásica por {{ $chip($offer->amount) }} del lado contrario (comisión 5% por lado si ganas).</small>
              @endif
            </div>
            <strong>{{ $chip($offer->amount) }}</strong>
            @if($isAdmin)
              <button class="button button-outline" type="button" disabled>Solo lectura</button>
            @elseif($offer->user_id === auth()->id())
              <form method="POST" action="{{ route('bets.cancel', $offer) }}">
                @csrf
                <button class="button button-outline" type="submit">Cancelar</button>
              </form>
            @elseif($accepts)
              <form method="POST" action="{{ route('bets.cover', $offer) }}">
                @csrf
                <button class="button button-primary" type="submit">Cubrir oferta</button>
              </form>
            @else
              <button class="button button-outline" type="button" disabled>Cerrada</button>
            @endif
          </div>
        @empty
          <p class="form-note">Aún no hay ofertas pendientes en esta jugada. @if($accepts)Crea la primera y espera una contraparte.@elseif($isLive)Espera a que se abra la siguiente jugada.@endif</p>
        @endforelse
      </section>

      @if(! $isAdmin && $myActiveBets->isNotEmpty())
      <section class="panel">
        <div class="panel-heading"><div><h3>Mis participaciones en esta jugada</h3><p>Ofertas y emparejamientos activos de la jugada actual.</p></div></div>
        <div class="table-wrap">
          <table>
            <thead><tr><th>LADO</th><th>MODALIDAD</th><th>FICHAS</th><th>ESTADO</th><th></th></tr></thead>
            <tbody>
              @foreach($myActiveBets as $bet)
                @php $betTerms = $bet->terms($stream->commission_rate); @endphp
                <tr>
                  <td><span class="bet-icon {{ $bet->side === \App\Enums\BetSide::Rojo ? 'a-icon' : 'b-icon' }}">{{ $bet->side === \App\Enums\BetSide::Rojo ? 'R' : 'V' }}</span> {{ $bet->side->label() }}</td>
                  <td>
                    @if($betTerms)
                      <b>{{ $bet->modality->label() }} {{ $bet->percentage }}%</b>
                      <small>Gana {{ $chip($betTerms['net_profit']) }} / pierde {{ $chip($betTerms['loss_amount']) }}</small>
                    @else
                      <b>Sin modalidad</b>
                      <small>Participación clásica</small>
                    @endif
                  </td>
                  <td>{{ $chip($bet->amount) }}</td>
                  <td><span class="{{ $bet->status === \App\Enums\BetStatus::Emparejada ? 'status-open' : 'status-review' }}">{{ $bet->status->label() }}</span></td>
                  <td>
                    @if($bet->status === \App\Enums\BetStatus::Pendiente)
                      <form method="POST" action="{{ route('bets.cancel', $bet) }}">
                        @csrf
                        <button class="row-action" type="submit">Cancelar</button>
                      </form>
                    @endif
                  </td>
                </tr>
              @endforeach
            </tbody>
          </table>
        </div>
      </section>
      @endif

      <section class="panel">
        <div class="panel-heading"><div><h3>Historial de jugadas</h3><p>Resultados de esta transmisión.</p></div><span class="tiny-muted">{{ $rounds->count() }} jugadas</span></div>
        <div class="table-wrap">
          <table>
            <thead><tr><th>JUGADA</th><th>ESTADO</th><th>RESULTADO</th><th>FECHA</th></tr></thead>
            <tbody>
              @forelse($rounds as $round)
                <tr>
                  <td><b>Jugada {{ $round->number }}</b>@if($round->id === $currentRound?->id) <small>actual</small>@endif</td>
                  <td>{{ $round->status->label() }}</td>
                  <td>{{ $round->result?->label() ?? '—' }}</td>
                  <td>{{ ($round->finished_at ?? $round->opened_at ?? $round->created_at)?->format('d M, H:i') }}</td>
                </tr>
              @empty
                <tr><td colspan="4"><p class="form-note">Aún no hay jugadas registradas.</p></td></tr>
              @endforelse
            </tbody>
          </table>
        </div>
      </section>

      <section class="panel comments">
        <div class="panel-heading"><h3>Comentarios de la sala</h3><span class="tiny-muted" data-comment-count>{{ $stream->comments->count() }} {{ $stream->comments->count() === 1 ? 'mensaje' : 'mensajes' }}</span></div>
        <div id="room-comments" data-url="{{ route('comments.index', $stream) }}">
          <div data-comment-list>
            @include('partials.room-comments', ['comments' => $stream->comments->sortByDesc('created_at')->take(8)])
          </div>
        </div>
        @if($isAdmin)
          <p class="form-note">El modo administrador es de solo lectura; los comentarios están reservados a participantes.</p>
        @else
          <form id="room-comment-form" method="POST" action="{{ route('comments.store', $stream) }}" class="comment-input" style="gap:10px" data-no-ajax>
            @csrf
            <input name="body" type="text" maxlength="280" required placeholder="Escribe un comentario…" style="flex:1;border:1px solid var(--line);border-radius:7px;padding:9px 11px;font:500 14px var(--font-body)">
            <button class="button button-primary" type="submit">Comentar</button>
          </form>
          <p class="form-note form-error" data-comment-error hidden></p>
        @endif
      </section>
    </section>

    <aside class="room-side">
      @if($isAdmin)
        <section class="panel create-offer">
          <h3>Consola de administración</h3>
          <p>El administrador no realiza participaciones. Desde la consola puedes gestionar esta transmisión y revisar los movimientos de los usuarios.</p>
          <div style="display:grid;gap:8px">
            <a class="button button-primary full" href="{{ route('admin.streams.index', ['stream' => $stream->id]) }}">Gestionar transmisión</a>
            <a class="button button-outline full" href="{{ route('admin.movements.index') }}">Revisar depósitos</a>
            <a class="button button-quiet full" href="{{ route('admin.users.index') }}">Gestionar usuarios</a>
          </div>
        </section>
      @else
        @include('partials.balance-card', ['wallet' => $wallet])

        <section class="panel create-offer">
          <h3>Crear una oferta</h3>
          <p>Elige lado y, si quieres, una modalidad DAR/AGARRAR con porcentaje. Sin modalidad la participación será clásica. El monto base se retiene mientras esperas una contraparte compatible.</p>
          @if($accepts)
            <form id="offer-form" method="POST" action="{{ route('bets.store', $stream) }}" data-unit="chips" data-commission-rate="{{ (float) $stream->commission_rate }}" data-available="{{ (float) $wallet->available_balance }}">
              @csrf
              <label>Selecciona tu lado</label>
              <div class="choose-side">
                <button type="button" class="side-choice side-rojo selected" data-side="rojo">ROJO</button>
                <button type="button" class="side-choice side-verde" data-side="verde">VERDE</button>
              </div>
              <input type="hidden" name="side" value="rojo">

              <label>Modalidad</label>
              <div class="modality-grid" data-modality-group>
                <button type="button" class="selected" data-modality="">Sin modalidad</button>
                <button type="button" data-modality="dar">DAR</button>
                <button type="button" data-modality="agarra">AGARRAR</button>
              </div>
              <input type="hidden" name="modality" value="">

              <div data-term-fields>
                <label for="offer-percentage">Porcentaje</label>
                <select id="offer-percentage" class="form-control" name="percentage" data-percentage>
                  @foreach($percentages as $percentage)
                    <option value="{{ $percentage }}" @selected($percentage === $defaultPercentage)>{{ $percentage }}%</option>
                  @endforeach
                </select>
              </div>

              <label for="offer-amount">Monto base</label>
              <input id="offer-amount" class="form-control" type="number" min="1" step="0.01" inputmode="decimal" name="amount" data-amount value="" readonly required aria-describedby="offer-amount-help">
              <div class="denom-grid">
                @foreach($denominations as $denomination)
                  <button type="button" data-value="{{ $denomination }}">{{ $chip($denomination) }}</button>
                @endforeach
              </div>
              <div class="denom-toolbar">
                <small id="offer-amount-help">Suma fichas con los botones.</small>
                <button type="button" class="clear-amount" data-clear-amount disabled>Limpiar monto</button>
              </div>

              <div class="offer-summary"><span>Modalidad seleccionada</span><b data-summary-modality>Sin modalidad</b></div>
              <div class="offer-summary" data-summary-row-percentage hidden><span>Porcentaje</span><b data-summary-percentage>{{ $defaultPercentage }}%</b></div>
              <div class="offer-summary"><span>Monto base</span><b data-summary-amount>{{ $chip($defaultStake) }}</b></div>
              <div class="offer-summary" data-summary-row-gain hidden><span>Ganancia potencial</span><b data-summary-gain>{{ $chip($defaultGain) }}</b></div>
              <div class="offer-summary" data-summary-row-loss hidden><span>Pérdida potencial</span><b data-summary-loss>{{ $chip($defaultLoss) }}</b></div>
              <div class="offer-summary" data-summary-row-commission><span>Comisión ({{ rtrim(rtrim(number_format((float) $stream->commission_rate, 2, '.', ''), '0'), '.') }}% del premio ganado)</span><b data-summary-commission>{{ $chip(round($defaultStake * (float) $stream->commission_rate / 100, 2)) }}</b></div>
              <div class="offer-summary" data-summary-row-prize><span>Premio estimado si ganas</span><b data-summary-prize>{{ $chip(round($defaultStake * 2 - ($defaultStake * (float) $stream->commission_rate / 100), 2)) }}</b></div>
              <button class="button button-primary full" type="submit" disabled>Crear oferta</button>
              <small class="form-note" data-summary-note>Sin modalidad: participación clásica (comisión 5% por lado). DAR/AGARRAR: la comisión se cobra al ganar ({{ rtrim(rtrim(number_format((float) $stream->commission_rate, 2, '.', ''), '0'), '.') }}% del premio ganado). DAR: ganas el porcentaje y pierdes el 100%. AGARRAR: ganas el 100% y pierdes el porcentaje.</small>
            </form>
          @elseif($isConfirming)
            <p class="form-note">Confirmando ganador… el ganador aparecerá pronto. Las participaciones están cerradas.</p>
          @elseif($isFinished)
            <p class="form-note">Esta transmisión ya finalizó. Consulta el historial de jugadas.</p>
          @else
            <p class="form-note">Las participaciones abrirán cuando el administrador abra una nueva jugada.</p>
          @endif
        </section>
      @endif

      <section class="panel" id="reglas">
        <h3>Reglas de esta sala</h3>
        <ul class="rules">
          <li>Las participaciones aplican solo a la jugada abierta actual.</li>
          <li>Sin modalidad: aplica la participación clásica por fichas del lado contrario. Si ganas se cobra la comisión configurada.</li>
          <li>Con modalidad: el emparejamiento requiere lado contrario, modalidad contraria (DAR/AGARRAR), mismo porcentaje y mismo monto.</li>
          <li>DAR: si ganas obtienes el porcentaje seleccionado del monto base menos comisión; si pierdes, pierdes el 100% del monto base.</li>
          <li>AGARRAR: si ganas obtienes el 100% del monto base menos comisión; si pierdes, pierdes solo el porcentaje seleccionado.</li>
          <li>El monto base se mantiene retenido mientras la oferta está activa. En tablas se reembolsa con comisión por lado; en caída el reembolso es completo sin comisión.</li>
        </ul>
      </section>
    </aside>
  </div>
</div>
@endsection
