@extends('layouts.auth')

@section('title', 'Verificación en dos pasos')

@section('content')
<section class="panel">
  <div class="panel-heading"><div><h3>Verificación en dos pasos</h3><p>Ingresa el código de tu aplicación autenticadora.</p></div></div>
  <form method="POST" action="{{ route('two-factor.login') }}" class="profile-form">
    @csrf
    <div class="form-grid" style="grid-template-columns:1fr">
      <div class="field">
        <label for="code">Código de verificación</label>
        <input id="code" name="code" type="text" inputmode="numeric" autocomplete="one-time-code" placeholder="000000" required autofocus>
      </div>
    </div>
    <div class="form-actions">
      <button class="button button-primary" type="submit">Verificar</button>
    </div>
    <small class="form-note">También puedes usar uno de tus códigos de recuperación.</small>
  </form>
</section>
@endsection
