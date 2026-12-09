@extends('layouts.admin')

@section('title', 'Usuario '.$user->displayName())
@section('breadcrumb')Administración <span>/</span> <a href="{{ route('admin.users.index') }}">Usuarios</a> <span>/</span> <b>{{ $user->displayName() }}</b>@endsection

@php
    $verificationBadge = fn ($verified) => $verified ? 'status-open' : 'status-review';
    $statusClass = fn ($status) => match ($status) {
        \App\Enums\MovementStatus::Aprobado, \App\Enums\MovementStatus::Acreditado => 'status-open',
        \App\Enums\MovementStatus::Rechazado => 'status-rejected',
        \App\Enums\MovementStatus::Retenido, \App\Enums\MovementStatus::Pendiente => 'status-review',
        default => 'status-done',
    };
    $betStatusClass = fn ($status) => match ($status) {
        \App\Enums\BetStatus::Ganada => 'status-open',
        \App\Enums\BetStatus::Perdida => 'status-rejected',
        \App\Enums\BetStatus::Pendiente, \App\Enums\BetStatus::Emparejada => 'status-review',
        default => 'status-done',
    };
@endphp

@section('content')
<div class="page admin-page">
  <section class="welcome admin-welcome">
    <div>
      <div class="eyebrow"><span class="pulse"></span> FICHA DE USUARIO</div>
      <h1>{{ $user->displayName() }}</h1>
      <p>{{ $user->email }} · Registro {{ $user->created_at->format('d M Y, H:i') }}</p>
    </div>
    <div class="welcome-actions">
      <a class="button button-quiet" href="{{ route('admin.users.index') }}">← Volver a usuarios</a>
    </div>
  </section>

  <section class="metrics admin-metrics" aria-label="Resumen del usuario">
    <article class="metric"><div class="metric-top"><span>Saldo disponible</span><span class="metric-icon green">◈</span></div><strong>${{ number_format((float) ($wallet?->available_balance ?? 0), 2) }}</strong><small>Disponible</small></article>
    <article class="metric"><div class="metric-top"><span>Saldo retenido</span><span class="metric-icon amber">◷</span></div><strong>${{ number_format((float) ($wallet?->held_balance ?? 0), 2) }}</strong><small>En apuestas activas</small></article>
    <article class="metric"><div class="metric-top"><span>Apuestas</span><span class="metric-icon blue">⇄</span></div><strong>{{ str_pad((string) $bets->total(), 2, '0', STR_PAD_LEFT) }}</strong><small>Histórico total</small></article>
    <article class="metric"><div class="metric-top"><span>Movimientos</span><span class="metric-icon violet">▤</span></div><strong>{{ str_pad((string) $movements->total(), 2, '0', STR_PAD_LEFT) }}</strong><small>Histórico total</small></article>
  </section>

  <div class="admin-grid">
    <section class="panel">
      <div class="panel-heading"><div><h3>Datos del perfil</h3><p>Información registrada por el usuario.</p></div></div>
      <dl class="detail-list">
        <dt>Nombre</dt><dd>{{ $user->name }}</dd>
        <dt>Correo</dt><dd>{{ $user->email }}</dd>
        <dt>Teléfono</dt><dd>{{ $user->phone ?: 'No registrado' }}</dd>
        <dt>Fecha de nacimiento</dt><dd>{{ $user->birthdate?->format('d M Y') ?? 'No registrada' }}</dd>
        <dt>Género</dt><dd>{{ $user->gender ?: 'No registrado' }}</dd>
        <dt>Dirección</dt><dd>{{ $user->address ?: 'No registrada' }}</dd>
        <dt>Biografía</dt><dd>{{ $user->bio ?: 'Sin biografía' }}</dd>
      </dl>
    </section>

    <aside class="admin-side">
      <section class="panel">
        <div class="panel-heading"><div><h3>Verificación</h3><p>Confirma los datos del usuario.</p></div></div>
        <div style="display:grid;gap:10px">
          <div style="display:flex;align-items:center;justify-content:space-between;gap:10px">
            <div><b style="font-size:12px">Correo electrónico</b><br><small class="tiny-muted">{{ $user->email_verified_at?->format('d M Y, H:i') ?? 'Pendiente' }}</small></div>
            @if($user->email_verified_at)
              <span class="{{ $verificationBadge(true) }}">Verificado</span>
            @else
              <form method="POST" action="{{ route('admin.users.verify', [$user, 'email']) }}">@csrf<button class="row-action approve" type="submit">Verificar</button></form>
            @endif
          </div>
          <div style="display:flex;align-items:center;justify-content:space-between;gap:10px">
            <div><b style="font-size:12px">Teléfono</b><br><small class="tiny-muted">{{ $user->phone_verified_at?->format('d M Y, H:i') ?? 'Pendiente' }}</small></div>
            @if($user->phone_verified_at)
              <span class="{{ $verificationBadge(true) }}">Verificado</span>
            @else
              <form method="POST" action="{{ route('admin.users.verify', [$user, 'phone']) }}">@csrf<button class="row-action approve" type="submit">Verificar</button></form>
            @endif
          </div>
          <div style="display:flex;align-items:center;justify-content:space-between;gap:10px">
            <div><b style="font-size:12px">Identidad</b><br><small class="tiny-muted">{{ $user->identity_verified_at?->format('d M Y, H:i') ?? 'Pendiente' }}</small></div>
            @if($user->identity_verified_at)
              <span class="{{ $verificationBadge(true) }}">Verificada</span>
            @else
              <form method="POST" action="{{ route('admin.users.verify', [$user, 'identity']) }}">@csrf<button class="row-action approve" type="submit">Verificar</button></form>
            @endif
          </div>
        </div>
      </section>

        <section class="panel">
          <div class="panel-heading"><div><h3>Ajustar saldo</h3><p>Registra un ajuste con concepto y trazabilidad.</p></div></div>
          <form method="POST" action="{{ route('admin.users.adjust', $user) }}" style="display:grid;gap:10px">
            @csrf
            <label class="field"><span style="font-size:12px;font-weight:700">Monto</span>
              <input name="amount" type="number" step="0.01" placeholder="Ej. 500 o -250" required style="width:100%;border:1px solid var(--line);background:var(--panel);color:var(--text);border-radius:7px;padding:9px 11px">
            </label>
            <label class="field"><span style="font-size:12px;font-weight:700">Concepto</span>
              <input name="concept" type="text" maxlength="120" placeholder="Motivo del ajuste" required style="width:100%;border:1px solid var(--line);background:var(--panel);color:var(--text);border-radius:7px;padding:9px 11px">
            </label>
            <button class="button button-primary" type="submit">Registrar ajuste</button>
            <small class="form-note">Los montos negativos descuentan saldo disponible; los positivos lo acreditan.</small>
          </form>
        </section>
    </aside>
  </div>

  <section class="panel">
    <div class="panel-heading"><div><h3>Movimientos recientes</h3><p>Operaciones de dinero del usuario.</p></div></div>
    <div class="table-wrap">
      <table class="admin-table">
        <thead><tr><th>TIPO</th><th>MONTO</th><th>MÉTODO</th><th>ESTADO</th><th>REFERENCIA</th><th>FECHA</th></tr></thead>
        <tbody>
          @forelse($movements as $movement)
            <tr>
              <td><b>{{ $movement->type->label() }}</b></td>
              <td class="{{ $movement->type->isCredit() ? 'good' : 'negative' }}">{{ $movement->type->isCredit() ? '+' : '−' }}${{ number_format((float) $movement->amount, 2) }}</td>
              <td>{{ $movement->method ?: '—' }}</td>
              <td><span class="{{ $statusClass($movement->status) }}">{{ $movement->status->label() }}</span></td>
              <td>{{ $movement->reference ?: '—' }}</td>
              <td>{{ $movement->created_at->format('d M Y, H:i') }}</td>
            </tr>
          @empty
            <tr><td colspan="6"><p class="form-note">Sin movimientos registrados.</p></td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    @include('partials.pagination', ['paginator' => $movements])
  </section>

  <section class="panel">
    <div class="panel-heading"><div><h3>Apuestas</h3><p>Ofertas y participaciones del usuario.</p></div></div>
    <div class="table-wrap">
      <table class="admin-table">
        <thead><tr><th>TRANSMISIÓN</th><th>LADO</th><th>MONTO</th><th>ESTADO</th><th>FECHA</th></tr></thead>
        <tbody>
          @forelse($bets as $bet)
            <tr>
              <td><b>{{ $bet->stream?->code ?? 'N/D' }}</b><small>{{ $bet->stream?->title }}</small></td>
              <td>{{ $bet->side->label() }}</td>
              <td>${{ number_format((float) $bet->amount, 2) }}</td>
              <td><span class="{{ $betStatusClass($bet->status) }}">{{ $bet->status->label() }}</span></td>
              <td>{{ $bet->created_at->format('d M Y, H:i') }}</td>
            </tr>
          @empty
            <tr><td colspan="5"><p class="form-note">Sin apuestas registradas.</p></td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    @include('partials.pagination', ['paginator' => $bets])
  </section>
</div>
@endsection
