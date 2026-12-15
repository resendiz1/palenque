<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="csrf-token" content="{{ csrf_token() }}">
<title>@yield('title', 'Administración') | PALENQUE Admin</title>
@vite(['resources/css/app.css', 'resources/js/app.js', 'resources/js/admin.js'])
@stack('head')
</head>
<body>
@php
    $admin = auth('admin')->user();
    $pendingCount = \App\Models\Movement::query()->where('status', \App\Enums\MovementStatus::Pendiente)->count();
    $streamCount = \App\Models\Stream::query()->whereIn('status', [\App\Enums\StreamStatus::ApuestasAbiertas, \App\Enums\StreamStatus::ConfirmandoGanador, \App\Enums\StreamStatus::Programada])->count();
    $userCount = \App\Models\User::query()->count();
@endphp
<div class="shell">
<header class="topnav">
  <button class="nav-toggle" type="button" aria-label="Abrir menú" aria-expanded="false" aria-controls="primary-nav">☰</button>
  <a class="brand" href="{{ route('admin.dashboard') }}"><span>PALENQUE<small>ADMIN CONSOLE</small></span></a>
  <nav class="nav-scroll" id="primary-nav">
    <a class="nav-link {{ request()->routeIs('admin.dashboard') ? 'active' : '' }}" href="{{ route('admin.dashboard') }}"><i>▦</i> Resumen</a>
    <a class="nav-link {{ request()->routeIs('admin.movements.*') ? 'active' : '' }}" href="{{ route('admin.movements.index') }}"><i>⇄</i> Depósitos y retiros <b class="nav-count">{{ $pendingCount }}</b></a>
    <a class="nav-link {{ request()->routeIs('admin.streams.*', 'admin.results.*') ? 'active' : '' }}" href="{{ route('admin.streams.index') }}"><i>◉</i> Transmisiones <b class="nav-count">{{ $streamCount }}</b></a>
    <a class="nav-link {{ request()->routeIs('admin.users.*') ? 'active' : '' }}" href="{{ route('admin.users.index') }}"><i>♟</i> Usuarios <b class="nav-count">{{ $userCount }}</b></a>
    <a class="nav-link {{ request()->routeIs('admin.settings.*') ? 'active' : '' }}" href="{{ route('admin.settings.edit') }}"><i>⚙</i> Configuración</a>
    <span class="nav-divider"></span>
    <a class="nav-link" href="{{ route('streams.index') }}"><i>↗</i> Ver plataforma</a>
  </nav>
  <div class="top-actions">
    <span class="profile-link" aria-label="Administrador">
      <span class="top-avatar">{{ $admin?->initials() }}</span>
      <span class="top-name">{{ $admin?->displayName() }}</span>
    </span>
    <form method="POST" action="{{ route('admin.logout') }}">
      @csrf
      <button class="icon-btn" type="submit" title="Cerrar sesión" aria-label="Cerrar sesión">⏻</button>
    </form>
  </div>
</header>

<main class="main">
@include('partials.flash')
@yield('content')
</main>
</div>
@include('partials.toast')
@stack('scripts')
</body>
</html>
