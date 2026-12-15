<?php

namespace App\Services;

use App\Enums\BetSide;
use App\Enums\BetStatus;
use App\Enums\MovementStatus;
use App\Enums\MovementType;
use App\Enums\StreamResult;
use App\Enums\StreamStatus;
use App\Models\Bet;
use App\Models\Movement;
use App\Models\Stream;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SettlementService
{
    public function __construct(private readonly WalletService $wallet) {}

    /**
     * @return array{
     *     entries: array<int, array{bet: Bet, outcome: string, stake: float, commission: float, payout: float}>,
     *     totals: array{stake: float, commission: float, payout: float, refunded: float, refund_commission: float}
     * }
     */
    public function preview(Stream $stream, StreamResult $result): array
    {
        return $this->plan($stream, $result);
    }

    public function confirm(Stream $stream, StreamResult $result): void
    {
        DB::transaction(function () use ($stream, $result) {
            $locked = Stream::query()->whereKey($stream->id)->lockForUpdate()->firstOrFail();

            if ($locked->status !== StreamStatus::ConfirmandoGanador) {
                throw ValidationException::withMessages([
                    'result' => 'Primero cierra las participaciones para confirmar el ganador.',
                ]);
            }

            $plan = $this->plan($locked, $result, lock: true);

            foreach ($plan['entries'] as $entry) {
                match ($entry['outcome']) {
                    'win' => $this->registerPrize($locked, $result, $entry),
                    'loss' => $this->lose($entry['bet']),
                    default => $this->refund($locked, $result, $entry),
                };
            }

            $locked->update([
                'status' => StreamStatus::Finalizada,
                'result' => $result,
                'finished_at' => now(),
            ]);
        });
    }

    /**
     * @param  array{bet: Bet, outcome: string, stake: float, commission: float, payout: float}  $entry
     */
    private function registerPrize(Stream $stream, StreamResult $result, array $entry): void
    {
        $bet = $entry['bet'];

        $bet->update([
            'status' => BetStatus::Ganada,
            'payout' => $entry['payout'],
        ]);

        Movement::query()->create([
            'user_id' => $bet->user_id,
            'type' => MovementType::Premio,
            'amount' => $entry['payout'],
            'method' => 'Saldo',
            'status' => MovementStatus::Pendiente,
            'reference' => $stream->code.' · Premio '.$bet->side->label(),
            'bet_id' => $bet->id,
            'stream_id' => $stream->id,
            'metadata' => [
                'stake' => $entry['stake'],
                'commission' => $entry['commission'],
                'result' => $result->value,
                'stream_id' => $stream->id,
                'bet_id' => $bet->id,
            ],
        ]);
    }

    private function lose(Bet $bet): void
    {
        $this->wallet->removeHeld($bet->user, (float) $bet->amount);

        $bet->update(['status' => BetStatus::Perdida, 'payout' => 0]);
    }

    /**
     * @param  array{bet: Bet, outcome: string, stake: float, commission: float, payout: float}  $entry
     */
    private function refund(Stream $stream, StreamResult $result, array $entry): void
    {
        $bet = $entry['bet'];

        if ($entry['commission'] > 0) {
            $this->wallet->removeHeld($bet->user, $entry['commission']);
        }

        $this->wallet->release($bet->user, $entry['payout'], [
            'bet_id' => $bet->id,
            'stream_id' => $stream->id,
            'reference' => $stream->code.' · '.$bet->side->label().($result->isDraw() ? ' · Tablas' : ''),
            'method' => 'Saldo',
            'metadata' => [
                'stake' => $entry['stake'],
                'commission' => $entry['commission'],
                'result' => $result->value,
            ],
        ]);

        $bet->update(['status' => BetStatus::Reembolsada]);
    }

    /**
     * @return array{
     *     entries: array<int, array{bet: Bet, outcome: string, stake: float, commission: float, payout: float}>,
     *     totals: array{stake: float, commission: float, payout: float, refunded: float, refund_commission: float}
     * }
     */
    private function plan(Stream $stream, StreamResult $result, bool $lock = false): array
    {
        $matchedQuery = Bet::query()
            ->with('user')
            ->where('stream_id', $stream->id)
            ->where('status', BetStatus::Emparejada)
            ->orderBy('id');

        if ($lock) {
            $matchedQuery->lockForUpdate();
        }

        $processed = [];
        $entries = [];

        foreach ($matchedQuery->get() as $bet) {
            if (in_array($bet->id, $processed, true)) {
                continue;
            }

            $pair = [$bet];

            if ($bet->matched_bet_id !== null) {
                $counterQuery = Bet::query()->with('user')->whereKey($bet->matched_bet_id);

                if ($lock) {
                    $counterQuery->lockForUpdate();
                }

                $counter = $counterQuery->first();

                if ($counter !== null) {
                    $pair[] = $counter;
                }
            }

            foreach ($pair as $item) {
                $processed[] = $item->id;
            }

            array_push($entries, ...$this->pairEntries($result, $pair, (float) $stream->commission_rate));
        }

        $pendingQuery = Bet::query()
            ->with('user')
            ->where('stream_id', $stream->id)
            ->where('status', BetStatus::Pendiente);

        if ($lock) {
            $pendingQuery->lockForUpdate();
        }

        foreach ($pendingQuery->get() as $bet) {
            $entries[] = $this->refundEntry($bet);
        }

        return [
            'entries' => $entries,
            'totals' => $this->totals($entries),
        ];
    }

    /**
     * @param  array<int, Bet>  $pair
     * @return array<int, array{bet: Bet, outcome: string, stake: float, commission: float, payout: float}>
     */
    private function pairEntries(StreamResult $result, array $pair, float $rate): array
    {
        if (count($pair) === 1) {
            return array_map(fn (Bet $bet) => $this->refundEntry($bet), $pair);
        }

        if ($result->isDraw()) {
            return array_map(function (Bet $bet) use ($rate) {
                $stake = (float) $bet->amount;
                $commission = round($stake * $rate / 400, 2);

                return $this->refundEntry($bet, $commission);
            }, $pair);
        }

        if ($result->isVoid()) {
            return array_map(fn (Bet $bet) => $this->refundEntry($bet), $pair);
        }

        $winnerSide = $result === StreamResult::Rojo ? BetSide::Rojo : BetSide::Verde;

        return array_map(function (Bet $bet) use ($winnerSide, $rate) {
            $stake = (float) $bet->amount;

            if ($bet->side !== $winnerSide) {
                return $this->entry($bet, 'loss', $stake);
            }

            $commission = round($stake * $rate / 100, 2);
            $payout = round($stake * 2 - $commission, 2);

            return $this->entry($bet, 'win', $stake, $commission, $payout);
        }, $pair);
    }

    /**
     * @return array{bet: Bet, outcome: string, stake: float, commission: float, payout: float}
     */
    private function refundEntry(Bet $bet, float $commission = 0.0): array
    {
        $stake = (float) $bet->amount;

        return $this->entry($bet, 'refund', $stake, $commission, round($stake - $commission, 2));
    }

    /**
     * @return array{bet: Bet, outcome: string, stake: float, commission: float, payout: float}
     */
    private function entry(Bet $bet, string $outcome, float $stake, float $commission = 0.0, float $payout = 0.0): array
    {
        return [
            'bet' => $bet,
            'outcome' => $outcome,
            'stake' => $stake,
            'commission' => $commission,
            'payout' => $payout,
        ];
    }

    /**
     * @param  array<int, array{bet: Bet, outcome: string, stake: float, commission: float, payout: float}>  $entries
     * @return array{stake: float, commission: float, payout: float, refunded: float, refund_commission: float}
     */
    private function totals(array $entries): array
    {
        $totals = ['stake' => 0.0, 'commission' => 0.0, 'payout' => 0.0, 'refunded' => 0.0, 'refund_commission' => 0.0];

        foreach ($entries as $entry) {
            if ($entry['outcome'] === 'win') {
                $totals['stake'] += $entry['stake'];
                $totals['commission'] += $entry['commission'];
                $totals['payout'] += $entry['payout'];
            }

            if ($entry['outcome'] === 'refund') {
                $totals['refunded'] += $entry['payout'];
                $totals['refund_commission'] += $entry['commission'];
            }
        }

        return $totals;
    }
}
