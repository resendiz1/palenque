@extends('layouts.auth')

@section('title', 'Recuperar contraseña')

@section('content')
<section class="panel">
  <div class="panel-heading"><div><h3>Recuperar contraseña</h3><p>Te enviaremos un enlace para restablecerla.</p></div></div>
  <form method="POST" action="{{ route('password.email') }}" class="profile-form">
    @csrf
    <div class="form-grid" style="grid-template-columns:1fr">
      <div class="field">
        <label for="email">Correo electrónico</label>
        <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus>
      </div>
    </div>
    <div class="form-actions">
      <a href="{{ route('login') }}" class="button button-quiet">Volver</a>
      <button class="button button-primary" type="submit">Enviar enlace</button>
    </div>
  </form>
</section>
@endsection
