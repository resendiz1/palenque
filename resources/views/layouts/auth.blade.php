<!doctype html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>@yield('title', 'Acceso') | {{ config('derbys.title') }}</title>
@vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
<div class="shell">
  <header class="topnav">
    <a class="brand" href="{{ route('login') }}"><span>PALENQUE</span></a>
    <div class="top-actions" style="margin-left:auto"><span class="tiny-muted">@yield('auth_label', 'Acceso de participantes')</span></div>
  </header>
  <main class="main" style="display:flex;justify-content:center;padding:40px 16px 60px">
    <div style="width:min(480px,100%)">
      @include('partials.flash')
      @include('partials.notifications')
      @yield('content')
    </div>
  </main>
</div>
</body>
</html>
