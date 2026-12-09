@extends('layouts.app')

@section('title', 'Sala '.$stream->code)
@section('breadcrumb')<a href="{{ route('dashboard') }}">Plataforma</a> <span>/</span> <a href="{{ route('streams.index') }}">Inicio</a> <span>/</span> <b>Sala {{ $stream->code }}</b>@endsection

@php
    $isLive = $stream->status === \App\Enums\StreamStatus::EnVivo;
    $accepts = $stream->acceptsOffers();
    $redOffers = $stream->pendingOffersCount('rojo');
    $greenOffers = $stream->pendingOffersCount('verde');
    $embedUrl = $stream->embedUrl();
@endphp

@section('content')
<div class="page">
  <div class="room-heading">
    <div>
      <div class="eyebrow"><span class="pulse"></span> {{ $isLive ? 'TRANSMISIÓN EN VIVO' : strtoupper($stream->status->label()) }} · {{ $stream->code }}</div>
      <h1>{{ $stream->title }}</h1>
      <p>Las ofertas se emparejan directamente entre participantes.</p>
    </div>
    <span class="{{ $stream->offers_open && $isLive ? 'status-open' : 'status-review' }}">{{ $stream->offers_open && $isLive ? 'Apuestas abiertas' : 'Apuestas cerradas' }}</span>
  </div>

  @if($isAdmin)
    <div class="panel" style="margin-bottom:16px;border-color:var(--line);background:var(--panel2)">
      <div class="panel-heading" style="margin-bottom:4px"><div><h3>Modo administrador: solo lectura</h3><p>Puedes consultar la sala, pero las apuestas y comentarios están reservados a participantes.</p></div><a class="button button-outline" href="{{ route('admin.streams.index', ['stream' => $stream->id]) }}">Gestionar transmisión</a></div>
    </div>
  @endif

  <div class="room-grid">
    <section class="room-main">
      <div class="video-large" style="padding:0;overflow:hidden">
        @if($embedUrl)
          <iframe src="{{ $embedUrl }}" title="Transmisión {{ $stream->code }}" style="border:0;width:100%;height:100%" allowfullscreen="true" allow="autoplay; clipboard-write; encrypted-media; picture-in-picture; web-share" referrerpolicy="strict-origin-when-cross-origin"></iframe>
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
          <div><h3>Ofertas para emparejar</h3><p>Selecciona una oferta del lado contrario para cubrir el mismo importe.</p></div>
          <span class="tiny-muted">{{ $offers->count() }} disponibles</span>
        </div>
        @forelse($offers as $offer)
          <div class="offer-row">
            <div class="bet-icon {{ $offer->side === \App\Enums\BetSide::Rojo ? 'a-icon' : 'b-icon' }}">{{ $offer->side === \App\Enums\BetSide::Rojo ? 'R' : 'V' }}</div>
            <div class="offer-detail">
              <b>{{ $offer->user_id === auth()->id() ? 'Tu oferta' : \Illuminate\Support\Str::of($offer->user?->name ?? 'Usuario')->before(' ').'•••' }}</b>
              <small>Busca contraparte · {{ $offer->side->label() }}</small>
            </div>
            <strong>${{ number_format((float) $offer->amount, 0) }}</strong>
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
        <div class="panel-heading"><div><h3>Mis apuestas en esta sala</h3><p>Ofertas y emparejamientos activos.</p></div></div>
        <div class="table-wrap">
          <table>
            <thead><tr><th>LADO</th><th>IMPORTE</th><th>ESTADO</th><th></th></tr></thead>
            <tbody>
              @foreach($myActiveBets as $bet)
                <tr>
                  <td><span class="bet-icon {{ $bet->side === \App\Enums\BetSide::Rojo ? 'a-icon' : 'b-icon' }}">{{ $bet->side === \App\Enums\BetSide::Rojo ? 'R' : 'V' }}</span> {{ $bet->side->label() }}</td>
                  <td>${{ number_format((float) $bet->amount, 2) }}</td>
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
        <div class="panel-heading"><h3>Comentarios de la sala</h3><span class="tiny-muted">{{ $stream->comments->count() }} mensajes</span></div>
        @forelse($stream->comments->sortByDesc('created_at')->take(8) as $comment)
          <div class="comment">
            <div class="avatar">{{ $comment->user?->initials() }}</div>
            <div>
              <b>{{ $comment->user?->displayName() }}</b>
              <p>{{ $comment->body }}</p>
              <small>{{ $comment->created_at->diffForHumans() }}</small>
            </div>
          </div>
        @empty
          <p class="form-note">Sé el primero en comentar.</p>
        @endforelse
        @if($isAdmin)
          <p class="form-note">El modo administrador es de solo lectura; los comentarios están reservados a participantes.</p>
        @else
          <form method="POST" action="{{ route('comments.store', $stream) }}" class="comment-input" style="gap:10px">
            @csrf
            <input name="body" type="text" maxlength="280" required placeholder="Escribe un comentario…" style="flex:1;border:1px solid var(--line);border-radius:7px;padding:9px 11px;font:500 14px var(--font-body)">
            <button class="button button-primary" type="submit">Comentar</button>
          </form>
        @endif
      </section>
    </section>

    <aside class="room-side">
      @if($isAdmin)
        <section class="panel create-offer">
          <h3>Consola de administración</h3>
          <p>El administrador no participa en apuestas. Desde la consola puedes gestionar esta transmisión y revisar los movimientos de los usuarios.</p>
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
            <form id="offer-form" method="POST" action="{{ route('bets.store', $stream) }}">
              @csrf
              <label>Selecciona tu lado</label>
              <div class="choose-side">
                <button type="button" class="side-choice side-rojo selected" data-side="rojo">ROJO</button>
                <button type="button" class="side-choice side-verde" data-side="verde">VERDE</button>
              </div>
              <input type="hidden" name="side" value="rojo">
              <label>Importe de la oferta</label>
              <div class="denom-grid">
                @foreach($denominations as $denomination)
                  <button type="button" data-value="{{ $denomination }}" class="{{ $loop->index === 2 ? 'selected' : '' }}">${{ number_format($denomination) }}</button>
                @endforeach
              </div>
              <input type="hidden" name="amount" data-amount value="{{ $denominations[2] ?? 500 }}">
              <div class="offer-summary"><span>Importe seleccionado</span><b data-summary-amount>${{ number_format($denominations[2] ?? 500, 2) }}</b></div>
              <button class="button button-primary full" type="submit">Crear oferta</button>
              <small class="form-note">El importe se retiene de tu saldo disponible hasta que se empareje o canceles.</small>
            </form>
          @else
            <p class="form-note">Las apuestas de esta transmisión están cerradas.</p>
          @endif
        </section>
      @endif

      <section class="panel" id="reglas">
        <h3>Reglas de esta sala</h3>
        <ul class="rules">
          <li>El emparejamiento requiere el mismo importe en el lado contrario.</li>
          <li>El crédito se mantiene retenido mientras la oferta está activa.</li>
          <li>Al ganar se acredita el pozo menos la comisión del {{ number_format((float) $stream->commission_rate, 0) }}% sobre la ganancia.</li>
          <li>En tablas o caída de transmisión se devuelve el importe sin comisión.</li>
        </ul>
      </section>
    </aside>
  </div>
</div>
@endsection
