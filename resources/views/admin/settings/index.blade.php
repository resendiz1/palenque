@extends('layouts.admin')

@section('title', 'Configuración')

@section('content')
<div class="page admin-page">
  <section class="welcome admin-welcome">
    <div>
      <div class="eyebrow"><span class="pulse"></span> DATOS DE COBRO</div>
      <h1>Configuración</h1>
      <p>Administra la cuenta que se muestra a los participantes para los depósitos.</p>
    </div>
    <div class="welcome-actions">
      <a class="button button-quiet" href="{{ route('admin.movements.index') }}">← Ver movimientos</a>
    </div>
  </section>

  <section class="panel">
    <div class="panel-heading">
      <div><h3>Cuenta para depósitos</h3><p>Estos datos aparecen en la ficha de depósito de cada participante.</p></div>
      @if(filled($oxxoClabe) && filled($oxxoHolder) && filled($oxxoBank))
        <span class="status-open">Configurada</span>
      @else
        <span class="status-review">Pendiente</span>
      @endif
    </div>

    <form class="modal-form" method="POST" action="{{ route('admin.settings.update') }}">
      @csrf
      @method('PUT')
      <div class="form-grid">
        <div class="field full">
          <label for="oxxo-clabe">CLABE interbancaria</label>
          <input id="oxxo-clabe" name="oxxo_clabe" type="text" inputmode="numeric" maxlength="18" value="{{ old('oxxo_clabe', $oxxoClabe) }}" placeholder="18 dígitos" required data-rule="clabe">
        </div>
        <div class="field">
          <label for="oxxo-holder">Titular de la cuenta</label>
          <input id="oxxo-holder" name="oxxo_holder" type="text" value="{{ old('oxxo_holder', $oxxoHolder) }}" placeholder="Nombre o razón social" required>
        </div>
        <div class="field">
          <label for="oxxo-bank">Banco</label>
          <input id="oxxo-bank" name="oxxo_bank" type="text" value="{{ old('oxxo_bank', $oxxoBank) }}" placeholder="Nombre del banco" required>
        </div>
      </div>
      <div class="form-actions">
        <button class="button button-primary" type="submit">Guardar datos de depósito</button>
      </div>
      <small class="form-note">Los depósitos no podrán solicitarse hasta que estos datos estén completos. No se genera código de barras oficial sin pasarela de pagos.</small>
    </form>
  </section>
</div>
@endsection
