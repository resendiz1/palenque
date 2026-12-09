@php
    $type = $movement->type;
    $positive = in_array($type, [\App\Enums\MovementType::Deposito, \App\Enums\MovementType::Premio, \App\Enums\MovementType::Reembolso], true)
        || ($type === \App\Enums\MovementType::Ajuste && $movement->status === \App\Enums\MovementStatus::Acreditado);
@endphp
<div class="activity-row">
  <div class="activity-symbol {{ $positive ? 'up' : 'down' }}">{{ $positive ? '↙' : '↗' }}</div>
  <div class="activity-text">
    <b>{{ $type->label() }}</b>
    <small>{{ $movement->reference ?: 'Operación de cuenta' }} · {{ $movement->created_at->format('d M, H:i') }}</small>
  </div>
  <strong class="{{ $positive ? 'good' : '' }}">{{ $positive ? '+' : '−' }}${{ number_format((float) $movement->amount, 2) }}</strong>
</div>
