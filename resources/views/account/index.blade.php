@extends('layouts.app')

@section('title', 'Estado de cuenta')
@section('breadcrumb')<a href="{{ route('dashboard') }}">Plataforma</a> <span>/</span> <b>Estado de cuenta</b>@endsection

@php
    $statusClass = fn ($status) => match ($status) {
        \App\Enums\MovementStatus::Aprobado, \App\Enums\MovementStatus::Acreditado => 'status-open',
        \App\Enums\MovementStatus::Rechazado => 'status-rejected',
        \App\Enums\MovementStatus::Retenido => 'status-review',
        default => 'status-soon',
    };
    $isCredit = fn ($movement) => $movement->type->isCredit() || ($movement->type === \App\Enums\MovementType::Ajuste && $movement->status === \App\Enums\MovementStatus::Acreditado);
@endphp

@section('content')
<div class="page" id="cuenta">
  <section class="welcome">
    <div><div class="eyebrow">MI CUENTA</div><h1>Estado de cuenta</h1><p>Saldo disponible, retenido y movimientos de tu cuenta.</p></div>
    <div class="welcome-actions">
      <button class="button button-primary" type="button" data-open="modal-ingresar">＋ Ingresar dinero</button>
      <button class="button button-outline" type="button" data-open="modal-retirar">− Retirar dinero</button>
      <a class="button button-quiet" href="{{ route('history.index') }}">▤ Ver historial</a>
    </div>
  </section>

  <section class="metrics">
    <article class="metric"><div class="metric-top"><span>Saldo disponible</span><span class="metric-icon green">◈</span></div><strong>${{ number_format((float) $wallet->available_balance, 2) }}</strong><small class="good">Disponible para utilizar</small></article>
    <article class="metric"><div class="metric-top"><span>Saldo retenido</span><span class="metric-icon amber">◷</span></div><strong>${{ number_format((float) $wallet->held_balance, 2) }}</strong><small>En ofertas y apuestas activas</small></article>
    <article class="metric"><div class="metric-top"><span>Saldo total</span><span class="metric-icon blue">◈</span></div><strong>${{ number_format($wallet->total(), 2) }}</strong><small>Disponible + retenido</small></article>
    <article class="metric"><div class="metric-top"><span>Movimientos del mes</span><span class="metric-icon violet">▤</span></div><strong>{{ str_pad((string) $monthMovements, 2, '0', STR_PAD_LEFT) }}</strong><small>Operaciones registradas</small></article>
  </section>

  @include('partials.balance-card', ['wallet' => $wallet])

  @php($oxxoReady = filled($oxxo['clabe']) && filled($oxxo['holder']) && filled($oxxo['bank']))

  @if($pendingOxxo->isNotEmpty())
  <section class="panel" aria-label="Depósitos OXXO pendientes">
    <div class="panel-heading">
      <div><h3>Depósitos OXXO pendientes</h3><p>Realiza el pago con la ficha y adjunta tu comprobante.</p></div>
      <span class="tiny-muted">{{ $pendingOxxo->count() }} por confirmar</span>
    </div>
    <div class="oxxo-pending-list">
      @foreach($pendingOxxo as $movement)
        @php($oxxoData = $movement->metadata['oxxo'] ?? [])
        <article class="oxxo-pending">
          <div>
            <b>Depósito por ${{ number_format((float) $movement->amount, 2) }}</b>
            <small>Solicitado el {{ $movement->created_at->format('d M, H:i') }}</small>
          </div>
          <dl class="ficha-grid">
            <div><dt>CLABE</dt><dd>{{ $oxxoData['clabe'] ?? $oxxo['clabe'] ?? '—' }}</dd></div>
            <div><dt>Titular</dt><dd>{{ $oxxoData['holder'] ?? $oxxo['holder'] ?? '—' }}</dd></div>
            <div><dt>Banco</dt><dd>{{ $oxxoData['bank'] ?? $oxxo['bank'] ?? '—' }}</dd></div>
            <div><dt>Referencia</dt><dd>{{ str_pad((string) $movement->id, 8, '0', STR_PAD_LEFT) }}</dd></div>
          </dl>
          @if($movement->oxxoTicketPath())
            <p class="form-note">Comprobante recibido: {{ $oxxoData['ticket_name'] ?? 'archivo' }}. En revisión administrativa.</p>
          @endif
          <form class="receipt-form" method="POST" action="{{ route('account.deposit.receipt', $movement) }}" enctype="multipart/form-data">
            @csrf
            <label class="file-field">
              <span>{{ $movement->oxxoTicketPath() ? 'Reemplazar comprobante' : 'Adjuntar comprobante' }}</span>
              <input type="file" name="ticket" accept="image/jpeg,image/png,application/pdf" required data-receipt-input data-rule="file" data-accept="image/jpeg,image/png,application/pdf" data-max-size="5120">
            </label>
            <div class="receipt-preview" data-receipt-preview hidden></div>
            <button class="button button-primary" type="submit">{{ $movement->oxxoTicketPath() ? 'Actualizar comprobante' : 'Enviar comprobante' }}</button>
          </form>
        </article>
      @endforeach
    </div>
  </section>
  @endif

  <section class="panel">
    <div class="panel-heading"><div><h3>Movimientos recientes</h3><p>Detalle de las operaciones de tu cuenta.</p></div><span class="tiny-muted">MXN</span></div>
    <div class="table-wrap">
      <table>
        <thead><tr><th>FECHA</th><th>CONCEPTO</th><th>MONTO</th><th>SALDO</th><th>ESTADO</th></tr></thead>
        <tbody>
          @forelse($movements as $movement)
            <tr>
              <td>{{ $movement->created_at->format('d M, H:i') }}</td>
              <td><b>{{ $movement->type->label() }}</b><small>{{ $movement->reference ?: ($movement->bet?->stream?->code ?? 'Operación de cuenta') }}</small></td>
              <td class="{{ $isCredit($movement) ? 'good' : 'negative' }}">{{ $isCredit($movement) ? '+' : '−' }}${{ number_format((float) $movement->amount, 2) }}</td>
              <td>{{ $movement->balance_after !== null ? '$'.number_format((float) $movement->balance_after, 2) : '—' }}</td>
              <td><span class="{{ $statusClass($movement->status) }}">{{ $movement->status->label() }}</span></td>
            </tr>
          @empty
            <tr><td colspan="5"><p class="form-note">Todavía no hay movimientos en tu cuenta.</p></td></tr>
          @endforelse
        </tbody>
      </table>
    </div>
    @include('partials.pagination', ['paginator' => $movements])
    <small class="form-note">Saldos y movimientos de demostración: las operaciones requieren aprobación administrativa.</small>
  </section>

  <dialog class="modal" id="modal-ingresar">
    <div class="modal-head"><div><h3>Ingresar dinero</h3><p>Agrega saldo a tu cuenta de demostración.</p></div><button class="modal-close" type="button" aria-label="Cerrar" data-close>✕</button></div>
    <form class="modal-form" method="POST" action="{{ route('account.deposit') }}" data-available="0" data-oxxo-ready="{{ $oxxoReady ? '1' : '0' }}">
      @csrf
      <label>Importe a ingresar</label>
      <div class="field"><input class="modal-amount" name="amount" type="number" min="1" step="0.01" value="500" data-amount required></div>
      <div class="denom-grid" data-denoms><button type="button" data-value="100">$100</button><button type="button" data-value="200">$200</button><button type="button" class="selected" data-value="500">$500</button><button type="button" data-value="1000">$1,000</button></div>
      <label>Método de ingreso</label>
      <input type="hidden" name="method" value="tarjeta">
      <div class="method-choice" data-methods><button class="method-option selected" type="button" data-method="tarjeta">Tarjeta</button><button class="method-option" type="button" data-method="oxxo">OXXO</button></div>

      <div class="method-fields" data-method-fields="tarjeta">
        <div class="form-grid">
          <div class="field full"><label for="ing-nombre">Nombre del titular</label><input id="ing-nombre" name="holder" type="text" autocomplete="cc-name" placeholder="Como aparece en la tarjeta"></div>
          <div class="field full"><label for="ing-tarjeta">Número de tarjeta</label><input id="ing-tarjeta" name="card_number" type="text" inputmode="numeric" autocomplete="cc-number" placeholder="0000 0000 0000 0000" maxlength="23" data-rule="card_number"></div>
          <div class="field"><label for="ing-vencimiento">Vencimiento</label><input id="ing-vencimiento" name="card_expiry" type="text" inputmode="numeric" autocomplete="cc-exp" placeholder="MM/AA" maxlength="5" data-rule="card_expiry"></div>
          <div class="field"><label for="ing-cvv">CVV</label><input id="ing-cvv" name="card_cvv" type="password" inputmode="numeric" autocomplete="cc-csc" placeholder="123" maxlength="4" pattern="\d{3,4}"></div>
        </div>
        <small class="form-note">Solo guardamos los últimos 4 dígitos y el vencimiento. No almacenamos el número completo ni el CVV.</small>
      </div>

      <div class="method-fields" data-method-fields="oxxo" hidden>
        <div class="ficha-box">
          <div class="ficha-head"><b>Ficha OXXO</b><span class="tiny-muted">Pago en tienda</span></div>
          @unless($oxxoReady)
            <p class="form-note" style="color:var(--red)">El depósito OXXO aún no está disponible. El administrador debe configurar la cuenta.</p>
          @endunless
          <div class="form-grid">
            <div class="field full"><label for="ing-oxxo-clabe">CLABE</label><input id="ing-oxxo-clabe" type="text" value="{{ $oxxo['clabe'] }}" placeholder="Sin configurar" disabled></div>
            <div class="field"><label for="ing-oxxo-titular">Titular</label><input id="ing-oxxo-titular" type="text" value="{{ $oxxo['holder'] }}" placeholder="Sin configurar" disabled></div>
            <div class="field"><label for="ing-oxxo-banco">Banco</label><input id="ing-oxxo-banco" type="text" value="{{ $oxxo['bank'] }}" placeholder="Sin configurar" disabled></div>
          </div>
          @if($oxxoReady)
            <small class="form-note">Al solicitar el ingreso, la ficha quedará asociada a tu cuenta y podrás subir el comprobante.</small>
          @endif
        </div>
      </div>

      <div class="offer-summary"><span>Importe</span><b data-summary-amount>$500.00</b></div>
      <div class="form-actions"><button class="button button-outline" type="button" data-close>Cancelar</button><button class="button button-primary" type="submit">Solicitar ingreso</button></div>
      <small class="form-note">El ingreso queda pendiente de aprobación administrativa.</small>
    </form>
  </dialog>

  <dialog class="modal" id="modal-retirar">
    <div class="modal-head"><div><h3>Retirar dinero</h3><p>Solicita el retiro de tu saldo disponible (${{ number_format((float) $wallet->available_balance, 2) }}).</p></div><button class="modal-close" type="button" aria-label="Cerrar" data-close>✕</button></div>
    <form class="modal-form" method="POST" action="{{ route('account.withdraw') }}" data-available="{{ (float) $wallet->available_balance }}">
      @csrf
      <label>Importe a retirar</label>
      <div class="field"><input class="modal-amount" name="amount" type="number" min="1" max="{{ (float) $wallet->available_balance }}" step="0.01" value="500" data-amount required></div>
      <div class="denom-grid" data-denoms><button type="button" data-value="100">$100</button><button type="button" data-value="200">$200</button><button type="button" class="selected" data-value="500">$500</button><button type="button" data-value="1000">$1,000</button></div>
      <label>Método de retiro</label>
      <input type="hidden" name="method" value="banco">
      <div class="method-choice" data-methods><button class="method-option selected" type="button" data-method="banco">Cuenta bancaria</button><button class="method-option" type="button" data-method="tarjeta">Tarjeta</button></div>
      <div class="method-fields" data-method-fields="banco"><div class="form-grid"><div class="field full"><label for="ret-clabe">CLABE interbancaria</label><input id="ret-clabe" name="clabe" type="text" inputmode="numeric" placeholder="18 dígitos" maxlength="18" data-rule="clabe"></div><div class="field"><label for="ret-banco">Banco</label><input id="ret-banco" name="bank" type="text" placeholder="Nombre del banco"></div><div class="field"><label for="ret-titular">Titular</label><input id="ret-titular" name="holder" type="text" placeholder="Nombre del titular"></div></div></div>
      <div class="method-fields" data-method-fields="tarjeta" hidden><div class="field"><label for="ret-tarjeta">Últimos 4 dígitos de la tarjeta</label><input id="ret-tarjeta" name="card_last4" type="text" inputmode="numeric" placeholder="0000" maxlength="4" pattern="\d{4}"></div></div>
      <div class="offer-summary"><span>Importe</span><b data-summary-amount>$500.00</b></div>
      <div class="offer-summary"><span>Saldo restante estimado</span><b data-summary-remaining>${{ number_format((float) $wallet->available_balance, 2) }}</b></div>
      <div class="form-actions"><button class="button button-outline" type="button" data-close>Cancelar</button><button class="button button-primary" type="submit">Solicitar retiro</button></div>
      <small class="form-note">El importe se retiene hasta la aprobación administrativa.</small>
    </form>
  </dialog>
</div>
@endsection
