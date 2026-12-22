<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PlatformMovement extends Model
{
    protected $fillable = [
        'type',
        'amount',
        'balance_after',
        'reference',
        'bet_id',
        'stream_id',
        'stream_round_id',
        'metadata',
    ];

    protected function casts(): array
    {
        return [
            'amount' => 'decimal:2',
            'balance_after' => 'decimal:2',
            'metadata' => 'array',
        ];
    }

    public function bet(): BelongsTo
    {
        return $this->belongsTo(Bet::class);
    }

    public function stream(): BelongsTo
    {
        return $this->belongsTo(Stream::class);
    }

    public function round(): BelongsTo
    {
        return $this->belongsTo(StreamRound::class, 'stream_round_id');
    }
}
