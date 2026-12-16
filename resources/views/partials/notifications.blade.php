@php
    $status = session('status');
    $icon = session('status_icon');
    $tone = session('status_tone');

    if ($status && ! $icon) {
        $icon = match (true) {
            str_contains($status, '2fa-') || str_contains(mb_strtolower($status), 'contraseña') || str_contains(mb_strtolower($status), 'verificación') => 'shield',
            str_contains(mb_strtolower($status), 'depósito') || str_contains(mb_strtolower($status), 'retiro') || str_contains(mb_strtolower($status), 'movimiento') || str_contains(mb_strtolower($status), 'saldo') => 'money',
            str_contains(mb_strtolower($status), 'oferta') || str_contains(mb_strtolower($status), 'apuesta') || str_contains(mb_strtolower($status), 'emparej') || str_contains(mb_strtolower($status), 'participación') => 'bet',
            str_contains(mb_strtolower($status), 'transmisión') || str_contains(mb_strtolower($status), 'resultado') => 'stream',
            str_contains(mb_strtolower($status), 'comentario') => 'comment',
            str_contains(mb_strtolower($status), 'perfil') || str_contains(mb_strtolower($status), 'foto') || str_contains(mb_strtolower($status), 'usuario') => 'user',
            str_contains(mb_strtolower($status), 'configuración') => 'settings',
            default => 'success',
        };
    }

    if ($status && ! $tone) {
        $tone = match (true) {
            str_contains(mb_strtolower($status), 'rechaz') || str_contains(mb_strtolower($status), 'no se pudo') || str_contains(mb_strtolower($status), 'error') => 'danger',
            str_contains(mb_strtolower($status), 'pendiente') || str_contains(mb_strtolower($status), 'revisión') || str_contains(mb_strtolower($status), 'cerrad') => 'warning',
            default => 'success',
        };
    }

    $icon = $icon ?: 'success';
    $tone = $tone ?: 'success';
@endphp
<div class="toast-stack" aria-live="polite" aria-atomic="false">
  @if($status)
    <div class="toast show toast-{{ $tone }}" data-auto-hide data-icon="{{ $icon }}" data-tone="{{ $tone }}" role="status">
      <span class="toast-icon" aria-hidden="true">@include('partials.notification-icon', ['icon' => $icon])</span>
      <span class="toast-message">{{ $status }}</span>
    </div>
  @endif
  <div class="toast toast-success" id="toast" data-icon="success" data-tone="success" role="status" hidden>
    <span class="toast-icon" data-toast-icon aria-hidden="true">@include('partials.notification-icon', ['icon' => 'success'])</span>
    <span class="toast-message" data-toast-message></span>
  </div>
</div>
<template id="notification-icon-templates">
  @foreach(['bet', 'money', 'stream', 'user', 'comment', 'shield', 'settings', 'success', 'warning', 'danger', 'info'] as $templateIcon)
    <template data-icon-template="{{ $templateIcon }}">@include('partials.notification-icon', ['icon' => $templateIcon])</template>
  @endforeach
</template>
