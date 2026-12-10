@extends('layouts.auth')

@section('title', 'Crear cuenta')

@section('content')
<section class="panel">
  <div class="panel-heading"><div><h3>Crear cuenta</h3><p>Registro para mayores de {{ $minAge }} años.</p></div></div>
  <form method="POST" action="{{ route('register') }}" class="profile-form">
    @csrf
    <div class="form-grid">
      <div class="field">
        <label for="first_name">Nombre</label>
        <input id="first_name" name="first_name" type="text" value="{{ old('first_name') }}" required>
      </div>
      <div class="field">
        <label for="last_name">Apellidos</label>
        <input id="last_name" name="last_name" type="text" value="{{ old('last_name') }}" required>
      </div>
      <div class="field full">
        <label for="email">Correo electrónico</label>
        <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="username">
      </div>
      <div class="field">
        <label for="phone">Teléfono</label>
        <input id="phone" name="phone" type="tel" value="{{ old('phone') }}" placeholder="+52 55 0000 0000">
      </div>
      <div class="field">
        <label for="birthdate">Fecha de nacimiento</label>
        <input id="birthdate" name="birthdate" type="date" max="{{ $maxBirthdate }}" value="{{ old('birthdate') }}" required>
      </div>
      <div class="field">
        <label for="password">Contraseña</label>
        <input id="password" name="password" type="password" required autocomplete="new-password">
      </div>
      <div class="field">
        <label for="password_confirmation">Confirmar contraseña</label>
        <input id="password_confirmation" name="password_confirmation" type="password" required autocomplete="new-password" data-rule="match" data-match="password">
      </div>
    </div>
    <div class="settings-row" style="border-top:0">
      <div><b>Acepto términos y juego responsable</b><small>Confirmo que tengo al menos {{ $minAge }} años.</small></div>
      <label class="switch"><input type="checkbox" name="terms" value="1" required @checked(old('terms'))><span class="switch-track"></span></label>
    </div>
    <div class="form-actions">
      <a href="{{ route('login') }}" class="button button-quiet">Ya tengo cuenta</a>
      <button class="button button-primary" type="submit">Crear cuenta</button>
    </div>
  </form>
</section>
@endsection
