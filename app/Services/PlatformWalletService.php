<?php

namespace App\Services;

use App\Models\Bet;
use App\Models\PlatformMovement;
use App\Models\PlatformWallet;
use App\Models\Stream;
use App\Models\StreamRound;
use Illuminate\Support\Facades\DB;

class PlatformWalletService
{
    public function ensure(): PlatformWallet
    {
        return PlatformWallet::query()->firstOrCreate([], ['available_balance' => 0]);
    }

    /**
     * @param  array<string, mixed>  $metadata
     */
    public function creditCommission(float $amount, ?Stream $stream = null, ?Bet $bet = null, array $metadata = [], ?StreamRound $round = null): ?PlatformMovement
    {
        $amount = round($amount, 2);

        if ($amount <= 0) {
            return null;
        }

        return DB::transaction(function () use ($amount, $stream, $bet, $metadata, $round) {
            $wallet = PlatformWallet::query()->lockForUpdate()->firstOrCreate([], ['available_balance' => 0]);
            $wallet->available_balance = round((float) $wallet->available_balance + $amount, 2);
            $wallet->save();

            return PlatformMovement::query()->create([
                'type' => 'commission',
                'amount' => $amount,
                'balance_after' => $wallet->available_balance,
                'reference' => $metadata['reference'] ?? ($stream?->code ? $stream->code.' · Comisión' : 'Comisión'),
                'bet_id' => $bet?->id,
                'stream_id' => $stream?->id,
                'stream_round_id' => $round?->id ?? $bet?->stream_round_id,
                'metadata' => $metadata,
            ]);
        });
    }
}
