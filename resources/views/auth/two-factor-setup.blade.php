@extends('layouts.app')

@section('title', 'Verificación en dos pasos')
@section('breadcrumb')<a href="{{ route('profile.edit') }}">Mi perfil</a> <span>/</span> <b>2FA</b>@endsection

@section('content')
<div class="page" id="two-factor">
  <section class="welcome">
    <div><div class="eyebrow">MI CUENTA</div><h1>Verificación en dos pasos</h1><p>Protege tu cuenta con una aplicación autenticadora.</p></div>
    <a class="button button-quiet" href="{{ route('profile.edit') }}">← Volver al perfil</a>
  </section>

  <div class="content-grid">
    <section class="primary-column">
      @if($enabled)
        <section class="panel">
          <div class="panel-heading"><div><h3>2FA activado</h3><p>Tu cuenta solicita un código al iniciar sesión.</p></div><span class="status-open">Activo</span></div>
          <p style="margin-bottom:14px">Guarda estos códigos de recuperación en un lugar seguro. Cada uno puede usarse una sola vez.</p>
          <div class="chips" style="flex-wrap:wrap;gap:8px">
            @foreach($recoveryCodes as $code)
              <span style="font-family:var(--font-mono)">{{ $code }}</span>
            @endforeach
          </div>
          <div class="form-actions" style="justify-content:flex-start;gap:10px;flex-wrap:wrap">
            <form method="POST" action="{{ route('two-factor.recovery') }}">
              @csrf
              <button class="button button-outline" type="submit">Regenerar códigos</button>
            </form>
            <form method="POST" action="{{ route('two-factor.disable') }}" data-confirm="¿Desactivar la verificación en dos pasos?">
              @csrf
              @method('DELETE')
              <div class="field" style="min-width:220px">
                <label for="password-disable">Confirma tu contraseña para desactivar</label>
                <input id="password-disable" name="password" type="password" required>
              </div>
              <button class="button button-outline" type="submit" style="color:var(--red);border-color:var(--red)">Desactivar 2FA</button>
            </form>
          </div>
        </section>
      @else
        <section class="panel">
          <div class="panel-heading"><div><h3>Escanear código QR</h3><p>Usa Google Authenticator, Authy o similar.</p></div><span class="status-review">Inactivo</span></div>
          <div style="display:flex;gap:20px;flex-wrap:wrap;align-items:flex-start">
            <div style="background:#fff;padding:12px;border:1px solid var(--line);border-radius:10px">{!! $qrSvg !!}</div>
            <div style="flex:1;min-width:220px">
              <p style="margin-bottom:8px">Si no puedes escanear, ingresa esta clave manualmente:</p>
              <div class="offer-summary"><span>Clave secreta</span><b data-copy-secret style="font-family:var(--font-mono);word-break:break-all">{{ $secret }}</b></div>
              <form method="POST" action="{{ route('two-factor.confirm') }}" class="profile-form" style="margin-top:14px">
                @csrf
                <div class="form-grid" style="grid-template-columns:1fr">
                  <div class="field">
                    <label for="code">Código generado por la app</label>
                    <input id="code" name="code" type="text" inputmode="numeric" placeholder="000000" required>
                  </div>
                </div>
                <div class="form-actions">
                  <button class="button button-primary" type="submit">Confirmar y activar</button>
                </div>
              </form>
            </div>
          </div>
        </section>
      @endif
    </section>

    <aside class="right-column">
      <section class="panel">
        <div class="panel-heading"><h3>Cómo funciona</h3></div>
        <ul class="rules">
          <li>Instala una app autenticadora en tu teléfono.</li>
          <li>Escanea el código QR o ingresa la clave secreta.</li>
          <li>Confirma con el código de 6 dígitos para activar 2FA.</li>
          <li>Guarda tus códigos de recuperación.</li>
        </ul>
      </section>
    </aside>
  </div>
</div>
@endsection
