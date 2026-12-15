<?php

namespace App\Services;

use App\Enums\BetSide;
use App\Enums\BetStatus;
use App\Models\Bet;
use App\Models\Stream;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class BetService
{
    public function __construct(private readonly WalletService $wallet) {}

    public function createOffer(User $user, Stream $stream, BetSide $side, float $amount): Bet
    {
        $this->assertStreamAccepts($stream);
        $this->assertAmount($amount);
        $reference = $stream->code.' · '.$side->label();

        return DB::transaction(function () use ($user, $stream, $side, $amount, $reference) {
            $bet = Bet::query()->create([
                'stream_id' => $stream->id,
                'user_id' => $user->id,
                'side' => $side,
                'amount' => $amount,
                'status' => BetStatus::Pendiente,
            ]);

            $this->wallet->hold($user, $amount, [
                'bet_id' => $bet->id,
                'stream_id' => $stream->id,
                'reference' => $reference,
                'method' => 'Saldo',
            ]);

            $this->tryAutoMatch($bet);

            return $bet->refresh();
        });
    }

    public function cover(User $user, Bet $offer): Bet
    {
        $offer->loadMissing('stream');

        if ($offer->status !== BetStatus::Pendiente) {
            throw ValidationException::withMessages(['offer' => 'Esta oferta ya no está disponible.']);
        }

        if ($offer->user_id === $user->id) {
            throw ValidationException::withMessages(['offer' => 'No puedes cubrir tu propia oferta.']);
        }

        $this->assertStreamAccepts($offer->stream);

        $reference = $offer->stream->code.' · '.$offer->side->opposite()->label();

        return DB::transaction(function () use ($user, $offer, $reference) {
            $locked = Bet::query()->whereKey($offer->id)->lockForUpdate()->first();

            if ($locked->status !== BetStatus::Pendiente) {
                throw ValidationException::withMessages(['offer' => 'Esta oferta ya no está disponible.']);
            }

            $cover = Bet::query()->create([
                'stream_id' => $locked->stream_id,
                'user_id' => $user->id,
                'side' => $locked->side->opposite(),
                'amount' => $locked->amount,
                'status' => BetStatus::Emparejada,
                'matched_bet_id' => $locked->id,
            ]);

            $this->wallet->hold($user, (float) $locked->amount, [
                'bet_id' => $cover->id,
                'stream_id' => $locked->stream_id,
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
                'reference' => $bet->stream?->code.' · '.$bet->side->label(),
                'method' => 'Saldo',
            ]);

            $bet->update(['status' => BetStatus::Cancelada]);
        });
    }

    private function tryAutoMatch(Bet $bet): void
    {
        $candidate = Bet::query()
            ->where('stream_id', $bet->stream_id)
            ->where('side', $bet->side->opposite()->value)
            ->where('status', BetStatus::Pendiente->value)
            ->where('amount', $bet->amount)
            ->where('user_id', '!=', $bet->user_id)
            ->whereKeyNot($bet->id)
            ->orderBy('id')
            ->lockForUpdate()
            ->first();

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

    private function assertStreamAccepts(Stream $stream): void
    {
        if (! $stream->acceptsOffers()) {
            throw ValidationException::withMessages([
                'stream' => 'Las participaciones de esta transmisión están cerradas.',
            ]);
        }
    }

    private function assertAmount(float $amount): void
    {
        $denominations = array_map('floatval', config('derbys.denominations', [100, 200, 500, 1000]));

        if (! in_array(round($amount, 2), $denominations, true)) {
            throw ValidationException::withMessages([
                'amount' => 'Selecciona un importe válido de las fichas disponibles.',
            ]);
        }
    }
}
