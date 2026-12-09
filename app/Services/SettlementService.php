<?php

namespace App\Services;

use App\Enums\BetSide;
use App\Enums\BetStatus;
use App\Enums\StreamResult;
use App\Enums\StreamStatus;
use App\Models\Bet;
use App\Models\Stream;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SettlementService
{
    public function __construct(private readonly WalletService $wallet) {}

    public function settle(Stream $stream, StreamResult $result): void
    {
        DB::transaction(function () use ($stream, $result) {
            $locked = Stream::query()->whereKey($stream->id)->lockForUpdate()->first();

            if ($locked->status === StreamStatus::Finalizada) {
                throw ValidationException::withMessages(['result' => 'Esta transmisión ya fue finalizada.']);
            }

            $matched = Bet::query()
                ->where('stream_id', $locked->id)
                ->where('status', BetStatus::Emparejada)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            $processed = [];

            foreach ($matched as $bet) {
                if (in_array($bet->id, $processed, true)) {
                    continue;
                }

                $pair = [$bet];

                if ($bet->matched_bet_id !== null) {
                    $counter = Bet::query()->whereKey($bet->matched_bet_id)->lockForUpdate()->first();
                    if ($counter !== null) {
                        $pair[] = $counter;
                    }
                }

                foreach ($pair as $item) {
                    $processed[] = $item->id;
                }

                $this->settlePair($locked, $result, $pair);
            }

            $pending = Bet::query()
                ->where('stream_id', $locked->id)
                ->where('status', BetStatus::Pendiente)
                ->lockForUpdate()
                ->get();

            foreach ($pending as $bet) {
                $this->wallet->release($bet->user, (float) $bet->amount, [
                    'bet_id' => $bet->id,
                    'stream_id' => $locked->id,
                    'reference' => $locked->code.' · '.$bet->side->label(),
                    'method' => 'Saldo',
                ]);

                $bet->update(['status' => BetStatus::Reembolsada]);
            }

            $locked->update([
                'status' => StreamStatus::Finalizada,
                'offers_open' => false,
                'result' => $result,
                'finished_at' => now(),
            ]);
        });
    }

    /**
     * @param  array<int, Bet>  $pair
     */
    private function settlePair(Stream $stream, StreamResult $result, array $pair): void
    {
        if (count($pair) === 1) {
            $bet = $pair[0];
            $this->wallet->release($bet->user, (float) $bet->amount, [
                'bet_id' => $bet->id,
                'stream_id' => $stream->id,
                'reference' => $stream->code.' · '.$bet->side->label(),
                'method' => 'Saldo',
            ]);
            $bet->update(['status' => BetStatus::Reembolsada]);

            return;
        }

        if ($result->isVoid()) {
            foreach ($pair as $bet) {
                $this->wallet->release($bet->user, (float) $bet->amount, [
                    'bet_id' => $bet->id,
                    'stream_id' => $stream->id,
                    'reference' => $stream->code.' · '.$bet->side->label(),
                    'method' => 'Saldo',
                ]);
                $bet->update(['status' => BetStatus::Reembolsada]);
            }

            return;
        }

        $winnerSide = $result === StreamResult::Rojo ? BetSide::Rojo : BetSide::Verde;
        $rate = (float) $stream->commission_rate;

        foreach ($pair as $bet) {
            if ($bet->side === $winnerSide) {
                $stake = (float) $bet->amount;
                $commission = round($stake * $rate / 100, 2);
                $payout = round($stake * 2 - $commission, 2);

                $this->wallet->settleWin($bet->user, $stake, $payout, [
                    'bet_id' => $bet->id,
                    'stream_id' => $stream->id,
                    'reference' => $stream->code.' · '.$bet->side->label(),
                    'method' => 'Saldo',
                    'metadata' => ['commission' => $commission, 'result' => $result->value],
                ]);

                $bet->update(['status' => BetStatus::Ganada, 'payout' => $payout]);
            } else {
                $this->wallet->removeHeld($bet->user, (float) $bet->amount);
                $bet->update(['status' => BetStatus::Perdida, 'payout' => 0]);
            }
        }
    }
}
