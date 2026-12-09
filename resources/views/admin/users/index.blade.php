@extends('layouts.admin')

@section('title', 'Usuarios')
@section('breadcrumb')Administración <span>/</span> <b>Usuarios</b>@endsection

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
        <thead><tr><th>USUARIO</th><th>CONTACTO</th><th>VERIFICACIÓN</th><th>SALDO</th><th>ACTIVIDAD</th><th>ACCIONES</th></tr></thead>
        <tbody>
          @forelse($users as $user)
            <tr>
              <td>
                <a href="{{ route('admin.users.show', $user) }}"><b>{{ $user->displayName() }}</b></a>
                <small>Registro {{ $user->created_at->format('d M Y') }}</small>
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
                <small>Retenido ${{ number_format((float) ($user->wallet?->held_balance ?? 0), 2) }}</small>
              </td>
              <td>
                <b style="font-size:12px">{{ $user->bets_count }} apuestas</b>
                <small>{{ $user->movements_count }} movimientos</small>
              </td>
              <td><a class="row-action" href="{{ route('admin.users.show', $user) }}">Ver ficha</a></td>
            </tr>
          @empty
            <tr><td colspan="6"><p class="form-note">Sin usuarios para este filtro.</p></td></tr>
          @endforelse
        </tbody>
      </table>
    </div>

    @include('partials.pagination', ['paginator' => $users])
  </section>
</div>
@endsection
