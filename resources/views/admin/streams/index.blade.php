@extends('layouts.admin')

@section('title', 'Transmisiones')


@section('content')
<div class="page admin-page">
  <section class="welcome admin-welcome">
    <div>
      <div class="eyebrow"><span class="pulse"></span> TRANSMISIONES</div>
      <h1>Transmisiones</h1>
      <p>Registra corridas, configura el embed de Facebook, YouTube o Twitch y publica la sala en vivo.</p>
    </div>
    <div class="welcome-actions">
      <button class="button button-primary" type="button" id="open-stream-form">＋ Nueva transmisión</button>
      <a class="button button-quiet" href="{{ route('admin.dashboard') }}">← Volver al resumen</a>
    </div>
  </section>

  @include('admin.streams.partials.panel')
<dialog class="admin-dialog stream-dialog" id="stream-dialog" aria-labelledby="stream-form-title" @if($errors->hasAny(['code', 'title', 'left_color', 'right_color', 'start_at', 'embed'])) data-open-on-load="true" @endif>
  <div class="modal-head">
    <div><h3 id="stream-form-title">Nueva transmisión</h3><p>Registra una corrida y su embed de Facebook, YouTube o Twitch.</p></div>
    <button class="modal-close" type="button" data-close aria-label="Cerrar">✕</button>
  </div>

  <form id="stream-form" method="POST" action="{{ route('admin.streams.store') }}" novalidate
        data-preview-url="{{ route('admin.streams.preview') }}"
        data-store-url="{{ route('admin.streams.store') }}"
        data-update-template="{{ route('admin.streams.update', ['stream' => '__ID__']) }}">
    @csrf
    <input type="hidden" name="_method" value="POST">

    <div class="embed-stage stream-dialog-preview">
      <iframe id="modal-embed-frame" title="Vista previa del embed" hidden loading="lazy" allowfullscreen="true" allow="autoplay; clipboard-write; encrypted-media; picture-in-picture; web-share" referrerpolicy="strict-origin-when-cross-origin"></iframe>
      <div class="embed-empty" id="modal-embed-empty">
        <span class="embed-mark">▶</span>
        <b>Sin embed configurado</b>
        <p>Pega una URL o un código iframe de Facebook, YouTube o Twitch para previsualizarlo aquí.</p>
      </div>
      <div class="embed-error" id="modal-embed-error" hidden>
        <b>No se pudo cargar el embed</b>
        <p id="modal-embed-error-text">Revisa la URL o el código iframe.</p>
      </div>
    </div>

    <div class="form-grid">
      <div class="field">
        <label for="stream-code">Código</label>
        <div class="field-row">
          <input id="stream-code" name="code" type="text" value="{{ old('code') }}" placeholder="20261209-A7B" maxlength="12" required readonly>
          <button class="row-action" type="button" id="regenerate-stream-code">Regenerar</button>
        </div>
      </div>
      <div class="field"><label for="stream-title">Título</label><input id="stream-title" name="title" type="text" value="{{ old('title') }}" placeholder="Jugada 04" required></div>
      <div class="field">
        <span class="field-label">Lado izquierdo</span>
        <div class="color-choice" data-color-group="left">
          <label class="color-option color-rojo">
            <input type="radio" name="left_color" value="rojo" @checked(old('left_color', 'rojo') === 'rojo')>
            <span class="color-dot"></span>
            <span>Rojo</span>
          </label>
          <label class="color-option color-verde">
            <input type="radio" name="left_color" value="verde" @checked(old('left_color', 'rojo') === 'verde')>
            <span class="color-dot"></span>
            <span>Verde</span>
          </label>
        </div>
      </div>
      <div class="field">
        <span class="field-label">Lado derecho</span>
        <div class="color-choice" data-color-group="right">
          <label class="color-option color-rojo">
            <input type="radio" name="right_color" value="rojo" @checked(old('right_color', 'verde') === 'rojo')>
            <span class="color-dot"></span>
            <span>Rojo</span>
          </label>
          <label class="color-option color-verde">
            <input type="radio" name="right_color" value="verde" @checked(old('right_color', 'verde') === 'verde')>
            <span class="color-dot"></span>
            <span>Verde</span>
          </label>
        </div>
      </div>
      <div class="field"><label for="stream-start">Inicio</label><input id="stream-start" name="start_at" type="datetime-local" value="{{ old('start_at') }}"></div>
      <div class="field full"><label for="stream-embed">URL o código iframe de la transmisión</label><textarea id="stream-embed" name="embed" rows="2" placeholder="https://www.facebook.com/... | https://www.youtube.com/watch?v=... | https://www.twitch.tv/canal">{{ old('embed') }}</textarea><small class="form-error" id="embed-error-text" hidden></small><small class="form-note">Facebook, YouTube y Twitch permiten embed. TikTok e Instagram Live no ofrecen un reproductor oficial.</small></div>
    </div>

    <div class="form-actions">
      <button class="button button-outline" type="button" id="preview-embed">◉ Vista previa</button>
      <button class="button button-quiet" type="reset">Limpiar</button>
      <button class="button button-quiet" type="button" id="cancel-stream-edit" hidden>Cancelar edición</button>
      <button class="button button-quiet" type="button" data-close>Cerrar</button>
      <button class="button button-primary" type="submit" id="save-stream">Guardar transmisión</button>
    </div>
    <small class="form-note">La vista previa carga el embed real de la plataforma. Si el video restringe su reproducción, se mostrará un aviso.</small>
  </form>
</dialog>
@endsection
