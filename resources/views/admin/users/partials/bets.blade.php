@php
    $chip = fn ($value) => \App\Services\ChipFormatter::format($value);
    $statusClass = fn ($status) => match ($status) {
        \App\Enums\BetStatus::Ganada => 'status-open',
        \App\Enums\BetStatus::Perdida => 'status-rejected',
        \App\Enums\BetStatus::Pendiente, \App\Enums\BetStatus::Emparejada => 'status-review',
        default => 'status-done',
    };
@endphp

<div class="table-wrap">
  <table class="admin-table">
    <thead><tr><th>TRANSMISIÓN</th><th>LADO</th><th>MODALIDAD</th><th>FICHAS</th><th>ESTADO</th><th>PREMIO</th><th>FECHA</th></tr></thead>
    <tbody>
      @forelse($bets as $bet)
        @php $terms = $bet->terms(); @endphp
        <tr>
          <td><b>{{ $bet->stream?->code ?? 'N/D' }}</b><small>{{ $bet->stream?->title }}</small></td>
          <td>
            <span class="bet-icon {{ $bet->side === \App\Enums\BetSide::Rojo ? 'a-icon' : 'b-icon' }}">{{ $bet->side === \App\Enums\BetSide::Rojo ? 'R' : 'V' }}</span>
            {{ $bet->side->label() }}
          </td>
          <td>{{ $terms ? $bet->modality->label().' '.$bet->percentage.'%' : 'Clásica' }}</td>
          <td>{{ $chip($bet->amount) }}</td>
          <td><span class="{{ $statusClass($bet->status) }}">{{ $bet->status->label() }}</span></td>
          <td class="{{ (float) $bet->payout > 0 ? 'good' : '' }}">{{ (float) $bet->payout > 0 ? '+'.$chip($bet->payout) : '—' }}</td>
          <td>{{ $bet->created_at->format('d M Y, H:i') }}</td>
        </tr>
      @empty
        <tr><td colspan="7"><p class="form-note">Sin participaciones registradas.</p></td></tr>
      @endforelse
    </tbody>
  </table>
</div>

@include('admin.users.partials.history-pagination', ['paginator' => $bets])
