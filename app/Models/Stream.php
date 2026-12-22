<?php

namespace App\Models;

use App\Enums\BetSide;
use App\Enums\StreamPlatform;
use App\Enums\StreamRoundStatus;
use App\Enums\StreamStatus;
use Database\Factories\StreamFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'code', 'title', 'left_color', 'right_color', 'red_participant', 'green_participant', 'start_at', 'status',
    'platform', 'embed_input', 'embed_src', 'source_href',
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

    public function rounds(): HasMany
    {
        return $this->hasMany(StreamRound::class)->orderBy('number');
    }

    public function currentRound(): HasOne
    {
        return $this->hasOne(StreamRound::class)->latestOfMany('number');
    }

    public function activeRound(): HasOne
    {
        return $this->hasOne(StreamRound::class)->ofMany([
            'number' => 'max',
        ], fn (Builder $query) => $query->whereIn('status', [StreamRoundStatus::ApuestasAbiertas, StreamRoundStatus::ConfirmandoGanador]));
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
        return $query->where('status', StreamStatus::EnVivo);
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
        return $this->status === StreamStatus::EnVivo;
    }

    public function isFinished(): bool
    {
        return $this->status === StreamStatus::Finalizada;
    }

    public function currentRoundModel(): ?StreamRound
    {
        if ($this->relationLoaded('activeRound') && $this->getRelation('activeRound') !== null) {
            return $this->getRelation('activeRound');
        }

        if ($this->relationLoaded('currentRound')) {
            return $this->getRelation('currentRound');
        }

        return $this->rounds()->latest('number')->first();
    }

    public function activeRoundModel(): ?StreamRound
    {
        if ($this->relationLoaded('activeRound')) {
            return $this->getRelation('activeRound');
        }

        return $this->rounds()->whereIn('status', [StreamRoundStatus::ApuestasAbiertas, StreamRoundStatus::ConfirmandoGanador])->latest('number')->first();
    }

    public function acceptsOffers(): bool
    {
        return $this->status === StreamStatus::EnVivo && $this->activeRoundModel()?->acceptsOffers() === true;
    }

    public function isConfirmingWinner(): bool
    {
        return $this->status === StreamStatus::EnVivo && $this->activeRoundModel()?->isConfirmingWinner() === true;
    }

    public function pendingOffersCount(?string $side = null): int
    {
        $round = $this->activeRoundModel();

        return $round?->pendingOffersCount($side) ?? 0;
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
