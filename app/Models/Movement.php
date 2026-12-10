<?php

namespace App\Models;

use App\Enums\MovementStatus;
use App\Enums\MovementType;
use Database\Factories\MovementFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'user_id', 'type', 'amount', 'method', 'status', 'reference', 'balance_after',
    'bet_id', 'stream_id', 'metadata', 'reviewed_by', 'reviewed_at',
])]
class Movement extends Model
{
    /** @use HasFactory<MovementFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'type' => MovementType::class,
            'status' => MovementStatus::class,
            'amount' => 'decimal:2',
            'balance_after' => 'decimal:2',
            'metadata' => 'array',
            'reviewed_at' => 'datetime',
        ];
    }

    public function requiresOxxoReceipt(): bool
    {
        return $this->type === MovementType::Deposito
            && strtoupper((string) $this->method) === 'OXXO';
    }

    public function oxxoTicketPath(): ?string
    {
        return data_get($this->metadata, 'oxxo.ticket_path');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function bet(): BelongsTo
    {
        return $this->belongsTo(Bet::class);
    }

    public function stream(): BelongsTo
    {
        return $this->belongsTo(Stream::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'reviewed_by');
    }
}
