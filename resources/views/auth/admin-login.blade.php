@extends('layouts.auth')

@section('title', 'Acceso administrativo')
@section('auth_label', 'Acceso administrativo')

@section('content')
<section class="panel">
  <div class="panel-heading"><div><h3>Consola de administración</h3><p>Ingresa con tus credenciales de administrador.</p></div></div>
  <form method="POST" action="{{ route('admin.login') }}" class="profile-form">
    @csrf
    <div class="form-grid" style="grid-template-columns:1fr">
      <div class="field">
        <label for="email">Correo electrónico</label>
        <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username">
      </div>
      <div class="field">
        <label for="password">Contraseña</label>
        <input id="password" name="password" type="password" required autocomplete="current-password">
      </div>
    </div>
    <div class="settings-row" style="border-top:0">
      <div><b>Recordarme</b><small>Mantener la sesión abierta.</small></div>
      <label class="switch"><input type="checkbox" name="remember" value="1" @checked(old('remember'))><span class="switch-track"></span></label>
    </div>
    <div class="form-actions" style="justify-content:space-between;flex-wrap:wrap;gap:10px">
      <a href="{{ route('login') }}" class="button button-quiet">Acceso de participantes</a>
      <button class="button button-primary" type="submit">Entrar</button>
    </div>
  </form>
</section>
@endsection
