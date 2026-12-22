<div class="activity-row">
  <div class="activity-symbol {{ $movement->isCredit() ? 'up' : 'down' }}">{{ $movement->isCredit() ? '↙' : '↗' }}</div>
  <div class="activity-text">
    <b>{{ $movement->type->label() }}</b>
    <small>{{ $movement->reference ?: 'Operación de cuenta' }} · {{ $movement->created_at->format('d M, H:i') }}</small>
  </div>
  <strong class="{{ $movement->isCredit() ? 'good' : '' }}">{{ $movement->isCredit() ? '+' : '−' }}${{ number_format((float) $movement->amount, 2) }}</strong>
</div>
