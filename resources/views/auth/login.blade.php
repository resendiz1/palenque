@extends('layouts.auth')

@section('title', 'Iniciar sesión')

@section('content')
<section class="panel">
  <div class="panel-heading"><div><h3>Iniciar sesión</h3><p>Entra para consultar transmisiones y tus participaciones.</p></div></div>
  <form method="POST" action="{{ route('login') }}" class="profile-form">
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
      <a href="{{ route('password.request') }}" class="button button-quiet">¿Olvidaste tu contraseña?</a>
      <button class="button button-primary" type="submit">Entrar</button>
    </div>
  </form>
  <p class="form-note" style="margin-top:14px">¿Aún no tienes cuenta? <a href="{{ route('register') }}" style="color:var(--green);font-weight:800">Regístrate</a></p>
</section>
@endsection
