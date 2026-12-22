<?php

namespace App\Services;

use App\Enums\BetSide;
use App\Enums\BetStatus;
use App\Enums\StreamResult;
use App\Enums\StreamRoundStatus;
use App\Enums\StreamStatus;
use App\Models\Bet;
use App\Models\StreamRound;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SettlementService
{
    public function __construct(
        private readonly WalletService $wallet,
        private readonly PlatformWalletService $platformWallet,
    ) {}

    /**
     * @return array{
     *     entries: array<int, array{bet: Bet, outcome: string, stake: float, commission: float, payout: float}>,
     *     totals: array{stake: float, commission: float, payout: float, refunded: float, refund_commission: float}
     * }
     */
    public function preview(StreamRound $round, StreamResult $result): array
    {
        $round->loadMissing('stream');

        return $this->plan($round, $result);
    }

    public function confirm(StreamRound $round, StreamResult $result): void
    {
        DB::transaction(function () use ($round, $result) {
            $locked = StreamRound::query()->whereKey($round->id)->with('stream')->lockForUpdate()->firstOrFail();
            $stream = $locked->stream;

            if ($locked->isFinished()) {
                throw ValidationException::withMessages([
                    'result' => 'Esta jugada ya fue finalizada.',
                ]);
            }

            if ($stream->status !== StreamStatus::EnVivo) {
                throw ValidationException::withMessages([
                    'result' => 'Esta transmisión no puede confirmarse en su estado actual.',
                ]);
            }

            if (! $locked->acceptsOffers() && ! $locked->isConfirmingWinner()) {
                throw ValidationException::withMessages([
                    'result' => 'Esta jugada no puede confirmarse en su estado actual.',
                ]);
            }

            if ($locked->acceptsOffers()) {
                $locked->update([
                    'status' => StreamRoundStatus::ConfirmandoGanador,
                    'closed_at' => $locked->closed_at ?? now(),
                ]);
                $locked->status = StreamRoundStatus::ConfirmandoGanador;
            }

            $plan = $this->plan($locked, $result, lock: true);

            foreach ($plan['entries'] as $entry) {
                match ($entry['outcome']) {
                    'win' => $this->registerPrize($locked, $result, $entry),
                    'loss' => $this->lose($entry['bet'], $entry),
                    default => $this->refund($locked, $result, $entry),
                };
            }

            $locked->update([
                'status' => StreamRoundStatus::Finalizada,
                'result' => $result,
                'closed_at' => $locked->closed_at ?? now(),
                'finished_at' => now(),
            ]);
        });
    }

    /**
     * @param  array{bet: Bet, outcome: string, stake: float, commission: float, payout: float, loss?: float, refund?: float}  $entry
     */
    private function registerPrize(StreamRound $round, StreamResult $result, array $entry): void
    {
        $bet = $entry['bet'];
        $stream = $round->stream;

        $bet->update([
            'status' => BetStatus::Ganada,
            'payout' => $entry['payout'],
        ]);

        $this->wallet->settleWin($bet->user, $entry['stake'], $entry['payout'], [
            'bet_id' => $bet->id,
            'stream_id' => $stream->id,
            'stream_round_id' => $round->id,
            'reference' => $stream->code.' · Jugada '.$round->number.' · Premio '.$bet->side->label(),
            'method' => 'Saldo',
            'metadata' => [
                'stake' => $entry['stake'],
                'commission' => $entry['commission'],
                'result' => $result->value,
                'stream_id' => $stream->id,
                'stream_round_id' => $round->id,
                'round_number' => $round->number,
                'bet_id' => $bet->id,
                'modality' => $bet->modality?->value,
                'percentage' => $bet->percentage,
                'gain' => round($entry['payout'] - $entry['stake'], 2),
            ],
        ]);

        $this->platformWallet->creditCommission($entry['commission'], $stream, $bet, [
            'reference' => $stream->code.' · Jugada '.$round->number.' · Comisión '.$bet->side->label(),
            'result' => $result->value,
            'bet_id' => $bet->id,
            'stream_id' => $stream->id,
            'stream_round_id' => $round->id,
            'round_number' => $round->number,
            'stake' => $entry['stake'],
        ], $round);
    }

    /**
     * @param  array{bet: Bet, outcome: string, stake: float, commission: float, payout: float, loss?: float, refund?: float}  $entry
     */
    private function lose(Bet $bet, array $entry): void
    {
        $loss = (float) ($entry['loss'] ?? $bet->amount);
        $refund = (float) ($entry['refund'] ?? 0.0);

        if ($loss > 0) {
            $this->wallet->removeHeld($bet->user, $loss);
        }

        if ($refund > 0) {
            $this->wallet->release($bet->user, $refund, [
                'bet_id' => $bet->id,
                'stream_id' => $bet->stream_id,
                'stream_round_id' => $bet->stream_round_id,
                'reference' => $bet->stream?->code.' · Jugada '.($bet->round?->number ?? '-').' · '.$bet->side->label().' · Devolución',
                'method' => 'Saldo',
                'metadata' => [
                    'stake' => (float) $bet->amount,
                    'loss' => $loss,
                    'refund' => $refund,
                    'modality' => $bet->modality?->value,
                    'percentage' => $bet->percentage,
                    'stream_round_id' => $bet->stream_round_id,
                ],
            ]);
        }

        $bet->update(['status' => BetStatus::Perdida, 'payout' => 0]);
    }

    /**
     * @param  array{bet: Bet, outcome: string, stake: float, commission: float, payout: float, loss?: float, refund?: float}  $entry
     */
    private function refund(StreamRound $round, StreamResult $result, array $entry): void
    {
        $bet = $entry['bet'];
        $stream = $round->stream;

        if ($entry['commission'] > 0) {
            $this->wallet->removeHeld($bet->user, $entry['commission']);
            $this->platformWallet->creditCommission($entry['commission'], $stream, $bet, [
                'reference' => $stream->code.' · Jugada '.$round->number.' · Comisión '.$bet->side->label(),
                'result' => $result->value,
                'bet_id' => $bet->id,
                'stream_id' => $stream->id,
                'stream_round_id' => $round->id,
                'round_number' => $round->number,
                'stake' => $entry['stake'],
                'kind' => 'refund',
            ], $round);
        }

        $this->wallet->release($bet->user, $entry['payout'], [
            'bet_id' => $bet->id,
            'stream_id' => $stream->id,
            'stream_round_id' => $round->id,
            'reference' => $stream->code.' · Jugada '.$round->number.' · '.$bet->side->label().($result->isDraw() ? ' · Tablas' : ''),
            'method' => 'Saldo',
            'metadata' => [
                'stake' => $entry['stake'],
                'commission' => $entry['commission'],
                'result' => $result->value,
                'modality' => $bet->modality?->value,
                'percentage' => $bet->percentage,
                'stream_round_id' => $round->id,
                'round_number' => $round->number,
            ],
        ]);

        $bet->update(['status' => BetStatus::Reembolsada]);
    }

    /**
     * @return array{
     *     entries: array<int, array{bet: Bet, outcome: string, stake: float, commission: float, payout: float, loss?: float, refund?: float}>,
     *     totals: array{stake: float, commission: float, payout: float, refunded: float, refund_commission: float}
     * }
     */
    private function plan(StreamRound $round, StreamResult $result, bool $lock = false): array
    {
        $round->loadMissing('stream');
        $rate = (float) $round->stream->commission_rate;

        $matchedQuery = Bet::query()
            ->with(['user', 'round', 'stream'])
            ->where('stream_round_id', $round->id)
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
                $counterQuery = Bet::query()->with(['user', 'round', 'stream'])->whereKey($bet->matched_bet_id);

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

            array_push($entries, ...$this->pairEntries($result, $pair, $rate));
        }

        $pendingQuery = Bet::query()
            ->with(['user', 'round', 'stream'])
            ->where('stream_round_id', $round->id)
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
     * @return array<int, array{bet: Bet, outcome: string, stake: float, commission: float, payout: float, loss?: float, refund?: float}>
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

        if ($this->pairHasTerms($pair)) {
            return $this->termPairEntries($pair, $winnerSide, $rate);
        }

        return array_map(function (Bet $bet) use ($winnerSide, $rate) {
            $stake = (float) $bet->amount;

            if ($bet->side !== $winnerSide) {
                return $this->entry($bet, 'loss', $stake, 0.0, 0.0, $stake, 0.0);
            }

            $commission = round($stake * $rate / 100, 2);
            $payout = round($stake * 2 - $commission, 2);

            return $this->entry($bet, 'win', $stake, $commission, $payout);
        }, $pair);
    }

    /**
     * @param  array<int, Bet>  $pair
     */
    private function pairHasTerms(array $pair): bool
    {
        return collect($pair)->contains(fn (Bet $bet) => $bet->hasTerms());
    }

    /**
     * @param  array<int, Bet>  $pair
     * @return array<int, array{bet: Bet, outcome: string, stake: float, commission: float, payout: float, loss?: float, refund?: float}>
     */
    private function termPairEntries(array $pair, BetSide $winnerSide, float $rate): array
    {
        $this->assertComplementary($pair);

        return array_map(function (Bet $bet) use ($winnerSide, $rate) {
            $terms = BetCalculator::terms((string) $bet->amount, (int) $bet->percentage, $bet->modality, $rate);

            if ($bet->side !== $winnerSide) {
                return $this->entry(
                    $bet,
                    'loss',
                    $terms['stake'],
                    0.0,
                    0.0,
                    $terms['loss_amount'],
                    $terms['refund'],
                );
            }

            return $this->entry(
                $bet,
                'win',
                $terms['stake'],
                $terms['commission'],
                $terms['payout'],
            );
        }, $pair);
    }

    /**
     * @param  array<int, Bet>  $pair
     */
    private function assertComplementary(array $pair): void
    {
        [$a, $b] = array_values($pair);

        $complementary = $a->hasTerms()
            && $b->hasTerms()
            && $a->side === $b->side->opposite()
            && $a->modality === $b->modality?->opposite()
            && (int) $a->percentage === (int) $b->percentage
            && (float) $a->amount === (float) $b->amount;

        if (! $complementary) {
            throw ValidationException::withMessages([
                'result' => 'La pareja de participaciones no es compatible para liquidación.',
            ]);
        }
    }

    /**
     * @return array{bet: Bet, outcome: string, stake: float, commission: float, payout: float, loss?: float, refund?: float}
     */
    private function refundEntry(Bet $bet, float $commission = 0.0): array
    {
        $stake = (float) $bet->amount;
        $commission = round($commission, 2);

        return $this->entry($bet, 'refund', $stake, $commission, round($stake - $commission, 2));
    }

    /**
     * @return array{bet: Bet, outcome: string, stake: float, commission: float, payout: float, loss?: float, refund?: float}
     */
    private function entry(Bet $bet, string $outcome, float $stake, float $commission, float $payout, float $loss = 0.0, float $refund = 0.0): array
    {
        return [
            'bet' => $bet,
            'outcome' => $outcome,
            'stake' => round($stake, 2),
            'commission' => round($commission, 2),
            'payout' => round($payout, 2),
            'loss' => round($loss, 2),
            'refund' => round($refund, 2),
        ];
    }

    /**
     * @param  array<int, array{bet: Bet, outcome: string, stake: float, commission: float, payout: float, loss?: float, refund?: float}>  $entries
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

            if ($entry['outcome'] === 'loss' && ($entry['refund'] ?? 0) > 0) {
                $totals['refunded'] += $entry['refund'];
            }
        }

        return array_map(fn (float $value) => round($value, 2), $totals);
    }
}
