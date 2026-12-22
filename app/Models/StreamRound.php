<?php

namespace App\Models;

use App\Enums\BetStatus;
use App\Enums\StreamResult;
use App\Enums\StreamRoundStatus;
use Database\Factories\StreamRoundFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['stream_id', 'number', 'status', 'result', 'opened_at', 'closed_at', 'finished_at'])]
class StreamRound extends Model
{
    /** @use HasFactory<StreamRoundFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'number' => 'integer',
            'status' => StreamRoundStatus::class,
            'result' => StreamResult::class,
            'opened_at' => 'datetime',
            'closed_at' => 'datetime',
            'finished_at' => 'datetime',
        ];
    }

    public function stream(): BelongsTo
    {
        return $this->belongsTo(Stream::class);
    }

    public function bets(): HasMany
    {
        return $this->hasMany(Bet::class);
    }

    public function scopeOpen(Builder $query): Builder
    {
        return $query->where('status', StreamRoundStatus::ApuestasAbiertas);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', [StreamRoundStatus::ApuestasAbiertas, StreamRoundStatus::ConfirmandoGanador]);
    }

    public function acceptsOffers(): bool
    {
        return $this->status === StreamRoundStatus::ApuestasAbiertas;
    }

    public function isConfirmingWinner(): bool
    {
        return $this->status === StreamRoundStatus::ConfirmandoGanador;
    }

    public function isFinished(): bool
    {
        return $this->status === StreamRoundStatus::Finalizada;
    }

    public function pendingOffersCount(?string $side = null): int
    {
        return $this->bets()
            ->where('status', BetStatus::Pendiente)
            ->when($side, fn (Builder $q) => $q->where('side', $side))
            ->count();
    }
}
