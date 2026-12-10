@extends('layouts.app')

@section('title', 'Mi perfil')
@section('breadcrumb')<a href="{{ route('dashboard') }}">Plataforma</a> <span>/</span> <b>Mi perfil</b>@endsection

@php
    $twoFactor = $user->hasTwoFactorEnabled();
@endphp

@section('content')
<div class="page" id="perfil">
  <section class="welcome">
    <div><div class="eyebrow">MI CUENTA</div><h1>Mi perfil</h1><p>Consulta y edita tus datos personales, seguridad y preferencias.</p></div>
    <a class="button button-quiet" href="{{ route('help') }}">＋ Ver instrucciones</a>
  </section>

  <section class="profile-head">
    @if($user->avatar_path)
      <img class="avatar-xl" src="{{ asset('storage/'.$user->avatar_path) }}" alt="{{ $user->displayName() }}" style="object-fit:cover">
    @else
      <div class="avatar-xl">{{ $user->initials() }}</div>
    @endif
    <div class="profile-head-info">
      <h2>{{ $user->displayName() }}</h2>
      <p>{{ $user->email }}</p>
      <span class="tag tag-green">{{ $user->email_verified_at ? 'Cuenta verificada' : 'Cuenta pendiente de verificación' }}</span>
    </div>
  </section>

  <div class="content-grid">
    <section class="primary-column">
      <section class="panel">
        <div class="panel-heading"><div><h3>Datos personales</h3><p>Actualiza la información de tu cuenta.</p></div></div>
        <form method="POST" action="{{ route('profile.update') }}">
          @csrf
          @method('PUT')
          <div class="form-grid">
            <div class="field"><label for="first_name">Nombre</label><input id="first_name" name="first_name" type="text" value="{{ old('first_name', $user->first_name) }}" required></div>
            <div class="field"><label for="last_name">Apellidos</label><input id="last_name" name="last_name" type="text" value="{{ old('last_name', $user->last_name) }}" required></div>
            <div class="field"><label for="email">Correo electrónico</label><input id="email" name="email" type="email" value="{{ old('email', $user->email) }}" required></div>
            <div class="field"><label for="phone">Teléfono</label><input id="phone" name="phone" type="tel" value="{{ old('phone', $user->phone) }}" placeholder="+52 55 0000 0000"></div>
            <div class="field"><label for="birthdate">Fecha de nacimiento</label><input id="birthdate" name="birthdate" type="date" value="{{ old('birthdate', $user->birthdate?->format('Y-m-d')) }}"></div>
            <div class="field">
              <label for="gender">Género</label>
              <select id="gender" name="gender">
                @foreach(['Prefiero no decirlo', 'Masculino', 'Femenino', 'Otro'] as $option)
                  <option value="{{ $option }}" @selected(old('gender', $user->gender) === $option)>{{ $option }}</option>
                @endforeach
              </select>
            </div>
            <div class="field full"><label for="address">Dirección</label><input id="address" name="address" type="text" value="{{ old('address', $user->address) }}"></div>
            <div class="field full"><label for="bio">Biografía</label><textarea id="bio" name="bio" rows="3">{{ old('bio', $user->bio) }}</textarea></div>
          </div>
          <div class="form-actions"><a class="button button-outline" href="{{ route('profile.edit') }}">Cancelar</a><button class="button button-primary" type="submit">Guardar cambios</button></div>
        </form>
      </section>

      <section class="panel">
        <div class="panel-heading"><div><h3>Seguridad</h3><p>Protege el acceso a tu cuenta.</p></div></div>
        <form method="POST" action="{{ route('profile.password') }}">
          @csrf
          @method('PUT')
          <div class="form-grid">
            <div class="field full"><label for="current_password">Contraseña actual</label><input id="current_password" name="current_password" type="password" placeholder="••••••••" required autocomplete="current-password"></div>
            <div class="field"><label for="password">Nueva contraseña</label><input id="password" name="password" type="password" placeholder="••••••••" required autocomplete="new-password"></div>
            <div class="field"><label for="password_confirmation">Confirmar contraseña</label><input id="password_confirmation" name="password_confirmation" type="password" placeholder="••••••••" required autocomplete="new-password" data-rule="match" data-match="password"></div>
          </div>
          <div class="settings-row">
            <div><b>Verificación en dos pasos</b><small>{{ $twoFactor ? 'Activa: se solicita un código al iniciar sesión.' : 'Agrega una capa extra de seguridad (TOTP).' }}</small></div>
            <a class="button button-outline" href="{{ route('two-factor.setup') }}">{{ $twoFactor ? 'Administrar' : 'Activar' }}</a>
          </div>
          <div class="form-actions"><button class="button button-primary" type="submit">Actualizar contraseña</button></div>
        </form>
      </section>

      <section class="panel">
        <div class="panel-heading"><div><h3>Preferencias de notificación</h3><p>Elige qué avisos deseas recibir.</p></div></div>
        <form method="POST" action="{{ route('profile.notifications') }}">
          @csrf
          @method('PUT')
          <div class="settings-row"><div><b>Correo electrónico</b><small>Resultados y novedades de la plataforma.</small></div><label class="switch"><input type="checkbox" name="notify_email" value="1" @checked($user->notify_email)><span class="switch-track"></span></label></div>
          <div class="settings-row"><div><b>SMS</b><small>Avisos de emparejamientos y retiros.</small></div><label class="switch"><input type="checkbox" name="notify_sms" value="1" @checked($user->notify_sms)><span class="switch-track"></span></label></div>
          <div class="settings-row"><div><b>Notificaciones push</b><small>Alertas en el navegador.</small></div><label class="switch"><input type="checkbox" name="notify_push" value="1" @checked($user->notify_push)><span class="switch-track"></span></label></div>
          <div class="settings-row"><div><b>Promociones</b><small>Ofertas y contenido informativo.</small></div><label class="switch"><input type="checkbox" name="notify_promos" value="1" @checked($user->notify_promos)><span class="switch-track"></span></label></div>
          <div class="form-actions"><button class="button button-primary" type="submit">Guardar preferencias</button></div>
        </form>
      </section>
    </section>

    <aside class="right-column">
      <section class="panel profile-photo">
        <div class="panel-heading"><h3>Foto de perfil</h3></div>
        @if($user->avatar_path)
          <img class="avatar-xl" src="{{ asset('storage/'.$user->avatar_path) }}" alt="{{ $user->displayName() }}" style="object-fit:cover">
        @else
          <div class="avatar-xl">{{ $user->initials() }}</div>
        @endif
        <form method="POST" action="{{ route('profile.avatar') }}" enctype="multipart/form-data" style="display:grid;gap:9px;justify-items:center">
          @csrf
          <input name="avatar" type="file" accept="image/png,image/jpeg" required data-rule="file" data-accept="image/png,image/jpeg" data-max-size="2048" style="font-size:12px">
          <button class="button button-outline" type="submit">Subir foto</button>
        </form>
        <small class="form-note">Formatos permitidos: JPG o PNG (máx. 2 MB).</small>
      </section>

      <section class="panel">
        <div class="panel-heading"><h3>Estado de la cuenta</h3></div>
        <div class="review-item"><span class="review-icon blue">✓</span><div><b>Correo electrónico</b><small>{{ $user->email }}</small></div><span class="tag tag-green">{{ $user->email_verified_at ? 'Verificado' : 'Pendiente' }}</span></div>
        <div class="review-item"><span class="review-icon amber">◷</span><div><b>Teléfono</b><small>{{ $user->phone ?: 'Sin registrar' }}</small></div><span class="tag">{{ $user->phone_verified_at ? 'Verificado' : 'Pendiente' }}</span></div>
        <div class="review-item"><span class="review-icon violet">!</span><div><b>Verificación en dos pasos</b><small>{{ $twoFactor ? 'Protección activa' : 'Sin activar' }}</small></div><span class="tag {{ $twoFactor ? 'tag-green' : '' }}">{{ $twoFactor ? 'Activa' : 'Revisar' }}</span></div>
      </section>

      <section class="panel">
        <div class="panel-heading"><h3>Accesos rápidos</h3></div>
        <div class="profile-links">
          <a href="{{ route('account.index') }}">Estado de cuenta <span>→</span></a>
          <a href="{{ route('history.index') }}">Historial de movimientos <span>→</span></a>
          <a href="{{ route('two-factor.setup') }}">Verificación en dos pasos <span>→</span></a>
          <a href="{{ route('help') }}">Ayuda y soporte <span>→</span></a>
        </div>
      </section>
    </aside>
  </div>
</div>
@endsection
