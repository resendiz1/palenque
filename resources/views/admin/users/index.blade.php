@extends('layouts.admin')

@section('title', 'Usuarios')

@php
    $verificationBadge = fn ($verified) => $verified ? 'status-open' : 'status-review';
@endphp

@section('content')
<div class="page admin-page">
  <section class="welcome admin-welcome">
    <div>
      <div class="eyebrow"><span class="pulse"></span> GESTIÓN DE USUARIOS</div>
      <h1>Participantes</h1>
      <p>Consulta perfiles, verifica datos y ajusta saldos con trazabilidad.</p>
    </div>
    <div class="welcome-actions">
      <a class="button button-quiet" href="{{ route('admin.dashboard') }}">← Volver al resumen</a>
    </div>
  </section>

  <section class="metrics admin-metrics admin-metrics--duo" aria-label="Resumen de usuarios">
    <article class="metric">
      <div class="metric-top"><span>Usuarios registrados</span><span class="metric-icon green">♟</span></div>
      <strong>{{ str_pad((string) $stats['total_users'], 2, '0', STR_PAD_LEFT) }}</strong>
      <small>Cuentas en la plataforma</small>
    </article>
    <article class="metric">
      <div class="metric-top"><span>Participando en transmisiones</span><span class="metric-icon blue">◉</span></div>
      <strong>{{ str_pad((string) $stats['participating_users'], 2, '0', STR_PAD_LEFT) }}</strong>
      <small>Con participaciones activas</small>
    </article>
  </section>

  <section class="panel movements-panel">
    <div class="panel-heading">
      <div><h3>Usuarios registrados</h3><p>Participantes de la plataforma.</p></div>
      <span class="tiny-muted">{{ $users->total() }} registros</span>
    </div>

    <form method="GET" action="{{ route('admin.users.index') }}" class="admin-toolbar">
      <label class="search-field">
        <span aria-hidden="true">⌕</span>
        <input name="q" type="search" value="{{ $filters['query'] }}" placeholder="Buscar nombre, correo o teléfono" aria-label="Buscar usuarios">
      </label>
      <label class="select-field">
        <span class="sr-only">Filtrar por verificación</span>
        <select name="verification">
          <option value="todos" @selected($filters['verification'] === 'todos')>Toda verificación</option>
          <option value="pendiente" @selected($filters['verification'] === 'pendiente')>Identidad pendiente</option>
          <option value="verificado" @selected($filters['verification'] === 'verificado')>Identidad verificada</option>
        </select>
      </label>
      <button class="button button-outline" type="submit">Filtrar</button>
    </form>

    <div class="table-wrap">
      <table class="admin-table">
        <thead><tr><th>USUARIO</th><th>CONTACTO</th><th>VERIFICACIÓN</th><th>DISPONIBLE</th><th>RETENIDO</th><th>TRANSMISIONES</th><th>ACTIVIDAD</th><th>ACCIONES</th></tr></thead>
        <tbody>
          @forelse($users as $user)
            <tr>
              <td>
                <a href="{{ route('admin.users.show', $user) }}"><b>{{ $user->displayName() }}</b></a>
                <small>Registro {{ $user->created_at->format('d M Y') }}</small>
                @if($user->isBlocked())
                  <span class="status-rejected" title="{{ $user->blocked_reason }}">Bloqueado</span>
                @endif
              </td>
              <td>
                <b style="font-size:12px">{{ $user->email }}</b>
                <small>{{ $user->phone ?: 'Sin teléfono' }}</small>
              </td>
              <td>
                <div style="display:flex;gap:4px;flex-wrap:wrap">
                  <span class="{{ $verificationBadge($user->email_verified_at) }}">Correo</span>
                  <span class="{{ $verificationBadge($user->phone_verified_at) }}">Teléfono</span>
                  <span class="{{ $verificationBadge($user->identity_verified_at) }}">Identidad</span>
                </div>
              </td>
              <td>
                <b>${{ number_format((float) ($user->wallet?->available_balance ?? 0), 2) }}</b>
                <small>Disponible</small>
              </td>
              <td>
                <b>${{ number_format((float) ($user->wallet?->held_balance ?? 0), 2) }}</b>
                <small>Total retenido</small>
              </td>
              <td>
                @if($user->streams->isEmpty())
                  <span class="tiny-muted">—</span>
                @else
                  <div class="stream-tags">
                    @foreach($user->streams as $stream)
                      <a class="status-done" href="{{ route('admin.streams.index', ['stream' => $stream->id]) }}" title="{{ $stream->title }}">{{ $stream->code }}</a>
                    @endforeach
                  </div>
                @endif
              </td>
              <td>
                <b style="font-size:12px">{{ $user->bets_count }} participaciones</b>
                <small>{{ $user->movements_count }} movimientos</small>
              </td>
              <td>
                <div style="display:flex;gap:4px;flex-wrap:wrap">
                  <a class="row-action" href="{{ route('admin.users.show', $user) }}">Ficha</a>
                  <button class="row-action" type="button"
                    data-history-url="{{ route('admin.users.bets', $user) }}"
                    data-history-title="Participaciones de {{ $user->displayName() }}"
                    data-history-subtitle="Historial de participaciones"
                    data-history-full="{{ route('admin.users.show', $user) }}">Participaciones</button>
                  <button class="row-action" type="button"
                    data-history-url="{{ route('admin.users.movements', $user) }}"
                    data-history-title="Movimientos de {{ $user->displayName() }}"
                    data-history-subtitle="Depósitos, retiros, ajustes y reembolsos"
                    data-history-full="{{ route('admin.users.show', $user) }}">Movimientos</button>
                  @if($user->isBlocked())
                    <form method="POST" action="{{ route('admin.users.unblock', $user) }}" style="display:inline" data-confirm="¿Desbloquear a {{ $user->displayName() }}?">
                      @csrf
                      <button class="row-action approve" type="submit">Desbloquear</button>
                    </form>
                  @else
                    <button class="row-action danger" type="button"
                      data-block-url="{{ route('admin.users.block', $user) }}"
                      data-block-name="{{ $user->displayName() }}">Bloquear</button>
                  @endif
                </div>
              </td>
            </tr>
          @empty
            <tr><td colspan="8"><p class="form-note">Sin usuarios para este filtro.</p></td></tr>
          @endforelse
        </tbody>
      </table>
    </div>

    @include('partials.pagination', ['paginator' => $users])
  </section>
</div>

<dialog class="admin-dialog admin-dialog--wide" id="user-history-dialog" aria-labelledby="user-history-title">
  <div class="modal-head">
    <div><h3 id="user-history-title">Historial</h3><p id="user-history-subtitle">Selecciona un usuario.</p></div>
    <button class="modal-close" type="button" data-close-history aria-label="Cerrar">✕</button>
  </div>
  <div class="history-body" id="user-history-body"></div>
  <div class="form-actions" style="justify-content:space-between">
    <a class="button button-outline" id="user-history-full" href="#">Ver ficha completa</a>
    <button class="button button-outline" type="button" data-close-history>Cerrar</button>
  </div>
</dialog>

<dialog class="admin-dialog" id="block-user-dialog" aria-labelledby="block-user-title">
  <div class="modal-head">
    <div><h3 id="block-user-title">Bloquear usuario</h3><p id="block-user-subtitle">El usuario no podrá iniciar sesión.</p></div>
    <button class="modal-close" type="button" data-close-block aria-label="Cerrar">✕</button>
  </div>
  <form id="block-user-form" method="POST" action="#" style="display:grid;gap:12px;padding:0 18px 18px">
    @csrf
    <label class="field" style="display:grid;gap:6px">
      <span style="font-size:12px;font-weight:700">Motivo del bloqueo</span>
      <textarea name="reason" id="block-user-reason" rows="3" maxlength="255" required placeholder="Describe el motivo del bloqueo" style="width:100%;border:1px solid var(--line);background:var(--panel);color:var(--text);border-radius:7px;padding:9px 11px;resize:vertical"></textarea>
    </label>
    <div class="form-actions" style="justify-content:flex-end;gap:8px">
      <button class="button button-outline" type="button" data-close-block>Cancelar</button>
      <button class="button button-primary" type="submit">Bloquear usuario</button>
    </div>
  </form>
</dialog>
@endsection
