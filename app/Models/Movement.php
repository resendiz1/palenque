<?php

namespace App\Models;

use App\Enums\MovementStatus;
use App\Enums\MovementType;
use Database\Factories\MovementFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

#[Fillable([
    'user_id', 'type', 'amount', 'method', 'status', 'reference', 'balance_after',
    'bet_id', 'stream_id', 'stream_round_id', 'metadata', 'reviewed_by', 'reviewed_at',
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
            && in_array(strtoupper((string) $this->method), ['OXXO', 'DEPOSITO'], true);
    }

    public function methodLabel(): ?string
    {
        $method = strtoupper((string) $this->method);

        if (in_array($method, ['OXXO', 'DEPOSITO'], true)) {
            return 'Depósito';
        }

        return match ($method) {
            'TARJETA' => 'Tarjeta',
            'BANCO' => 'Cuenta bancaria',
            default => $this->method ?: null,
        };
    }

    public function oxxoTicketPath(): ?string
    {
        return data_get($this->metadata, 'oxxo.ticket_path');
    }

    public function hasOxxoTicket(): bool
    {
        $path = $this->oxxoTicketPath();

        return $path !== null && Storage::disk('local')->exists($path);
    }

    public function oxxoTicketName(): ?string
    {
        return data_get($this->metadata, 'oxxo.ticket_name');
    }

    public function oxxoTicketIsImage(): bool
    {
        if (! $this->hasOxxoTicket()) {
            return false;
        }

        $mime = (string) data_get($this->metadata, 'oxxo.ticket_mime');

        if (str_starts_with($mime, 'image/')) {
            return true;
        }

        $extension = strtolower(pathinfo((string) ($this->oxxoTicketName() ?? $this->oxxoTicketPath()), PATHINFO_EXTENSION));

        return in_array($extension, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true);
    }

    public function oxxoTicketIsPdf(): bool
    {
        if (! $this->hasOxxoTicket()) {
            return false;
        }

        $mime = (string) data_get($this->metadata, 'oxxo.ticket_mime');

        if ($mime === 'application/pdf') {
            return true;
        }

        $extension = strtolower(pathinfo((string) ($this->oxxoTicketName() ?? $this->oxxoTicketPath()), PATHINFO_EXTENSION));

        return $extension === 'pdf';
    }

    public function isCredit(): bool
    {
        return $this->type->isCredit()
            || ($this->type === MovementType::Ajuste && $this->status === MovementStatus::Acreditado);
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

    public function round(): BelongsTo
    {
        return $this->belongsTo(StreamRound::class, 'stream_round_id');
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'reviewed_by');
    }
}
