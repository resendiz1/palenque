@extends('layouts.auth')

@section('title', 'Restablecer contraseña')

@section('content')
<section class="panel">
  <div class="panel-heading"><div><h3>Restablecer contraseña</h3><p>Define una nueva contraseña para tu cuenta.</p></div></div>
  <form method="POST" action="{{ route('password.store') }}" class="profile-form" data-success-url="{{ route('login') }}">
    @csrf
    <input type="hidden" name="token" value="{{ $request->route('token') }}">
    <div class="form-grid" style="grid-template-columns:1fr">
      <div class="field">
        <label for="email">Correo electrónico</label>
        <input id="email" name="email" type="email" value="{{ old('email', $request->email) }}" required>
      </div>
      <div class="field">
        <label for="password">Nueva contraseña</label>
        <input id="password" name="password" type="password" required>
      </div>
      <div class="field">
        <label for="password_confirmation">Confirmar contraseña</label>
        <input id="password_confirmation" name="password_confirmation" type="password" required data-rule="match" data-match="password">
      </div>
    </div>
    <div class="form-actions">
      <button class="button button-primary" type="submit">Guardar contraseña</button>
    </div>
  </form>
</section>
@endsection
