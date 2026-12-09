<?php

namespace App\Models;

use App\Enums\BetSide;
use App\Enums\BetStatus;
use Database\Factories\BetFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable(['stream_id', 'user_id', 'side', 'amount', 'status', 'matched_bet_id', 'payout'])]
class Bet extends Model
{
    /** @use HasFactory<BetFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'side' => BetSide::class,
            'status' => BetStatus::class,
            'amount' => 'decimal:2',
            'payout' => 'decimal:2',
        ];
    }

    public function stream(): BelongsTo
    {
        return $this->belongsTo(Stream::class);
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
}
