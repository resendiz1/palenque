@php
    $admin = auth('admin')->user();
    $user = auth()->user();
    $isAdmin = $admin !== null;
    $liveCount = \App\Models\Stream::query()->whereIn('status', ['apuestas_abiertas', 'confirmando_ganador'])->count();
@endphp
<header class="topnav">
  <button class="nav-toggle" type="button" aria-label="Abrir menú" aria-expanded="false" aria-controls="primary-nav">☰</button>
  <a class="brand" href="{{ $isAdmin ? route('streams.index') : route('dashboard') }}"><span>PALENQUE</span></a>
  <nav class="nav-scroll" id="primary-nav">
    <a class="nav-link {{ request()->routeIs('streams.*') ? 'active' : '' }}" href="{{ route('streams.index') }}"><i>◉</i> Inicio <b class="nav-count">{{ $liveCount }}</b></a>
    @unless($isAdmin)
      <details class="nav-dropdown">
        <summary class="nav-link nav-dropdown-trigger {{ request()->routeIs('dashboard', 'bets.*', 'history.*') ? 'active' : '' }}"><i>⇄</i> Mi actividad <b class="nav-caret" aria-hidden="true">⌄</b></summary>
        <div class="nav-dropdown-menu">
          <a class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}" href="{{ route('dashboard') }}"><i>▦</i> Resumen de actividad</a>
          <a class="nav-link {{ request()->routeIs('bets.*') ? 'active' : '' }}" href="{{ route('bets.index') }}"><i>⇄</i> Mis participaciones</a>
          <a class="nav-link {{ request()->routeIs('history.*') ? 'active' : '' }}" href="{{ route('history.index') }}"><i>▤</i> Historial</a>
        </div>
      </details>
      <span class="nav-divider"></span>
      <a class="nav-link {{ request()->routeIs('account.*') ? 'active' : '' }}" href="{{ route('account.index') }}"><i>◈</i> Estado de cuenta</a>
      <a class="nav-link {{ request()->routeIs('help') ? 'active' : '' }}" href="{{ route('help') }}"><i>?</i> Ayuda y soporte</a>
    @endunless
  </nav>
  <div class="top-actions">
    <div class="breadcrumb">@yield('breadcrumb', 'Plataforma')</div>
    @if($isAdmin)
      <a class="icon-btn" href="{{ route('admin.dashboard') }}" title="Consola de administración" aria-label="Consola de administración">⚙</a>
      <div class="profile-link" aria-label="Administrador">
        <span class="top-avatar">{{ $admin->initials() }}</span>
        <span class="top-name">{{ $admin->displayName() }}</span>
      </div>
      <form method="POST" action="{{ route('admin.logout') }}">
        @csrf
        <button class="icon-btn" type="submit" title="Cerrar sesión" aria-label="Cerrar sesión">⏻</button>
      </form>
    @else
      <button class="icon-btn" aria-label="Notificaciones" type="button">♧<em></em></button>
      <a class="profile-link" href="{{ route('profile.edit') }}" aria-label="Ir a Mi perfil">
        @if($user && $user->avatar_path)
          <img class="top-avatar" src="{{ asset('storage/'.$user->avatar_path) }}" alt="{{ $user->displayName() }}" style="object-fit:cover">
        @else
          <span class="top-avatar">{{ $user?->initials() }}</span>
        @endif
        <span class="top-name">{{ $user?->displayName() }}</span>
      </a>
      <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button class="icon-btn" type="submit" title="Cerrar sesión" aria-label="Cerrar sesión">⏻</button>
      </form>
    @endif
  </div>
</header>
