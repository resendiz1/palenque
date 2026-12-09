@php
    $wallet = $wallet ?? auth()->user()->wallet()->firstOrCreate(['user_id' => auth()->id()]);
@endphp
<section class="balance-card">
  <div class="balance-heading"><span>MI ESTADO DE CUENTA</span><span class="dots">•••</span></div>
  <div class="balance-label">Saldo disponible</div>
  <div class="balance-amount">${{ number_format((float) $wallet->available_balance, 2) }}</div>
  <div class="balance-rule"></div>
  <div class="balance-line"><span>Saldo retenido</span><b>${{ number_format((float) $wallet->held_balance, 2) }}</b></div>
  <div class="balance-line"><span>Saldo total</span><b>${{ number_format($wallet->total(), 2) }}</b></div>
  <a href="{{ route('account.index') }}" class="balance-link">Consultar movimientos <span>→</span></a>
</section>
