<?php

namespace App\Services;

use App\Enums\BetModality;
use App\Enums\BetSide;
use App\Enums\BetStatus;
use App\Enums\StreamStatus;
use App\Models\Bet;
use App\Models\Stream;
use App\Models\StreamRound;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BetService
{
    public function __construct(private readonly WalletService $wallet) {}

    public function createOffer(User $user, Stream $stream, BetSide $side, float|string $amount, ?BetModality $modality = null, ?int $percentage = null): Bet
    {
        $round = $this->assertStreamAccepts($stream);
        $terms = $this->normalizeTerms($amount, $modality, $percentage);
        $reference = $stream->code.' · Jugada '.$round->number.' · '.$side->label().($terms['modality'] ? ' · '.$terms['modality']->label().($terms['percentage']).'%' : '');

        return DB::transaction(function () use ($user, $stream, $round, $side, $terms, $reference) {
            $bet = Bet::query()->create([
                'stream_id' => $stream->id,
                'stream_round_id' => $round->id,
                'user_id' => $user->id,
                'side' => $side,
                'modality' => $terms['modality']?->value,
                'percentage' => $terms['percentage'],
                'amount' => $terms['amount'],
                'status' => BetStatus::Pendiente,
            ]);

            $this->wallet->hold($user, $terms['amount'], [
                'bet_id' => $bet->id,
                'stream_id' => $stream->id,
                'stream_round_id' => $round->id,
                'reference' => $reference,
                'method' => 'Saldo',
            ]);

            $this->tryAutoMatch($bet);

            return $bet->refresh();
        });
    }

    public function cover(User $user, Bet $offer): Bet
    {
        $offer->loadMissing('stream', 'round');

        if ($offer->status !== BetStatus::Pendiente) {
            throw ValidationException::withMessages(['offer' => 'Esta oferta ya no está disponible.']);
        }

        if ($offer->user_id === $user->id) {
            throw ValidationException::withMessages(['offer' => 'No puedes cubrir tu propia oferta.']);
        }

        $round = $this->assertStreamAccepts($offer->stream, $offer->round);

        $reference = $offer->stream->code.' · Jugada '.$round->number.' · '.$offer->side->opposite()->label().($offer->modality ? ' · '.$offer->modality->opposite()->label().$offer->percentage.'%' : '');

        return DB::transaction(function () use ($user, $offer, $reference) {
            $locked = Bet::query()->whereKey($offer->id)->lockForUpdate()->first();

            if ($locked->status !== BetStatus::Pendiente) {
                throw ValidationException::withMessages(['offer' => 'Esta oferta ya no está disponible.']);
            }

            $cover = Bet::query()->create([
                'stream_id' => $locked->stream_id,
                'stream_round_id' => $locked->stream_round_id,
                'user_id' => $user->id,
                'side' => $locked->side->opposite(),
                'modality' => $locked->modality?->opposite()?->value,
                'percentage' => $locked->percentage,
                'amount' => $locked->amount,
                'status' => BetStatus::Emparejada,
                'matched_bet_id' => $locked->id,
            ]);

            $this->wallet->hold($user, (float) $locked->amount, [
                'bet_id' => $cover->id,
                'stream_id' => $locked->stream_id,
                'stream_round_id' => $locked->stream_round_id,
                'reference' => $reference,
                'method' => 'Saldo',
            ]);

            $locked->update([
                'status' => BetStatus::Emparejada,
                'matched_bet_id' => $cover->id,
            ]);

            return $cover;
        });
    }

    public function cancel(User $user, Bet $bet): void
    {
        if ($bet->user_id !== $user->id) {
            throw ValidationException::withMessages(['offer' => 'No puedes cancelar una oferta ajena.']);
        }

        if ($bet->status !== BetStatus::Pendiente) {
            throw ValidationException::withMessages(['offer' => 'Solo puedes cancelar ofertas pendientes.']);
        }

        DB::transaction(function () use ($user, $bet) {
            $this->wallet->release($user, (float) $bet->amount, [
                'bet_id' => $bet->id,
                'stream_id' => $bet->stream_id,
                'stream_round_id' => $bet->stream_round_id,
                'reference' => $bet->stream?->code.' · '.$bet->side->label(),
                'method' => 'Saldo',
            ]);

            $bet->update(['status' => BetStatus::Cancelada]);
        });
    }

    private function tryAutoMatch(Bet $bet): void
    {
        $query = Bet::query()
            ->where('stream_id', $bet->stream_id)
            ->where('stream_round_id', $bet->stream_round_id)
            ->where('side', $bet->side->opposite()->value)
            ->where('status', BetStatus::Pendiente->value)
            ->where('amount', $bet->amount)
            ->where('user_id', '!=', $bet->user_id)
            ->whereKeyNot($bet->id);

        if ($bet->modality !== null && $bet->percentage !== null) {
            $query->where('modality', $bet->modality->opposite()->value)
                ->where('percentage', $bet->percentage);
        } else {
            $query->whereNull('modality')->whereNull('percentage');
        }

        $candidate = $query->orderBy('id')->lockForUpdate()->first();

        if ($candidate === null) {
            return;
        }

        $bet->update([
            'status' => BetStatus::Emparejada,
            'matched_bet_id' => $candidate->id,
        ]);

        $candidate->update([
            'status' => BetStatus::Emparejada,
            'matched_bet_id' => $bet->id,
        ]);
    }

    private function assertStreamAccepts(Stream $stream, ?StreamRound $round = null): StreamRound
    {
        if ($stream->status !== StreamStatus::EnVivo) {
            throw ValidationException::withMessages([
                'stream' => 'Las participaciones de esta transmisión están cerradas.',
            ]);
        }

        $round ??= $stream->activeRoundModel();

        if ($round === null || $round->stream_id !== $stream->id || ! $round->acceptsOffers()) {
            throw ValidationException::withMessages([
                'stream' => 'Las participaciones de esta jugada están cerradas.',
            ]);
        }

        return $round;
    }

    /**
     * @return array{amount: float, modality: ?BetModality, percentage: ?int}
     */
    private function normalizeTerms(float|string $amount, ?BetModality $modality, ?int $percentage): array
    {
        $hasModality = $modality !== null;
        $hasPercentage = $percentage !== null;

        if ($hasModality xor $hasPercentage) {
            throw ValidationException::withMessages([
                'modality' => 'Debes seleccionar modalidad y porcentaje.',
            ]);
        }

        $cents = BetCalculator::toCents($amount);

        if ($cents <= 0) {
            throw ValidationException::withMessages([
                'amount' => 'El monto debe ser mayor a cero.',
            ]);
        }

        $denominations = array_map('floatval', config('derbys.denominations', [100, 200, 500, 1000]));
        $unitCents = BetCalculator::toCents((string) min($denominations));

        if ($unitCents <= 0 || $cents % $unitCents !== 0) {
            throw ValidationException::withMessages([
                'amount' => 'El monto debe formarse con las fichas disponibles.',
            ]);
        }

        $normalizedAmount = BetCalculator::fromCents($cents);

        if (! $hasModality) {
            return ['amount' => $normalizedAmount, 'modality' => null, 'percentage' => null];
        }

        BetCalculator::assertPercentage($percentage);

        return [
            'amount' => $normalizedAmount,
            'modality' => $modality,
            'percentage' => $percentage,
        ];
    }
}
