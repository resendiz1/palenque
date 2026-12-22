<?php

namespace App\Models;

use App\Enums\BetModality;
use App\Enums\BetSide;
use App\Enums\BetStatus;
use App\Services\BetCalculator;
use Database\Factories\BetFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['stream_id', 'stream_round_id', 'user_id', 'side', 'modality', 'percentage', 'amount', 'status', 'matched_bet_id', 'payout'])]
class Bet extends Model
{
    /** @use HasFactory<BetFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'side' => BetSide::class,
            'modality' => BetModality::class,
            'percentage' => 'integer',
            'status' => BetStatus::class,
            'amount' => 'decimal:2',
            'payout' => 'decimal:2',
        ];
    }

    public function stream(): BelongsTo
    {
        return $this->belongsTo(Stream::class);
    }

    public function round(): BelongsTo
    {
        return $this->belongsTo(StreamRound::class, 'stream_round_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function counterpart(): BelongsTo
    {
        return $this->belongsTo(self::class, 'matched_bet_id');
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('status', BetStatus::Pendiente);
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereIn('status', [BetStatus::Pendiente, BetStatus::Emparejada]);
    }

    public function hasTerms(): bool
    {
        return $this->modality !== null && $this->percentage !== null;
    }

    public function terms(?float $commissionRate = null): ?array
    {
        if (! $this->hasTerms()) {
            return null;
        }

        return BetCalculator::terms((string) $this->amount, (int) $this->percentage, $this->modality, $commissionRate);
    }
}
