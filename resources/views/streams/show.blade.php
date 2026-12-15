@extends('layouts.app')

@section('title', 'Sala '.$stream->code)
@section('breadcrumb')<a href="{{ route('dashboard') }}">Plataforma</a> <span>/</span> <a href="{{ route('streams.index') }}">Inicio</a> <span>/</span> <b>Sala {{ $stream->code }}</b>@endsection

@php
    $isLive = $stream->isLive();
    $accepts = $stream->acceptsOffers();
    $isConfirming = $stream->isConfirmingWinner();
    $isFinished = $stream->isFinished();
    $result = $stream->result;
    $redOffers = $stream->pendingOffersCount('rojo');
    $greenOffers = $stream->pendingOffersCount('verde');
    $embedUrl = $stream->embedUrl(autoplay: true);
    $chip = fn ($value) => \App\Services\ChipFormatter::format($value);
    $phaseEyebrow = match ($stream->status) {
        \App\Enums\StreamStatus::ApuestasAbiertas => 'TRANSMISIÓN EN VIVO',
        \App\Enums\StreamStatus::ConfirmandoGanador => 'CONFIRMANDO GANADOR',
        \App\Enums\StreamStatus::Finalizada => 'TRANSMISIÓN FINALIZADA',
        default => 'PRÓXIMAMENTE',
    };
    $defaultStake = (float) ($denominations[2] ?? 500);
    $defaultCommission = round($defaultStake * (float) $stream->commission_rate / 100, 2);
    $defaultPrize = round($defaultStake * 2 - $defaultCommission, 2);
@endphp

@section('content')
<div class="page">
  <div class="room-heading">
    <div>
      <div class="eyebrow"><span class="pulse"></span> {{ $phaseEyebrow }} · {{ $stream->code }}</div>
      <h1>{{ $stream->title }}</h1>
      <p>Las ofertas se emparejan directamente entre participantes.</p>
    </div>
    <span class="{{ $accepts ? 'status-open' : ($isConfirming ? 'status-review' : ($isFinished ? 'status-done' : 'status-soon')) }}">{{ $stream->status->label() }}</span>
  </div>

  @if($accepts)
    <div class="phase-banner phase-live">
      <b>Jugada en curso</b>
      <p>Las participaciones están abiertas. Elige tu lado y cubre una oferta del lado contrario.</p>
    </div>
  @elseif($isConfirming)
    <div class="phase-banner phase-confirming">
      <b>Confirmando ganador…</b>
      <p>El administrador está revisando el resultado. El ganador aparecerá pronto.</p>
    </div>
  @elseif($isFinished && $result)
    @if($result->isDraw())
      <div class="phase-banner phase-finished">
        <b>Resultado oficial: Tablas</b>
        <p>Se devolvieron las fichas con una comisión del 5% (2.5% por lado).</p>
      </div>
    @elseif($result->isVoid())
      <div class="phase-banner phase-finished">
        <b>Resultado oficial: {{ $result->label() }}</b>
        <p>Las fichas de esta jugada se devolvieron sin comisión.</p>
      </div>
    @else
      <div class="phase-banner phase-winner">
        <span class="eyebrow">RESULTADO OFICIAL</span>
        <b>Gana {{ $result->label() }} · {{ $result === \App\Enums\StreamResult::Rojo ? ($stream->red_participant ?: 'Lado Rojo') : ($stream->green_participant ?: 'Lado Verde') }}</b>
        <p>Los premios se acreditan al aprobarse el pago correspondiente.</p>
      </div>
    @endif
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
        <div class="duel-side side-a"><span class="side-label">ROJO</span><b>{{ $stream->red_participant ?: 'Por definir' }}</b><small>{{ $redOffers }} ofertas pendientes</small></div>
        <div class="versus">VS</div>
        <div class="duel-side side-b"><span class="side-label">VERDE</span><b>{{ $stream->green_participant ?: 'Por definir' }}</b><small>{{ $greenOffers }} ofertas pendientes</small></div>
      </div>

      <section class="panel offer-panel">
        <div class="panel-heading">
          <div><h3>Ofertas para emparejar</h3><p>Selecciona una oferta del lado contrario para cubrir las mismas fichas.</p></div>
          <span class="tiny-muted">{{ $offers->count() }} disponibles</span>
        </div>
        @forelse($offers as $offer)
          <div class="offer-row">
            <div class="bet-icon {{ $offer->side === \App\Enums\BetSide::Rojo ? 'a-icon' : 'b-icon' }}">{{ $offer->side === \App\Enums\BetSide::Rojo ? 'R' : 'V' }}</div>
            <div class="offer-detail">
              <b>{{ $offer->user_id === auth()->id() ? 'Tu oferta' : \Illuminate\Support\Str::of($offer->user?->name ?? 'Usuario')->before(' ').'•••' }}</b>
              <small>Busca contraparte · {{ $offer->side->label() }}</small>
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
          <p class="form-note">Aún no hay ofertas pendientes. Crea la primera y espera una contraparte.</p>
        @endforelse
      </section>

      @if(! $isAdmin && $myActiveBets->isNotEmpty())
      <section class="panel">
        <div class="panel-heading"><div><h3>Mis participaciones en esta sala</h3><p>Ofertas y emparejamientos activos.</p></div></div>
        <div class="table-wrap">
          <table>
            <thead><tr><th>LADO</th><th>FICHAS</th><th>ESTADO</th><th></th></tr></thead>
            <tbody>
              @foreach($myActiveBets as $bet)
                <tr>
                  <td><span class="bet-icon {{ $bet->side === \App\Enums\BetSide::Rojo ? 'a-icon' : 'b-icon' }}">{{ $bet->side === \App\Enums\BetSide::Rojo ? 'R' : 'V' }}</span> {{ $bet->side->label() }}</td>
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
          <p>Elige un lado y una denominación. Tu crédito quedaría retenido mientras esperas una contraparte.</p>
          @if($accepts)
            <form id="offer-form" method="POST" action="{{ route('bets.store', $stream) }}" data-unit="chips" data-commission-rate="{{ (float) $stream->commission_rate }}">
              @csrf
              <label>Selecciona tu lado</label>
              <div class="choose-side">
                <button type="button" class="side-choice side-rojo selected" data-side="rojo">ROJO</button>
                <button type="button" class="side-choice side-verde" data-side="verde">VERDE</button>
              </div>
              <input type="hidden" name="side" value="rojo">
              <label>Fichas de la oferta</label>
              <div class="denom-grid">
                @foreach($denominations as $denomination)
                  <button type="button" data-value="{{ $denomination }}" class="{{ $loop->index === 2 ? 'selected' : '' }}">{{ $chip($denomination) }}</button>
                @endforeach
              </div>
              <input type="hidden" name="amount" data-amount value="{{ $denominations[2] ?? 500 }}">
              <div class="offer-summary"><span>Fichas seleccionadas</span><b data-summary-amount>{{ $chip($denominations[2] ?? 500) }}</b></div>
              <div class="offer-summary"><span>Comisión (5% por lado)</span><b data-summary-commission>{{ $chip($defaultCommission) }}</b></div>
              <div class="offer-summary"><span>Premio estimado si ganas</span><b data-summary-prize>{{ $chip($defaultPrize) }}</b></div>
              <button class="button button-primary full" type="submit">Crear oferta</button>
              <small class="form-note">La comisión es 5% de cada lado (10% de tu participación). Premio = fichas × 2 − comisión. Las fichas se retienen hasta que se emparejen o canceles.</small>
            </form>
          @elseif($isConfirming)
            <p class="form-note">Confirmando ganador… el ganador aparecerá pronto. Las participaciones están cerradas.</p>
          @elseif($isFinished)
            <p class="form-note">Esta transmisión ya finalizó. Consulta el resultado en la parte superior.</p>
          @else
            <p class="form-note">Las participaciones abrirán cuando el administrador publique la transmisión.</p>
          @endif
        </section>
      @endif

      <section class="panel" id="reglas">
        <h3>Reglas de esta sala</h3>
        <ul class="rules">
          <li>El emparejamiento requiere las mismas fichas en el lado contrario.</li>
          <li>El crédito se mantiene retenido mientras la oferta está activa.</li>
          <li>La comisión es 5% de cada lado (10% de la participación del ganador). El premio es fichas × 2 menos la comisión.</li>
          <li>En tablas se devuelve la participación menos una comisión del 5% (2.5% por lado). En caída se devuelven las fichas sin comisión.</li>
        </ul>
      </section>
    </aside>
  </div>
</div>
@endsection
