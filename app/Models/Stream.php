<?php

namespace App\Models;

use App\Enums\BetSide;
use App\Enums\BetStatus;
use App\Enums\StreamPlatform;
use App\Enums\StreamResult;
use App\Enums\StreamStatus;
use Database\Factories\StreamFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'code', 'title', 'left_color', 'right_color', 'red_participant', 'green_participant', 'start_at', 'status',
    'platform', 'embed_input', 'embed_src', 'source_href', 'result',
    'commission_rate', 'created_by', 'finished_at',
])]
class Stream extends Model
{
    /** @use HasFactory<StreamFactory> */
    use HasFactory;

    protected function casts(): array
    {
        return [
            'start_at' => 'datetime',
            'status' => StreamStatus::class,
            'platform' => StreamPlatform::class,
            'result' => StreamResult::class,
            'left_color' => BetSide::class,
            'right_color' => BetSide::class,
            'commission_rate' => 'decimal:2',
            'finished_at' => 'datetime',
        ];
    }

    public function bets(): HasMany
    {
        return $this->hasMany(Bet::class);
    }

    public function comments(): HasMany
    {
        return $this->hasMany(RoomComment::class);
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(Admin::class, 'created_by');
    }

    public function scopeLive(Builder $query): Builder
    {
        return $query->whereIn('status', [StreamStatus::ApuestasAbiertas, StreamStatus::ConfirmandoGanador]);
    }

    public function scopeUpcoming(Builder $query): Builder
    {
        return $query->where('status', StreamStatus::Programada);
    }

    public function scopeFinished(Builder $query): Builder
    {
        return $query->where('status', StreamStatus::Finalizada);
    }

    public function embedUrl(bool $autoplay = false): ?string
    {
        if (! $this->embed_src) {
            return null;
        }

        $parts = parse_url($this->embed_src);

        if ($parts === false || ! isset($parts['host'])) {
            return $this->embed_src;
        }

        $query = [];
        parse_str($parts['query'] ?? '', $query);

        if ($this->platform === StreamPlatform::Twitch) {
            $query['parent'] = request()->getHost();
        }

        if ($autoplay) {
            $query = array_merge($query, $this->autoplayParams());
        }

        $base = ($parts['scheme'] ?? 'https').'://'.$parts['host'].($parts['path'] ?? '');
        $queryString = http_build_query($query);

        return $queryString === '' ? $base : $base.'?'.$queryString;
    }

    /**
     * @return array<string, string>
     */
    private function autoplayParams(): array
    {
        return match ($this->platform) {
            StreamPlatform::YouTube => ['autoplay' => '1', 'mute' => '1', 'playsinline' => '1'],
            StreamPlatform::Twitch => ['autoplay' => 'true', 'muted' => 'true'],
            StreamPlatform::Facebook => ['autoplay' => 'true'],
            default => [],
        };
    }

    public function isLive(): bool
    {
        return $this->status->isLive();
    }

    public function isConfirmingWinner(): bool
    {
        return $this->status === StreamStatus::ConfirmandoGanador;
    }

    public function isFinished(): bool
    {
        return $this->status === StreamStatus::Finalizada;
    }

    public function acceptsOffers(): bool
    {
        return $this->status === StreamStatus::ApuestasAbiertas;
    }

    public function pendingOffersCount(?string $side = null): int
    {
        return $this->bets()
            ->where('status', BetStatus::Pendiente)
            ->when($side, fn (Builder $q) => $q->where('side', $side))
            ->count();
    }

    public function leftColor(): BetSide
    {
        return $this->left_color ?? BetSide::Rojo;
    }

    public function rightColor(): BetSide
    {
        return $this->right_color ?? BetSide::Verde;
    }

    public function participantFor(BetSide $color): ?string
    {
        return match ($color) {
            BetSide::Rojo => $this->red_participant,
            BetSide::Verde => $this->green_participant,
        };
    }
}
